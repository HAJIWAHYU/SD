<?php

use App\Http\Controllers\Admin\BidangController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\KodeArsipController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\DisposisiController;
use App\Http\Controllers\KabidController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SuratKeluarController;
use App\Http\Controllers\SuratMasukController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('login');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
});

Route::middleware(['auth'])->group(function () {
    Route::get('/kabid/dashboard', [KabidController::class, 'index'])
        ->name('kabid.dashboard');

    // Surat Masuk & Disposisi
    Route::get('/surat-masuk/{suratMasuk}/download', [SuratMasukController::class, 'download'])
        ->name('surat-masuk.download');
    Route::post('/surat-masuk/{suratMasuk}/verifikasi-ajudan', [SuratMasukController::class, 'verifikasiAjudan'])
        ->name('surat-masuk.verifikasi-ajudan');
    Route::post('/surat-masuk/{suratMasuk}/disposisi', [DisposisiController::class, 'storePimpinan'])
        ->name('surat-masuk.disposisi.store');
    Route::post('/surat-masuk/{suratMasuk}/kembalikan-admin', [DisposisiController::class, 'kembalikanKeAdmin'])
        ->name('surat-masuk.kembalikan-admin');
    Route::post('/surat-masuk/{suratMasuk}/kirim-unit', [DisposisiController::class, 'kirimKeUnit'])
        ->name('surat-masuk.kirim-unit');
    Route::post('/surat-masuk/{suratMasuk}/arsipkan', [DisposisiController::class, 'arsipkan'])
        ->name('surat-masuk.arsipkan');
    Route::get('/surat-masuk/{suratMasuk}/lembar-disposisi', [DisposisiController::class, 'lembarDisposisi'])
        ->name('surat-masuk.lembar-disposisi');
    Route::resource('surat-masuk', SuratMasukController::class);

    Route::get('/disposisi', [DisposisiController::class, 'index'])->name('disposisi.index');
    Route::post('/disposisi-penerima/{penerima}/terima', [DisposisiController::class, 'terima'])
        ->name('disposisi-penerima.terima');
    Route::post('/disposisi-penerima/{penerima}/teruskan', [DisposisiController::class, 'teruskan'])
        ->name('disposisi-penerima.teruskan');
    Route::post('/disposisi-penerima/{penerima}/tindak-lanjut', [DisposisiController::class, 'tindakLanjut'])
        ->name('disposisi-penerima.tindak-lanjut');
    Route::get('/disposisi-penerima/{penerima}/bukti', [DisposisiController::class, 'downloadBukti'])
        ->name('disposisi-penerima.bukti');

    // Surat Keluar
    Route::get('/surat-keluar/{suratKeluar}/download/{tipe}', [SuratKeluarController::class, 'download'])
        ->whereIn('tipe', ['draft', 'final'])
        ->name('surat-keluar.download');
    Route::post('/surat-keluar/{suratKeluar}/beri-nomor', [SuratKeluarController::class, 'beriNomor'])
        ->name('surat-keluar.beri-nomor');
    Route::post('/surat-keluar/{suratKeluar}/ttd-kabid', [SuratKeluarController::class, 'ttdKabid'])
        ->name('surat-keluar.ttd-kabid');
    Route::post('/surat-keluar/{suratKeluar}/verifikasi-ajudan', [SuratKeluarController::class, 'verifikasiAjudan'])
        ->name('surat-keluar.verifikasi-ajudan');
    Route::post('/surat-keluar/{suratKeluar}/ttd-pimpinan', [SuratKeluarController::class, 'ttdPimpinan'])
        ->name('surat-keluar.ttd-pimpinan');
    Route::post('/surat-keluar/{suratKeluar}/distribusi', [SuratKeluarController::class, 'distribusi'])
        ->name('surat-keluar.distribusi');
    Route::post('/surat-keluar/{suratKeluar}/batalkan', [SuratKeluarController::class, 'batalkan'])
        ->name('surat-keluar.batalkan');
    Route::resource('surat-keluar', SuratKeluarController::class);

    // Laporan & Cetak Buku Agenda
    Route::get('/laporan', [LaporanController::class, 'index'])->name('laporan.index');
    Route::get('/laporan/buku-agenda-masuk', [LaporanController::class, 'cetakSuratMasuk'])->name('laporan.cetak-masuk');
    Route::get('/laporan/buku-agenda-keluar', [LaporanController::class, 'cetakSuratKeluar'])->name('laporan.cetak-keluar');
    Route::get('/laporan/csv-masuk', [LaporanController::class, 'exportCsvMasuk'])->name('laporan.csv-masuk');
    Route::get('/laporan/csv-keluar', [LaporanController::class, 'exportCsvKeluar'])->name('laporan.csv-keluar');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

Route::middleware(['auth', 'role:admin'])->group(function () {
    Route::resource('user', UserController::class)->except(['show']);
    Route::resource('bidang', BidangController::class)->except(['show']);
    Route::resource('kode-arsip', KodeArsipController::class)->except(['show']);
    Route::get('/settings', [SettingController::class, 'index'])->name('settings.index');
    Route::put('/settings', [SettingController::class, 'update'])->name('settings.update');
});

require __DIR__.'/auth.php';
