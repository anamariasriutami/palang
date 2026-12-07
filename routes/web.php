<?php

use App\Http\Controllers\DashboardController as AdminDashboard;
use App\Http\Controllers\DashboardController as DosenDashboard;
use App\Http\Controllers\DashboardController as MahasiswaDashboard;
use App\Http\Controllers\DosenController as AdminDosen;
use App\Http\Controllers\FakultasController as AdminFakultas;
use App\Http\Controllers\JadwalKuliahMhsController as JadwalKuliahMahasiswa;
use App\Http\Controllers\JadwalMatkulController as AdminJadwalMatkul;
use App\Http\Controllers\KelasController as AdminKelas;
use App\Http\Controllers\KHSController;
use App\Http\Controllers\KHSDosenController;
use App\Http\Controllers\KRSController as MahasiswaKRS;
use App\Http\Controllers\KRSDosenController as DosenKRS;
use App\Http\Controllers\MahasiswaController as AdminMahasiswa;
use App\Http\Controllers\MahasiswaController as BiodataMahasiswa;
use App\Http\Controllers\MatkulController as AdminMatkul;
use App\Http\Controllers\ProdiController as AdminProdi;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

Route::get('/dashboard', function () {
    if (auth()->user()->isAdmin()) {
        return redirect()->route('admin.dashboard');
    } elseif (auth()->user()->isDosen()) {
        return redirect()->route('dosen.dashboard');
    } else {
        return redirect()->route('mahasiswa.dashboard');
    }
})->middleware(['auth', 'verified'])->name('dashboard');

Route::view('/profile', 'profile')
    ->middleware(['auth'])
    ->name('profile');

// Admin Routes
Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard', [AdminDashboard::class, 'index'])->name('dashboard');
    Route::resource('mahasiswa', AdminMahasiswa::class)->except('show');
    Route::resource('fakultas', AdminFakultas::class)->except('show');
    Route::resource('kelas', AdminKelas::class)->except('show');
    Route::resource('dosen', AdminDosen::class)->except('show');
    Route::resource('prodi', AdminProdi::class)->except('show');
    Route::resource('matkul', AdminMatkul::class)->except('show');
    Route::resource('jadwal_matkul', AdminJadwalMatkul::class)->except('show');
    // Catatan: validasi KRS adalah wewenang dosen wali (SRS 3.4), bukan admin.
});

// Dosen Routes
Route::middleware(['auth', 'role:dosen'])->prefix('dosen')->name('dosen.')->group(function () {
    Route::get('/dashboard', [DosenDashboard::class, 'index'])->name('dashboard');

    Route::get('/krs', [DosenKRS::class, 'index'])->name('krs.index');
    Route::get('/krs/{mahasiswa_id}', [DosenKRS::class, 'show'])->name('krs.show');
    Route::put('/krs/{id}/approve', [DosenKRS::class, 'approveKrs'])->name('krs.approve');
    Route::put('/krs/{id}/reject', [DosenKRS::class, 'rejectKrs'])->name('krs.reject');

    Route::get('/khs', [KHSDosenController::class, 'index'])->name('khs.index');
    Route::get('/khs/{kh}', [KHSDosenController::class, 'show'])->name('khs.show');
    Route::get('/khs/{kh}/file', [KHSController::class, 'file'])->name('khs.file');
    Route::put('/khs/{kh}/verify', [KHSDosenController::class, 'verify'])->name('khs.verify');
    Route::put('/khs/{kh}/reject', [KHSDosenController::class, 'reject'])->name('khs.reject');
});

// Mahasiswa Routes
Route::middleware(['auth', 'role:mahasiswa'])->prefix('mahasiswa')->name('mahasiswa.')->group(function () {
    Route::get('/dashboard', [MahasiswaDashboard::class, 'index'])->name('dashboard');
    Route::get('/krs', [MahasiswaKRS::class, 'index'])->name('krs.index');
    Route::delete('/krs/{krs}', [MahasiswaKRS::class, 'destroy'])->name('krs.destroy');
    Route::post('/krs/add-temp', [MahasiswaKRS::class, 'addTemp'])->name('krs.addTemp');
    Route::delete('/krs/remove-temp/{matkulId}', [MahasiswaKRS::class, 'removeTemp'])->name('krs.removeTemp');
    Route::post('/krs/finalize', [MahasiswaKRS::class, 'finalize'])->name('krs.finalize');

    // KHS Routes
    Route::get('/khs', [KHSController::class, 'index'])
        ->name('khs.index');

    Route::get('/khs/create', [KHSController::class, 'create'])
        ->name('khs.create');

    Route::post('/khs', [KHSController::class, 'store'])
        ->name('khs.store');

    Route::get('/khs/{kh}/file', [KHSController::class, 'file'])
        ->name('khs.file');

    Route::delete('/khs/{kh}', [KHSController::class, 'destroy'])
        ->name('khs.destroy');

    Route::get('/biodata', [BiodataMahasiswa::class, 'biodata'])->name('biodata.index');
    Route::get('/biodata/edit', [BiodataMahasiswa::class, 'editBiodata'])->name('biodata.edit');
    Route::put('/biodata', [BiodataMahasiswa::class, 'updateBiodata'])->name('biodata.update');

    Route::get('/jadwal_kuliah', [JadwalKuliahMahasiswa::class, 'index'])->name('jadwal_kuliah.index');
});

require __DIR__.'/auth.php';
