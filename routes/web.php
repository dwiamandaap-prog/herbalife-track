<?php

use App\Http\Controllers\Admin\AnggotaController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\PasswordAwalController;
use App\Http\Controllers\RiwayatController;
use App\Http\Controllers\Admin\PemeriksaanController;
use App\Http\Controllers\EksporController;
use App\Http\Controllers\GrafikController;
use App\Http\Controllers\Admin\JadwalController;
use App\Http\Controllers\Admin\PengingatController;
use App\Http\Controllers\TargetController;
use App\Http\Controllers\Admin\RekomendasiAnggotaController;
use App\Http\Controllers\Admin\HasilPemeriksaanController;
use Illuminate\Support\Facades\Route;

// --- Tamu -------------------------------------------------------------------
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'tampilkanLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1')->name('login.proses');
});

// P-02: dibuka dari tautan email (boleh diakses tanpa login).
Route::get('/atur-password/{token}', [PasswordAwalController::class, 'tampilkan'])->name('password.awal');
Route::post('/atur-password/{token}', [PasswordAwalController::class, 'simpan'])
    ->middleware('throttle:10,1')->name('password.awal.simpan');

// --- Sudah login -------------------------------------------------------------
Route::middleware('auth')->group(function () {
    Route::get('/', [AuthController::class, 'beranda'])->name('beranda');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
});

// --- Admin (FR-04, FR-05) -----------------------------------------------------
Route::middleware(['auth', 'peran:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('/anggota', [AnggotaController::class, 'index'])->name('anggota.index');
    Route::post('/anggota', [AnggotaController::class, 'store'])->name('anggota.store');
    Route::put('/anggota/{anggota}', [AnggotaController::class, 'update'])->whereNumber('anggota')->name('anggota.update');
    Route::post('/anggota/{anggota}/nonaktifkan', [AnggotaController::class, 'nonaktifkan'])->whereNumber('anggota')->name('anggota.nonaktifkan');
    Route::post('/anggota/{anggota}/aktifkan', [AnggotaController::class, 'aktifkan'])->whereNumber('anggota')->name('anggota.aktifkan');
    Route::post('/anggota/{anggota}/kirim-ulang', [AnggotaController::class, 'kirimUlang'])->whereNumber('anggota')->name('anggota.kirim-ulang');
        Route::get('/hasil-pemeriksaan', [HasilPemeriksaanController::class, 'index'])->name('hasil.index');
    Route::get('/pemeriksaan', [PemeriksaanController::class, 'index'])->name('pemeriksaan.index');
    Route::post('/pemeriksaan', [PemeriksaanController::class, 'store'])->name('pemeriksaan.store');
    Route::put('/pemeriksaan/{pemeriksaan}', [PemeriksaanController::class, 'update'])->whereNumber('pemeriksaan')->name('pemeriksaan.update');
    Route::delete('/pemeriksaan/{pemeriksaan}', [PemeriksaanController::class, 'destroy'])->whereNumber('pemeriksaan')->name('pemeriksaan.destroy');
        // Jadwal pemeriksaan (P-06)
    Route::get('/jadwal', [JadwalController::class, 'index'])->name('jadwal.index');
    Route::put('/jadwal/{jadwal}', [JadwalController::class, 'update'])->whereNumber('jadwal')->name('jadwal.update');

    // Pengingat WhatsApp (P-07)
    Route::get('/pengingat', [PengingatController::class, 'index'])->name('pengingat.index');
    Route::put('/pengingat/template', [PengingatController::class, 'simpanTemplate'])->name('pengingat.template');
    Route::post('/pengingat/{pengingat}/terkirim', [PengingatController::class, 'terkirim'])->whereNumber('pengingat')->name('pengingat.terkirim');
    Route::post('/pengingat/{pengingat}/lewati', [PengingatController::class, 'lewati'])->whereNumber('pengingat')->name('pengingat.lewati');
     Route::get('/rekomendasi', [RekomendasiAnggotaController::class, 'index'])->name('rekomendasi.index');
});

// --- Anggota (FR-05: hanya data milik sendiri) ----------------------------------
Route::middleware(['auth', 'peran:anggota'])->group(function () {
    Route::get('/riwayat', [RiwayatController::class, 'index'])->name('riwayat.index');
    Route::get('/grafik', [GrafikController::class, 'index'])->name('grafik.index');
    Route::get('/target', [TargetController::class, 'index'])->name('target.index');
    Route::post('/target', [TargetController::class, 'simpan'])->name('target.simpan');
    Route::post('/target/rekomendasi', [TargetController::class, 'buatRekomendasi'])->middleware('throttle:10,1')->name('target.rekomendasi');
});

// --- Ekspor laporan: admin dan anggota (isi dibatasi di controller) -------------
Route::middleware(['auth', 'peran:admin,anggota'])->group(function () {
    Route::get('/ekspor', [EksporController::class, 'index'])->name('ekspor.index');
    Route::get('/ekspor/unduh', [EksporController::class, 'unduh'])->middleware('throttle:20,1')->name('ekspor.unduh');
});
