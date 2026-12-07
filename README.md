# Palang: study plans & class schedules

<p><img src="public/favicon.svg" width="48" alt="Palang logo"></p>

**Palang** (Indonesian for a *barrier gate*, like a railway crossing arm) is a Laravel web application that runs the course registration cycle of a university. A study plan only gets through when every gate is open:

1. the previous semester's grade report (KHS) is verified,
2. the total credits fit the limit set by the semester GPA,
3. the academic advisor approves, and
4. every course can be placed in a class that is **not full** and **does not clash**.

The name, the logo (a striped barrier arm) and the interface all come from that process. See [docs/DESIGN.md](docs/DESIGN.md).

Built as a capstone project under the name **SIMAKMA** (*Sistem Informasi Manajemen Akademik Mahasiswa*), then audited and hardened (as *Lajur*), then redesigned as Palang (see [docs/AUDIT.md](docs/AUDIT.md)).

| | |
|---|---|
| **Stack** | PHP 8.1+, Laravel 10, MySQL/MariaDB, Blade + Livewire 3/Volt + Alpine, Tailwind CSS (custom design system), Laravel Sanctum, Tesseract OCR |
| **Roles** | Admin · Lecturer / academic advisor (*Dosen wali*) · Student (*Mahasiswa*) |
| **Tests** | 114 automated tests (383 assertions), run on every push via GitHub Actions |
| **API docs** | OpenAPI 3: [`public/docs/swagger.yml`](public/docs/swagger.yml) |

---

## Glossary

The domain is Indonesian higher education. These terms appear throughout the code:

| Term | Meaning |
|---|---|
| **KRS** (*Kartu Rencana Studi*) | Study plan: the list of courses a student registers for in a semester |
| **KHS** (*Kartu Hasil Studi*) | Grade report of a finished semester |
| **IPS** (*Indeks Prestasi Semester*) | Semester GPA (0.00–4.00) |
| **SKS** (*Satuan Kredit Semester*) | Course credits |
| **Dosen wali** | Academic advisor who approves a student's KRS |
| **Prodi / Fakultas** | Study program / faculty |

---

## Screenshots

| Sign in | Student home: the semester as a task list |
|---|---|
| ![Sign in](docs/screenshots/00-masuk.png) | ![Student home](docs/screenshots/01-beranda-mahasiswa.png) |
| **Draft plan with automatic checks (a clash is caught before sending)** | **Advisor review: checks + "if approved" simulation** |
| ![Study plan](docs/screenshots/02-rencana-studi.png) | ![Review KRS](docs/screenshots/03-validasi-krs.png) |
| **Advisor queue + command menu (Ctrl K)** | **Generated weekly timetable** |
| ![Command menu](docs/screenshots/04-menu-cepat.png) | ![Timetable](docs/screenshots/05-jadwal-mingguan.png) |

Mobile: [docs/screenshots/06-mobile.png](docs/screenshots/06-mobile.png)

---

## How the registration cycle works

```mermaid
flowchart LR
    A[Student uploads KHS<br/>of previous semester] --> B{Advisor verifies KHS}
    B -- rejected + reason --> A
    B -- valid --> C[Credit limit from IPS<br/>≥ 3.00 → 24 SKS, else 20]
    C --> D[Student picks courses<br/>and finalizes KRS]
    D --> E{Advisor reviews KRS}
    E -- reject --> D
    E -- approve --> F[Scheduler assigns a class:<br/>not full, no time clash]
    F --> G[Course active +<br/>appears in timetable]
    F -- no class available --> H[Course stays pending,<br/>can be re-approved later]
```

### Business rules

| Rule | Where it lives |
|---|---|
| KRS for semester *N* requires a **verified** KHS of semester *N − 1* | `App\Services\KrsEligibilityService` |
| First-semester students have no KHS → default limit (20 SKS) | `KrsEligibilityService` |
| Credit limit: IPS ≥ 3.00 → 24 SKS, otherwise 20 (configurable) | `config/akademik.php` |
| Students may only take courses of their own study program | `App\Actions\AddTempKrs`, `FinalizeKrs` |
| All rules are re-checked on finalize, inside one DB transaction | `App\Actions\FinalizeKrs` |
| Only *pending* KRS can be approved/rejected; *active* courses are never rejected | `App\Actions\ApproveKrs`, `RejectKrs` |
| A class is assigned only if it has free capacity and does not overlap the student's other classes | `App\Services\ScheduleAllocator`, `ScheduleConflictChecker` |
| Capacity check locks the class row (`SELECT … FOR UPDATE`) to prevent overbooking | `ScheduleAllocator` |
| Advisors can only see/process their own advisees | `App\Policies\KrsPolicy`, `KhsPolicy` |
| A KHS can be verified or rejected only once (while *pending*); rejection requires a reason | `KHSDosenController` |
| A verified KHS cannot be deleted by the student | `KhsPolicy` |
| A room (class) cannot hold two schedules at overlapping times in the same term | `App\Services\RoomScheduleGuard` |

---

## Features

**Admin**: a live overview (counts, class fill rate, courses without a schedule), manage faculties, study programs, lecturers and students (each with a login account that can be deactivated), courses, classes with capacity, and schedules. A room cannot be double-booked, and records still referenced elsewhere cannot be deleted; the admin gets a clear message instead of an error page.

**Lecturer / advisor**: a queue of plans and grade reports waiting for review; a review page per plan with automatic checks and a *dry-run* of the class assignment ("if approved, this course will clash") before anything is saved; approve (automatic class assignment) or reject with a note the student sees; review an uploaded KHS image side by side with the typed IPS and the OCR reading, then verify or reject with a reason.

**Student**: a home page that shows the semester as a task list, a plan page with automatic checks before sending and a reference number (`KRS-{NIM}-{year}-{semester}`), a history of every event (upload, submit, approve, reject), upload KHS (image) with preview, see verification status and rejection reason, build the KRS from a course list within a visual credit meter, send it to the advisor, view the generated weekly timetable, view and edit contact details, change password.

**Everyone**: a command menu (`Ctrl K`) to jump to any page, and a history timeline of KRS/KHS events.

**REST API**: token login (rate-limited), admin CRUD for all master data, student timetable. Documented in OpenAPI 3.

---

## Design system

The interface is built from the problem, not from a visual trend. Each pattern is borrowed from a system built by senior teams that solved a similar problem. The full rationale is in [docs/DESIGN.md](docs/DESIGN.md).

| Palang needs to... | Pattern | Borrowed from |
|---|---|---|
| tell a student what to do next | **Task list** with a status on the right | GOV.UK Design System |
| let a student check a plan before sending | **Check your answers** | GOV.UK Design System |
| show a plan being proposed, reviewed, approved | **Pull request flow**: state label, automatic checks, timeline | GitHub Primer |
| show the advisor the outcome *before* approving | **Mergeability check**: dry-run of the scheduler, nothing written | GitHub |
| move between many pages quickly | **Command menu** `Ctrl K` | Linear, GitHub |
| keep codes, NIM, times and credits readable in tables | tabular figures, monospace codes, right-aligned numbers | Stripe Dashboard |
| be readable for every student and lecturer | **Atkinson Hyperlegible** type, thick yellow keyboard focus, AA contrast | Braille Institute, GOV.UK |

Visual decisions:

- **Square corners everywhere**, like a printed form. No rounded cards, no gradients, no decorative illustration.
- **One accent.** Barrier yellow `#FFD100` is used only for the logo, the striped band under the header, and keyboard focus. Every other colour means a status (grey draft, amber waiting, red rejected, green active).
- **Black header + underlined navigation**, no sidebar. Large bold page titles with a small caption (semester, academic year) above them.
- **Credit meter.** One square per SKS: solid = approved, striped = waiting. Each course keeps one colour everywhere (`App\Support\CourseColor`).
- **Self-hosted fonts and inline icons.** No font/icon CDN, native `<dialog>` for confirmations, notification banners that do not disappear on their own.
- **Styled error pages** (403, 404, 419, 500) in plain language.

Tokens live in [`tailwind.config.js`](tailwind.config.js); components in [`resources/css/app.css`](resources/css/app.css) and [`resources/views/components`](resources/views/components) (`checks`, `timeline`, `status`, `sks-meter`, `logo`).

---

## Architecture

A Laravel monolith with a thin-controller structure: controllers handle HTTP only; business rules live in **Actions** (one use case each) and **Services** (reusable rules), so they can be tested without HTTP.

```text
app/
├── Actions/                     # one class per use case
│   ├── AddTempKrs.php           # add course to draft KRS (session)
│   ├── FinalizeKrs.php          # re-validate + persist KRS atomically
│   ├── ApproveKrs.php           # approve + assign classes (transaction)
│   ├── RejectKrs.php
│   └── DeleteAcademicAccount.php
├── Services/
│   ├── AcademicTermResolver.php      # current / previous academic period
│   ├── KrsEligibilityService.php     # may this student fill KRS? credit limit?
│   ├── KhsVerificationService.php    # OCR parsing + match hint
│   ├── ScheduleAllocator.php         # capacity + clash-aware class assignment (+ dry-run simulate())
│   ├── KrsReview.php                 # automatic checks for a plan (no writes)
│   ├── ActivityRecorder.php          # KRS/KHS history (riwayat table)
│   ├── ScheduleConflictChecker.php   # time-overlap rule (student timetable)
│   └── RoomScheduleGuard.php         # no double-booked rooms (admin schedules)
├── Support/CourseColor.php      # stable colour per course across the UI
├── Policies/                    # ownership rules (KrsPolicy, KhsPolicy)
├── Http/Middleware/CheckRole.php  # role + "profile exists" + "account active"
└── Http/Controllers/            # web controllers + Api/ controllers
config/akademik.php              # all academic numbers in one place
```

Database design (ERD), use-case and activity diagrams are in [`docs/UML`](docs/UML); requirements are in [`docs/SRS_SIMAKMA.pdf`](docs/SRS_SIMAKMA.pdf).

### Key design decisions

1. **The KHS that gates a KRS is the *previous* semester's.** The original version required a KHS of the *current* semester, which meant first-semester students could never register. Periods are now computed in one place (`AcademicTermResolver::previousPeriod`).
2. **OCR assists, the advisor decides.** OCR on phone photos is not reliable enough to change a student's credit limit automatically. The OCR value is shown next to the student's input with a match/mismatch hint, and the advisor makes the call. The parser looks for the "IP/IPS" label first, so per-course grade points such as `4.00` are not mistaken for the GPA.
3. **Partial approval is intentional.** When an advisor approves, every course that can be placed becomes active; courses with no free, non-clashing class stay *pending* (with a warning listing them) so they can be approved later once the admin adds a class. All-or-nothing would block a student's whole plan because of one full class.
4. **Never trust the session.** The draft KRS lives in the session for a fast UI, but `FinalizeKrs` re-validates every rule against the database and saves inside a transaction, a tampered session cannot bypass the credit limit or add another program's course.
5. **Academic history is protected at the database level.** Foreign keys use `RESTRICT`; deleting a student with KRS/KHS history is refused (deactivate the account instead).
6. **Preview equals reality.** The advisor's "if approved" column and the real approval run the same selection rule (`ScheduleAllocator::reasonFor`). A test asserts that the simulation and the actual assignment produce the same result.
7. **Every decision leaves a trace.** Submit, withdraw, approve, reject, upload and verify are written to `riwayat` inside the same transaction as the change, so the history never shows something that was rolled back.
8. **No public sign-up.** Accounts are created by the admin so every login is guaranteed to have a student/lecturer profile.

---

## Security

- Role-based access per route group, plus object-level authorization with Policies (advisor ↔ advisee, student ↔ own KHS/KRS).
- Accounts without a profile or marked inactive are blocked (403) instead of crashing.
- KHS files are stored on the private `local` disk and served only through an authorized route.
- Upload validation: images only (PNG/JPG), max 5 MB; IPS between 0 and 4.
- Flash/validation messages are rendered as text via `@json`, no raw HTML output (fixed an XSS risk).
- API: Sanctum tokens with 24-hour expiry, login rate limit (10/min), consistent JSON errors (401/403/404/409/422/429).
- Public registration endpoints (web and API) removed. Users change only their password; name and email are admin-managed, and accounts cannot be self-deleted (they are tied to academic history).

---

## Getting started

### Requirements

- PHP 8.1+ with `pdo_mysql`, `mbstring`, `fileinfo`
- Composer 2, Node.js 18+
- MySQL 8 or MariaDB 10.6+
- *(optional)* [Tesseract OCR](https://tesseract-ocr.github.io/) for reading IPS from uploaded KHS, without it, uploads still work and the advisor verifies manually

### Install

```bash
git clone <repo-url> palang && cd palang
composer install
npm install && npm run build

cp .env.example .env
php artisan key:generate
# set DB_DATABASE / DB_USERNAME / DB_PASSWORD in .env, create the database, then:
php artisan migrate --seed

php artisan serve
```

Open <http://localhost:8000>.

### Demo accounts

All passwords are `password`.

| Email | Role | State |
|---|---|---|
| `admin@palang.test` | Admin | - |
| `dosen@palang.test` | Advisor of Andi & Bunga | - |
| `dosen2@palang.test` | Advisor of Citra | for testing access restrictions |
| `mahasiswa@palang.test` | Student (Andi) | KHS verified → can register up to 24 SKS |
| `mahasiswa2@palang.test` | Student (Bunga) | KHS waiting for verification (OCR mismatch) |
| `mahasiswa3@palang.test` | Student (Citra) | has not uploaded a KHS yet |

The seeded timetable deliberately contains a time clash (Cloud Computing vs. Project Management, Monday) and a class with capacity 1 (Seminar), so the scheduler's behaviour can be seen in the UI.

---

## Testing

```bash
# Create an empty database named palang_testing first.
php artisan test
```

Tests always use the separate `palang_testing` database (forced in `phpunit.xml`), because `RefreshDatabase` drops all tables.

| Suite | What it proves |
|---|---|
| `Feature/Krs/KrsEligibilityTest` | credit limits, threshold boundary (3.00), pending/missing/wrong-period KHS, first-semester rule, config-driven limits |
| `Feature/Krs/KrsWorkflowTest` | full HTTP flow: add → finalize → approve; schedule clash; full class; reject only pending; resubmission; tampered session; advisor of another student blocked |
| `Feature/Krs/KrsReviewAndHistoryTest` | dry-run predicts clash and full class without writing; prediction equals real approval; checks on the advisor page; history order, actor and rejection note; KHS events filed under the KRS period they unlock |
| `Feature/Khs/KhsWorkflowTest` | upload to previous period, real OCR on a sample image, re-upload rules, verify once, rejection reason, file access control, private storage |
| `Feature/Security/*` | role isolation, accounts without profile, inactive accounts, safe deletes, text-only error messages |
| `Feature/Api/ApiTest` | login, rate limit, token required, admin-only endpoints, detail endpoints, 409 on delete-in-use, logout revokes token |
| `Feature/PageSmokeTest` | every page renders for its role (no 5xx) |
| `Unit/Services/*` | period calculation, time-overlap rule, OCR parsing |

CI (`.github/workflows/tests.yml`) runs Laravel Pint (code style) and the whole suite against MySQL 8 with Tesseract installed.

---

## Configuration

Academic rules can be changed without touching code (`.env`):

```dotenv
AKADEMIK_IPS_THRESHOLD=3.00
AKADEMIK_MAX_SKS_HIGH=24
AKADEMIK_MAX_SKS_LOW=20
AKADEMIK_MAX_SKS_FIRST_SEMESTER=20
AKADEMIK_OCR_TOLERANCE=0.01
SANCTUM_EXPIRATION=1440   # API token lifetime in minutes
```

---

## Known limitations & next steps

Being honest about scope:

- **Not deployed / no real users yet.** Everything above is verified by automated tests and manual runs with seed data, not by production traffic.
- **KRS and KHS workflows are web-only**; the API covers master data and the student timetable.
- **No course prerequisites** (*prasyarat*) and no limit on retaking a course.
- **Academic calendar is fixed**: odd semester starts in July, even in January. A real campus would store periods in a table managed by the admin.
- **Concurrency**: overbooking is prevented with row locks inside a transaction, but this has not been load-tested.
- **No audit log** of who approved/rejected what and when.

---

## Project documents

- [docs/AUDIT.md](docs/AUDIT.md): audit findings, fixes and the tests that prove them
- [docs/SRS_SIMAKMA.pdf](docs/SRS_SIMAKMA.pdf): software requirements specification
- [docs/UML](docs/UML): ERD, use case and activity diagrams
- [public/docs/swagger.yml](public/docs/swagger.yml): OpenAPI 3 specification (open it in [Swagger Editor](https://editor.swagger.io/))
