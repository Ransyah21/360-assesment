<?php

use App\Http\Middleware\PastikanPeran;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\PenilaianController;
use App\Http\Controllers\ProfilController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard');


Route::middleware(['auth', PastikanPeran::class.':karyawan,atasan'])->group(function () {
        // dashboard, penilaian, laporan, profil/foto
});
Route::middleware(['auth', PastikanPeran::class.':hr_admin'])->group(function () {
    // semua rute /hr/...
});

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'form'])->name('login');
    Route::post('/login', [LoginController::class, 'masuk'])->middleware('throttle:10,1')->name('login.proses');
});

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/penilaian', [PenilaianController::class, 'index'])->name('penilaian');
    Route::post('/penilaian', [PenilaianController::class, 'store'])->name('penilaian.store');
    Route::get('/laporan', [LaporanController::class, 'index'])->name('laporan');
    Route::post('/profil/foto', [ProfilController::class, 'simpan'])->name('profil.foto');
    Route::post('/profil/password', [\App\Http\Controllers\ProfilController::class, 'gantiPassword'])->name('profil.password');
    Route::delete('/profil/foto', [ProfilController::class, 'hapus'])->name('profil.foto.hapus');
    Route::post('/logout', [LoginController::class, 'keluar'])->name('logout');

    require __DIR__.'/hr.php';
});

Route::post('/hr/karyawan/{id}/toggle-aktif', [\App\Http\Controllers\Hr\HrPortalController::class, 'toggleAktifKaryawan'])->name('hr.karyawan.toggle-aktif')->middleware(['auth']);
