<?php

namespace App\Services;

/**
 * Keputusan verifikasi KHS selalu dibuat oleh dosen wali (manual).
 *
 * OCR hanya berfungsi sebagai PETUNJUK: hasil baca IPS dari foto KHS
 * dibandingkan dengan IPS yang diketik mahasiswa, lalu ditampilkan ke dosen.
 * Alasan tidak memakai OCR untuk keputusan otomatis:
 * - akurasi OCR pada foto (miring, buram, format KHS berbeda) tidak dapat dijamin;
 * - salah verifikasi berdampak langsung pada batas SKS mahasiswa.
 */
class KhsVerificationService
{
    /** Status awal setiap KHS yang baru diunggah. */
    public function initialStatus(): string
    {
        return 'pending';
    }

    /**
     * Apakah IPS input mahasiswa cocok dengan hasil OCR?
     * null = OCR tidak berhasil membaca IPS, sehingga tidak dapat dibandingkan.
     */
    public function ocrMatches(?float $inputIps, ?float $ocrIps): ?bool
    {
        if ($inputIps === null || $ocrIps === null) {
            return null;
        }

        return abs($inputIps - $ocrIps) <= (float) config('akademik.ocr_tolerance', 0.01) + 1e-9;
    }

    /**
     * Ambil nilai IPS dari teks hasil OCR.
     *
     * Prioritas: angka setelah label "IP"/"IPS"/"IP Semester". Jika tidak ada
     * label, baru pakai angka desimal pertama (format 0.00–4.00). Mengambil
     * angka pertama saja berisiko salah, karena KHS juga memuat bobot nilai
     * seperti "4.00" atau "3.50" per mata kuliah.
     */
    public function extractIps(string $ocrText): ?float
    {
        $number = '([0-4][.,][0-9]{2})';

        if (preg_match('/\bIP\s*S?(?:emester)?\b\s*[:=]?\s*'.$number.'/i', $ocrText, $m)) {
            return (float) str_replace(',', '.', $m[1]);
        }

        if (preg_match('/(?<![0-9])'.$number.'(?![0-9])/', $ocrText, $m)) {
            return (float) str_replace(',', '.', $m[1]);
        }

        return null;
    }

    /** Status di database adalah satu-satunya sumber kebenaran. */
    public function isValid($khs): bool
    {
        return $khs?->status_verifikasi === 'valid';
    }
}
