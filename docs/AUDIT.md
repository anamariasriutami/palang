# Palang (formerly SIMAKMA, then Lajur): Audit & Hardening Log

This document records what was wrong with the original capstone version, why it mattered, how it was fixed, and which automated test proves the fix.

**Method:** read the code, then *prove* each suspicion by running it (fresh migrations on MariaDB, probe tests, browser walkthrough with Playwright) before changing anything. After the fixes, a mutation check was done: deliberately breaking the clash check, the advisor authorization, the finalize transaction, and the capacity check, each break was caught by the test suite.

**Result:** 41 tests (mostly framework boilerplate, no domain coverage) → **105 tests / 356 assertions** covering the KRS/KHS business rules, authorization, admin rules and the API.

Severity: 🔴 Critical, security, data loss or a core feature broken · 🟠 High, wrong behaviour users would hit · 🟡 Medium, robustness / maintainability.

---

## 1. Broken functionality

| # | Sev | Finding | Fix | Proven by |
|---|---|---|---|---|
| 1 | 🔴 | **API login/logout broken on Linux.** Two controllers declared `namespace …\API` while the folder is `Api/`. Windows file systems are case-insensitive, so it worked locally; Linux (all common servers) returned HTTP 500. | Namespace corrected. | `ApiTest::test_login_returns_token_and_me_returns_user` |
| 2 | 🔴 | **Advisor's "KRS detail" page crashed** when a student had no KRS (`$k` used outside its loop); approve/reject buttons were enabled/disabled based on the *last row only*; page title was empty (`$mahasiswa->name` does not exist). | View and controller rewritten: current-period KRS only, empty state, buttons depend on "any pending", identity/period/total SKS shown. | `PageSmokeTest::test_dosen_pages_render` |
| 3 | 🔴 | **First-semester students could never fill a KRS.** KRS for a semester required a verified KHS *of that same semester*, which does not exist yet. | KRS of semester *N* now requires the KHS of semester *N − 1*; semester 1 needs none. Logic centralised in `KrsEligibilityService`. | `KrsEligibilityTest` (8 tests) |
| 4 | 🟠 | Admin routes `/admin/krs/*` pointed to methods that did not exist (500). Approving KRS is the advisor's job (SRS §3.4). | Routes removed. | `PageSmokeTest`, route list |
| 5 | 🟠 | Every resource route had a `show` URL (`/admin/*/{id}`) but no `show` views existed → 500. API `GET /api/admin/jadwal-matkul/{id}` had no method → 500. | Web resources use `->except('show')`; API `show` added. | `PageSmokeTest`, `ApiTest::test_admin_can_read_detail_of_each_resource` |
| 6 | 🟠 | After a KRS was rejected, the student could never resubmit (any KRS row counted as "finalized", and rejected courses were hidden from the course list). | Only *pending/active* rows block; rejected courses can be selected again and are re-submitted as pending. | `KrsWorkflowTest::test_rejected_course_can_be_resubmitted` |
| 7 | 🟠 | Deleting a student/lecturer deleted the **user first** while the profile still referenced it (FK `RESTRICT`) → 500. Deleting prodi/course/schedule still in use → 500. | `DeleteAcademicAccount` action (profile then user, in a transaction; refuses if academic history exists). Global handler turns FK error 1451 into a friendly message / HTTP 409. | `AccessControlTest` (3 tests), `ApiTest::test_deleting_prodi_in_use_returns_conflict` |
| 8 | 🟠 | SRS requires students to *edit* their biodata; only viewing existed. | Students can edit contact details (address, phone); identity data stays admin-only. | `BiodataTest` |
| 9 | 🟡 | Web and API routes shared the same names (`admin.dosen.index` twice), so `route()` could generate the wrong URL. | API route names prefixed with `api.`. | route list |

## 2. Security

| # | Sev | Finding | Fix | Proven by |
|---|---|---|---|---|
| 10 | 🔴 | **Running the test suite wiped the development database.** The SQLite lines in `phpunit.xml` were commented out, so tests used the `.env` database and `RefreshDatabase` dropped every table. | Tests forced to a dedicated `simakma_testing` database (`force="true"`). | `phpunit.xml` |
| 11 | 🔴 | **Public registration** (web `/register` and `POST /api/register`) let anyone create a "mahasiswa" account with no student profile; those accounts then crashed KRS/KHS pages. | Both removed (accounts are created by admin). Middleware now returns 403 for role accounts without a profile and for inactive accounts. | `RegistrationTest`, `AccessControlTest` |
| 12 | 🔴 | **XSS risk:** error messages were assembled as HTML in controllers and printed with `{!! session('error') !!}` inside a `<script>` block. | Messages are sent as plain text + list, encoded with `@json`, rendered with `textContent`. | `AccessControlTest::test_validation_errors_are_sent_as_text_not_html` |
| 13 | 🟠 | A Laragon default `index.php` in the project root exposed `phpinfo()` via `?q=info` if the root folder was ever served. | File removed. | - |
| 14 | 🟠 | KHS could be verified/rejected repeatedly, flipping a *valid* KHS (and the student's credit limit) after the fact. | Verify/reject only allowed while *pending*; verifying clears an old rejection reason. | `KhsWorkflowTest::test_dosen_wali_can_verify_pending_khs_only_once` |
| 15 | 🟡 | Sanctum API tokens never expired. | 24-hour expiry (`SANCTUM_EXPIRATION`). | config |

*Already fixed before this audit and confirmed with HTTP-level tests:* advisor IDOR on KRS detail, student deleting another student's KHS, KHS files on the public disk, missing `status_verifikasi` column.

## 3. Business logic & data integrity

| # | Sev | Finding | Fix | Proven by |
|---|---|---|---|---|
| 16 | 🟠 | **OCR was silently disabled** (`determine()` always returned `pending`) while the UI still promised "automatic verification". The IPS regex took the *first* decimal number, which on a real KHS is usually a course grade point like `4.00`. | OCR repositioned as an advisor *hint* (match/mismatch shown on the KHS page). Parser prefers the "IP/IPS" label and ignores IPK. UI text corrected. | `KhsVerificationServiceTest`, `KhsWorkflowTest::test_ocr_reads_ips_from_khs_image` (real Tesseract on a sample image) |
| 17 | 🟡 | Credit-limit rule (`>= 3 ? 24 : 20`) duplicated in three places. | Single `KrsEligibilityService` + `config/akademik.php` (overridable via `.env`). | `KrsEligibilityTest::test_limits_come_from_config` |
| 18 | 🟡 | Five migrations did nothing on `up()` (guarded duplicates) but **dropped the unique index** on `down()`, so a rollback could silently remove a data-integrity constraint. | Duplicate migrations removed. | fresh `migrate` |
| 18b | 🟡 | `php artisan migrate:reset` / `migrate:refresh` **failed** in three migrations: MySQL refuses to drop a unique index that a foreign key depends on. | `down()` methods create a plain index first (or reorder), so rollbacks work. | `migrate:reset` → `migrate --seed` → `migrate:refresh --seed` all clean |
| 19 | 🟡 | Partial approval behaviour (some courses active, some pending) was an undocumented side effect. | Kept on purpose, documented in README and on the advisor page; warning lists the courses that got no class. | `KrsWorkflowTest::test_conflicting_schedule_is_not_assigned_and_stays_pending` |

## 4. Maintainability & delivery

| # | Finding | Fix |
|---|---|---|
| 20 | README was Laravel's default. | Project README (problem, rules, architecture, decisions, setup, demo accounts, limitations). |
| 21 | Empty seeder, the app could not be tried without manual data entry. | Demo seeder with three student states, a deliberate schedule clash and a capacity-1 class. |
| 22 | Swagger file described endpoints that do not exist (`/auth/login`, `/dosen-wali/krs`, …); two identical copies. | One OpenAPI 3 spec matching the real routes; API responses standardised on `success` (was a mix of `status`/`success`). |
| 23 | Unused packages `spatie/laravel-permission`, `spatie/pdf-to-image`; generator `reliese/laravel` in production deps. | Removed. |
| 24 | `.bak` files, compiled CSS out of date with the views, mixed code style (several controllers written on single lines). | Removed; assets rebuilt; Laravel Pint applied and enforced in CI. |
| 25 | No CI. | GitHub Actions: Pint + full test suite on MySQL 8 with Tesseract. |

## 5. Found during the redesign (round 2)

Rebuilding every page meant reading every view again; these were found and fixed along the way.

| # | Sev | Finding | Fix | Proven by |
|---|---|---|---|---|
| 26 | 🟠 | **Admin dashboard showed hard-coded numbers** (128 students, 99 lecturers, 55 courses). | Real counts, class fill rate, courses without a schedule. | `PageSmokeTest` |
| 27 | 🟠 | **"View KHS file" link on the student page always 404'd**: it pointed to the public `storage/` path, but files are stored privately. | Link uses the authorized file route. | browser walkthrough |
| 28 | 🟠 | **Admin course search crashed** (queried a non-existent `nama_dosen` column). | Correct column. | `AdminMasterDataTest::test_course_search_by_lecturer_name_works` |
| 29 | 🟠 | **A room could be double-booked**: two schedules in the same class at overlapping times. | `RoomScheduleGuard` on web and API create/update. | `AdminMasterDataTest` (5 tests) |
| 30 | 🟠 | The advisor's KRS list paginated *course rows*, so one student's plan could be split across pages. | One row per student with counts per status, filter "waiting / all". | `PageSmokeTest` |
| 31 | 🟠 | Students could rename themselves and **delete their own account** (Breeze defaults), conflicting with admin-managed identity and academic history. | Account page: identity read-only, password change only. | `ProfileTest` |
| 32 | 🟠 | The UI told admins to "deactivate the account instead of deleting", but **there was no way to deactivate**. | Status field on lecturer/student edit forms. | `AdminMasterDataTest::test_admin_can_deactivate_a_student_account` |
| 33 | 🟡 | A student could delete an already **verified** KHS. | Only pending/rejected KHS can be deleted. | `KhsWorkflowTest::test_student_cannot_delete_a_verified_khs` |
| 34 | 🟡 | The weekly timetable was paginated 5 rows per page; schedules were sorted alphabetically by day name (Jumat before Senin). | Full-week grid; Monday-first ordering. | `AdminMasterDataTest::test_schedules_are_listed_monday_first` |
| 35 | 🟡 | UI depended on three CDNs (SweetAlert, Font Awesome, fonts) and a secondary text colour failed WCAG contrast (3.6:1). | Self-hosted fonts, inline SVG icons, native `<dialog>`; text colours ≥ 4.5:1. | contrast check |


## 6. Round 3: redesign as Palang

The visual redesign started from the registration process instead of a visual style. While doing it, three real gaps were closed.

| # | Sev | Finding | Fix | Proven by |
|---|---|---|---|---|
| 36 | 🟠 | **No history.** Nobody could see who approved or rejected a plan, or when. | `riwayat` table and `ActivityRecorder`, written inside the same transaction as each change; timeline on the student and advisor pages. | `KrsReviewAndHistoryTest::test_submit_approve_and_reject_are_recorded_in_order` |
| 37 | 🟠 | **The advisor approved blind.** A clash or full class only showed up after clicking "approve". | `ScheduleAllocator::simulate()` (dry run, no writes) and `KrsReview` checks, shown before the decision; the same rule as the real assignment. | `test_simulation_matches_the_real_approval`, `test_simulation_predicts_clash_without_writing_anything` |
| 38 | 🟡 | **Rejections had no reason.** The student saw "rejected" with no explanation. | Optional note on KRS rejection, shown on the student's plan page and in the timeline. | `test_student_sees_rejection_note_on_krs_page` |
| 39 | 🟡 | Laravel's default error pages did not match the app and gave no guidance. | Styled 403, 404, 419 and 500 pages in plain language. | browser walkthrough |
| 40 | 🟡 | Timestamps were stored and shown in UTC. | `APP_TIMEZONE` defaults to `Asia/Jakarta`. | config |
