<?php

namespace Database\Seeders;

use App\Models\Dosen;
use App\Models\Fakulta;
use App\Models\JadwalMatkul;
use App\Models\Kela;
use App\Models\Kh;
use App\Models\Mahasiswa;
use App\Models\Matkul;
use App\Models\Prodi;
use App\Models\User;
use App\Services\AcademicTermResolver;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Data demo SIMAKMA.
 *
 * Semua akun memakai password: "password"
 *
 *   admin@palang.test       Admin akademik
 *   dosen@palang.test       Dosen wali Andi & Bunga
 *   dosen2@palang.test      Dosen wali Citra (untuk demo pembatasan akses)
 *   mahasiswa@palang.test   Andi  - KHS sudah valid, siap mengisi KRS
 *   mahasiswa2@palang.test  Bunga - KHS menunggu verifikasi dosen
 *   mahasiswa3@palang.test  Citra - belum mengunggah KHS
 *
 * Periode jadwal dihitung dari tanggal hari ini, sehingga demo selalu
 * relevan kapan pun seeder dijalankan.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $terms = app(AcademicTermResolver::class);

        $fakultas = Fakulta::create(['name' => 'Fakultas Teknologi Industri']);
        $informatika = Prodi::create(['fakultas_id' => $fakultas->id, 'name' => 'Teknik Informatika']);
        Prodi::create(['fakultas_id' => $fakultas->id, 'name' => 'Sistem Informasi']);

        $this->user('Admin Akademik', 'admin@palang.test', 'admin');

        $dosen1 = Dosen::create([
            'user_id' => $this->user('Dr. Budi Santoso', 'dosen@palang.test', 'dosen')->id,
            'prodi_id' => $informatika->id,
            'name' => 'Dr. Budi Santoso',
            'nip' => 1987010120150401,
            'alamat' => 'Jl. Bendungan Sigura-gura No. 2, Malang',
            'gender' => 'L',
            'religion' => 'Islam',
        ]);

        $dosen2 = Dosen::create([
            'user_id' => $this->user('Siti Rahma, M.Kom', 'dosen2@palang.test', 'dosen')->id,
            'prodi_id' => $informatika->id,
            'name' => 'Siti Rahma, M.Kom',
            'nip' => 1990020220180402,
            'alamat' => 'Jl. Raya Karanglo KM 2, Malang',
            'gender' => 'P',
            'religion' => 'Islam',
        ]);

        $andi = $this->mahasiswa('Andi Pratama', 'mahasiswa@palang.test', 2318001, $dosen1, $informatika);
        $bunga = $this->mahasiswa('Bunga Lestari', 'mahasiswa2@palang.test', 2318002, $dosen1, $informatika);
        $this->mahasiswa('Citra Dewi', 'mahasiswa3@palang.test', 2318003, $dosen2, $informatika);

        // KHS semester sebelumnya (syarat KRS semester berjalan).
        $previous = $terms->previousPeriod($andi);

        if ($previous) {
            Kh::create([
                'mahasiswa_id' => $andi->id,
                'ips' => 3.45,
                'ips_ocr' => 3.45,
                'tahun_akademik' => $previous['tahun_akademik'],
                'semester' => $previous['semester'],
                'status_verifikasi' => 'valid',
            ]);

            Kh::create([
                'mahasiswa_id' => $bunga->id,
                'ips' => 2.80,
                'ips_ocr' => 2.60,
                'tahun_akademik' => $previous['tahun_akademik'],
                'semester' => $previous['semester'],
                'status_verifikasi' => 'pending',
            ]);
        }

        // Kelas & mata kuliah yang dibuka pada periode berjalan.
        $current = $terms->currentPeriod($andi);

        $kelasA = Kela::create(['name' => 'Kelas A', 'ruang' => 'Lab Pemrograman 1', 'kapasitas' => 40]);
        $kelasB = Kela::create(['name' => 'Kelas B', 'ruang' => 'Ruang 2.04', 'kapasitas' => 30]);
        $kelasKecil = Kela::create(['name' => 'Kelas Seminar', 'ruang' => 'Ruang Sidang', 'kapasitas' => 1]);

        $courses = [
            // [kode, nama, sks, kelas, hari, mulai, selesai]
            ['IF7101', 'Cloud Computing', 3, $kelasA, 'Senin', '08:00', '10:30'],
            ['IF7102', 'Manajemen Proyek Perangkat Lunak', 3, $kelasB, 'Senin', '10:00', '12:30'], // bentrok dgn Cloud Computing
            ['IF7103', 'Enterprise Resource Planning', 3, $kelasA, 'Selasa', '08:00', '10:30'],
            ['IF7104', 'Metode Numerik', 3, $kelasB, 'Rabu', '13:00', '15:30'],
            ['IF7105', 'Pemrograman Mobile', 4, $kelasA, 'Kamis', '08:00', '11:20'],
            ['IF7106', 'Keamanan Sistem Informasi', 3, $kelasB, 'Jumat', '13:00', '15:30'],
            ['IF7107', 'Seminar Teknologi', 2, $kelasKecil, 'Jumat', '08:00', '09:40'], // kapasitas 1
            ['IF7108', 'Metodologi Penelitian', 2, $kelasA, 'Selasa', '13:00', '14:40'],
        ];

        foreach ($courses as [$kode, $nama, $sks, $kelas, $hari, $mulai, $selesai]) {
            $matkul = Matkul::create([
                'prodi_id' => $informatika->id,
                'dosen_id' => $dosen1->id,
                'kode_mk' => $kode,
                'name' => $nama,
                'sks' => $sks,
                'semester' => $current['semester'],
            ]);

            JadwalMatkul::create([
                'kelas_id' => $kelas->id,
                'matkul_id' => $matkul->id,
                'tahun_akademik' => $current['tahun_akademik'],
                'semester' => $current['semester'],
                'hari' => $hari,
                'jam_mulai' => $mulai,
                'jam_selesai' => $selesai,
            ]);
        }
    }

    private function user(string $name, string $email, string $role): User
    {
        $user = User::create([
            'name' => $name,
            'email' => $email,
            'password' => Hash::make('password'),
            'role' => $role,
            'status' => 'aktif',
        ]);

        $user->forceFill(['email_verified_at' => now()])->save();

        return $user;
    }

    private function mahasiswa(string $name, string $email, int $nim, Dosen $doswal, Prodi $prodi): Mahasiswa
    {
        return Mahasiswa::create([
            'user_id' => $this->user($name, $email, 'mahasiswa')->id,
            'doswal_id' => $doswal->id,
            'prodi_id' => $prodi->id,
            'nim' => $nim,
            'angkatan' => 2023,
            'alamat' => 'Malang, Jawa Timur',
            'no_telp' => '081234567890',
            'gender' => 'L',
            'religion' => 'Katolik',
            'tahun_akademik' => 2023,
        ]);
    }
}
