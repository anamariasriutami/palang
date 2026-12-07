# Palang: catatan desain

## Nama

Masalah yang diselesaikan sistem ini adalah **gerbang berlapis**:

1. KHS semester lalu harus terverifikasi, baru KRS boleh diisi.
2. Total SKS tidak boleh melewati batas dari IPS.
3. Dosen wali harus menyetujui.
4. Setiap mata kuliah harus mendapat kelas yang belum penuh dan tidak bentrok.

Rencana studi baru "lewat" kalau semua palang terbuka. Karena itu namanya **Palang**:
palang pintu yang hanya naik jika syaratnya terpenuhi. Logonya palang pintu
dengan lengan bergaris kuning dan hitam. Garis yang sama muncul sebagai pita
tipis di bawah header.

## Prinsip

Desain ini tidak dimulai dari selera visual, tetapi dari proses. Setiap pola di
bawah dipinjam dari sistem buatan tim senior yang menghadapi masalah serupa.

| Masalah di Palang | Pola yang dipinjam | Dari |
|---|---|---|
| Mahasiswa harus tahu "langkah saya berikutnya apa?" | **Task list**: daftar tugas dengan status di kanan, bukan stepper bergambar | GOV.UK Design System |
| Sebelum KRS dikirim, mahasiswa harus yakin isinya benar | **Check your answers**: ringkasan sebelum kirim | GOV.UK Design System |
| KRS diajukan, ditinjau, disetujui atau ditolak | **Alur pull request**: label status, panel pemeriksaan otomatis, riwayat kejadian | GitHub (Primer: StateLabel, Timeline, merge checks) |
| Dosen perlu tahu hasil persetujuan *sebelum* menekan tombol | **Mergeability check**: simulasi penempatan kelas, tanpa menulis ke database | GitHub ("This branch has no conflicts") |
| Banyak menu, pengguna sering pindah halaman | **Command menu** `Ctrl K` | Linear, GitHub |
| Kode, NIM, jam, dan SKS harus mudah dibaca di tabel | Angka **tabular**, kode dengan font **mono**, angka rata kanan | Stripe Dashboard |
| Pengguna kampus beragam, termasuk yang lelah membaca layar | Font **Atkinson Hyperlegible**, fokus keyboard kuning yang tebal, kontras minimal 4.5:1 | Braille Institute, GOV.UK |
| Teks antarmuka | Bahasa biasa, kalimat pendek, tombol berupa kata kerja ("Kirim KRS") | GOV.UK content design |

## Keputusan visual

- **Sudut siku.** Tidak ada sudut membulat. Kotak, tombol, dan label berbentuk siku seperti formulir.
- **Satu aksen.** Kuning palang hanya untuk fokus keyboard dan logo. Warna lain hanya untuk status.
- **Warna = status, bukan hiasan.** Abu-abu = draf, kuning tua = menunggu, merah = ditolak, hijau = aktif.
- **Header hitam** dengan nama layanan, lalu navigasi bergaris bawah. Tanpa sidebar.
- **Judul besar dan tebal** dengan keterangan kecil di atasnya (semester, tahun akademik).
- **Tidak ada ilustrasi dekoratif** dan tidak ada tagline puitis di halaman masuk.

## Yang sengaja dihindari

Pola yang sering muncul di desain buatan AI: halaman masuk dibelah dua dengan
ilustrasi, pasangan font serif dan sans, kartu membulat di semua tempat, gradasi,
blok pastel, stepper dengan lingkaran centang, sapaan "Halo, nama".
