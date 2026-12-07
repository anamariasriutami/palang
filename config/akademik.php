<?php

/*
|--------------------------------------------------------------------------
| Aturan Akademik Palang
|--------------------------------------------------------------------------
|
| Semua angka aturan KRS dikumpulkan di satu tempat. Sebelumnya angka-angka
| ini tersebar (hard-coded) di beberapa controller/action, sehingga jika
| kampus mengubah aturan, developer harus mencari dan mengubah banyak file.
|
| Nilai bisa di-override lewat .env tanpa mengubah kode.
|
*/

return [

    // IPS minimal untuk mendapatkan batas SKS tinggi.
    'ips_threshold' => (float) env('AKADEMIK_IPS_THRESHOLD', 3.00),

    // Batas SKS jika IPS semester sebelumnya >= ips_threshold.
    'max_sks_high' => (int) env('AKADEMIK_MAX_SKS_HIGH', 24),

    // Batas SKS jika IPS semester sebelumnya < ips_threshold.
    'max_sks_low' => (int) env('AKADEMIK_MAX_SKS_LOW', 20),

    // Mahasiswa semester 1 belum memiliki KHS, sehingga memakai batas ini.
    'max_sks_first_semester' => (int) env('AKADEMIK_MAX_SKS_FIRST_SEMESTER', 20),

    // Selisih maksimum IPS input mahasiswa vs hasil OCR agar dianggap "cocok".
    // Hanya sebagai petunjuk untuk dosen, bukan keputusan otomatis.
    'ocr_tolerance' => (float) env('AKADEMIK_OCR_TOLERANCE', 0.01),

];
