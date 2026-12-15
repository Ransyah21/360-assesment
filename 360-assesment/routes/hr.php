<?php

use App\Http\Controllers\Hr\HrPortalController;
use App\Http\Middleware\EnsureHr;
use Illuminate\Support\Facades\Route;

Route::prefix('hr')->name('hr.')->middleware(['auth', EnsureHr::class])->controller(HrPortalController::class)->group(function () {
    // 1. Dashboard & Manajemen Karyawan
    Route::get('/dashboard', 'dashboard')->name('dashboard');
    Route::post('/karyawan', 'storeKaryawan')->name('karyawan.store');
    Route::put('/karyawan/{id}/relasi', 'updateRelasiKaryawan')->name('karyawan.relasi');
    Route::post('/karyawan/{id}/buka-blokir', 'bukaBlokir')->name('karyawan.unblock');
    Route::post('/karyawan/{id}/reset-password', 'resetPassword')->name('karyawan.reset-password');
    Route::post('/pengingat', 'kirimPengingat')->name('pengingat');

    // 2. Periode, Bobot & Kamus Kompetensi
    Route::get('/periode', 'periode')->name('periode');
    Route::post('/periode', 'storePeriode')->name('periode.store');
    Route::post('/periode/{id}/toggle-status', 'toggleStatusPeriode')->name('periode.toggle');
    Route::post('/bobot', 'updateBobot')->name('bobot.update');
    Route::get('/kompetensi', fn () => redirect('/hr/periode#kamus-kompetensi'))->name('kompetensi');
    Route::post('/kompetensi', 'storeKompetensi')->name('kompetensi.store');
    Route::get('/kompetensi/export', 'exportKompetensi')->name('kompetensi.export');

    // 3. Bank Pertanyaan BARS
    Route::get('/kuesioner', 'kuesioner')->name('kuesioner');
    Route::post('/pertanyaan', 'storePertanyaan')->name('pertanyaan.store');
    Route::post('/pertanyaan/{id}/toggle', 'togglePertanyaan')->name('pertanyaan.toggle');
    Route::delete('/pertanyaan/{id}', 'deletePertanyaan')->name('pertanyaan.delete');

    // 4. Rekap Laporan 360, Kalibrasi & PDF
    Route::get('/laporan', 'laporan')->name('laporan');
    Route::post('/laporan/hitung', 'hitungRekap360')->name('laporan.hitung');
    Route::post('/laporan/{idRekap}/kalibrasi', 'simpanKalibrasi')->name('laporan.kalibrasi');
    Route::post('/laporan/publikasi', 'publikasikanSemua')->name('laporan.publikasi');
    Route::get('/laporan/export-csv', 'exportRekapCsv')->name('laporan.export');
    Route::get('/laporan/{idRekap}/cetak', 'cetakRapor')->name('laporan.cetak');
});
