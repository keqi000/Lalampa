<?php

use App\Http\Controllers\Admin\ArsipAdminController;
use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\InstrumenReviewController;
use App\Http\Controllers\Admin\KategoriController;
use App\Http\Controllers\Admin\LampiranTypeController;
use App\Http\Controllers\Admin\KonfigurasiController;
use App\Http\Controllers\Admin\LaporanAdminController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Arsip\ArsipController;
use App\Http\Controllers\Arsip\UnduhController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Eksternal\BiodataEksternalController;
use App\Http\Controllers\Laporan\LampiranBiodataController;
use App\Http\Controllers\Laporan\LampiranDinamisController;
use App\Http\Controllers\Laporan\LampiranController;
use App\Http\Controllers\Laporan\LampiranDokumenController;
use App\Http\Controllers\Laporan\LaporanController;
use App\Http\Controllers\Laporan\PersetujuanController;
use App\Http\Controllers\NotifikasiController;
use App\Http\Controllers\Panduan\PanduanController;
use App\Http\Controllers\Panduan\VerifikasiPanduanController;
use App\Http\Controllers\ProfilController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return Auth::check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
});

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->middleware('throttle:5,1')->name('login.attempt');

    Route::get('/forgot-password', [PasswordResetController::class, 'showLinkRequestForm'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'sendResetLinkEmail'])->middleware('throttle:5,1')->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'showResetForm'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'reset'])->middleware('throttle:5,1')->name('password.update');
});

Route::middleware('valid_biodata_token')->prefix('isi-biodata')->name('eksternal.biodata.')->group(function () {
    Route::get('/{token}', [BiodataEksternalController::class, 'showForm'])->name('form');
    Route::post('/{token}', [BiodataEksternalController::class, 'submit'])->middleware('throttle:10,1')->name('submit');
});

Route::middleware(['auth', 'active_user'])->group(function () {
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::prefix('arsip')->name('arsip.')->group(function () {
        Route::get('/', [ArsipController::class, 'index'])->name('index');
        Route::get('/create', [ArsipController::class, 'create'])->name('create');
        Route::post('/', [ArsipController::class, 'store'])->name('store');
        Route::get('/{arsip}', [ArsipController::class, 'show'])->name('show');
        Route::delete('/{arsip}', [ArsipController::class, 'destroy'])->name('destroy');
        Route::get('/{arsip}/unduh', [UnduhController::class, 'download'])->name('download');
        Route::get('/{arsip}/preview', [UnduhController::class, 'preview'])->name('preview');
    });

    Route::prefix('panduan')->name('panduan.')->group(function () {
        Route::get('/', [PanduanController::class, 'index'])->name('index');
        Route::get('/create', [PanduanController::class, 'create'])->name('create');
        Route::post('/', [PanduanController::class, 'store'])->name('store');

        Route::middleware('role:kasubag')->group(function () {
            Route::get('/verifikasi', [VerifikasiPanduanController::class, 'index'])->name('verifikasi.index');
            Route::post('/{panduan}/verifikasi', [VerifikasiPanduanController::class, 'process'])->name('verifikasi.process');
        });

        Route::get('/{panduan}', [PanduanController::class, 'show'])->name('show');
        Route::get('/{panduan}/edit', [PanduanController::class, 'edit'])->name('edit');
        Route::put('/{panduan}', [PanduanController::class, 'update'])->name('update');
        Route::delete('/{panduan}', [PanduanController::class, 'destroy'])->name('destroy');
        Route::get('/{panduan}/preview', [PanduanController::class, 'preview'])->name('preview');
        Route::get('/{panduan}/unduh', [PanduanController::class, 'download'])->name('download');
    });

    Route::prefix('laporan')->name('laporan.')->group(function () {
        Route::get('/', [LaporanController::class, 'index'])->name('index');
        Route::get('/create', [LaporanController::class, 'create'])->name('create');
        Route::post('/', [LaporanController::class, 'store'])->name('store');
        Route::get('/{laporan}', [LaporanController::class, 'show'])->name('show');
        Route::get('/{laporan}/edit', [LaporanController::class, 'edit'])->name('edit');
        Route::put('/{laporan}', [LaporanController::class, 'update'])->name('update');
        Route::post('/{laporan}/autosave', [LaporanController::class, 'autosave'])->name('autosave');
        Route::post('/{laporan}/kirim', [LaporanController::class, 'submit'])->name('submit');
        Route::delete('/{laporan}', [LaporanController::class, 'destroy'])->name('destroy');
        Route::get('/{laporan}/preview-pdf', [LaporanController::class, 'previewPdf'])->name('pdf.preview');
        Route::get('/{laporan}/pdf', [LaporanController::class, 'downloadPdf'])->name('pdf.download');

        Route::prefix('/{laporan}/lampiran')->name('lampiran.')->group(function () {
            Route::get('/dinamis/{slug}', [LampiranDinamisController::class, 'show'])->name('dynamic');
            Route::post('/dinamis/{slug}', [LampiranDinamisController::class, 'store'])->name('dynamic.store');
            Route::delete('/dinamis/entri/{entry}', [LampiranDinamisController::class, 'destroy'])->name('dynamic.destroy');
            Route::get('/dinamis/entri/{entry}/file/{fieldPath}', [LampiranDinamisController::class, 'downloadFile'])->name('dynamic.file');
            Route::get('/rapat-rutin', [LampiranController::class, 'rapatRutin'])->name('rapat-rutin');
            Route::post('/rapat-rutin', [LampiranController::class, 'storeRapatRutin'])->name('rapat-rutin.store');
            Route::get('/rapat-tidak-rutin', [LampiranController::class, 'rapatTidakRutin'])->name('rapat-tidak-rutin');
            Route::post('/rapat-tidak-rutin', [LampiranController::class, 'storeRapatTidakRutin'])->name('rapat-tidak-rutin.store');
            Route::delete('/rapat/{rapat}', [LampiranController::class, 'destroyRapat'])->name('rapat.destroy');

            Route::get('/monev', [LampiranController::class, 'monev'])->name('monev');
            Route::post('/monev', [LampiranController::class, 'storeMonev'])->name('monev.store');
            Route::delete('/monev/{monev}', [LampiranController::class, 'destroyMonev'])->name('monev.destroy');

            Route::get('/biodata', [LampiranBiodataController::class, 'index'])->name('biodata');
            Route::put('/biodata/link', [LampiranBiodataController::class, 'updateLink'])->name('biodata.link');
            Route::post('/biodata/regenerate', [LampiranBiodataController::class, 'regenerateToken'])->name('biodata.regenerate');
            Route::post('/biodata/approve-all', [LampiranBiodataController::class, 'approveAll'])->name('biodata.approve-all');
            Route::get('/biodata/{biodata}/file/{fieldPath}', [LampiranBiodataController::class, 'downloadFile'])->name('biodata.file');
            Route::put('/biodata/{biodata}', [LampiranBiodataController::class, 'verify'])->name('biodata.verify');
            Route::delete('/biodata/{biodata}', [LampiranBiodataController::class, 'destroy'])->name('biodata.destroy');

            Route::get('/dokumen', [LampiranDokumenController::class, 'index'])->name('dokumen');
            Route::post('/dokumen', [LampiranDokumenController::class, 'store'])->name('dokumen.store');
            Route::post('/dokumen/{dokumen}/reorder', [LampiranDokumenController::class, 'reorder'])->name('dokumen.reorder');
            Route::delete('/dokumen/{dokumen}', [LampiranDokumenController::class, 'destroy'])->name('dokumen.destroy');
        });
    });

    Route::get('/lampiran-dokumen/{dokumen}/preview', [LampiranDokumenController::class, 'preview'])->name('lampiran-dokumen.preview');
    Route::get('/lampiran-dokumen/{dokumen}/unduh', [LampiranDokumenController::class, 'download'])->name('lampiran-dokumen.download');

    Route::middleware('role:spi,kasubag,kepala_bpmp,admin')->prefix('persetujuan')->name('persetujuan.')->group(function () {
        Route::get('/', [PersetujuanController::class, 'index'])->name('index');
        Route::get('/{laporan}', [PersetujuanController::class, 'show'])->name('show');
        Route::post('/{laporan}', [PersetujuanController::class, 'process'])->name('process');
    });

    Route::prefix('notifikasi')->name('notifikasi.')->group(function () {
        Route::get('/', [NotifikasiController::class, 'index'])->name('index');
        Route::post('/baca-semua', [NotifikasiController::class, 'markAllAsRead'])->name('read-all');
        Route::post('/{id}/baca', [NotifikasiController::class, 'markAsRead'])->name('read');
    });

    Route::get('/profil', [ProfilController::class, 'edit'])->name('profil.edit');
    Route::put('/profil', [ProfilController::class, 'update'])->name('profil.update');
    Route::put('/profil/password', [ProfilController::class, 'updatePassword'])->name('profil.password');

    Route::middleware(['role:admin', 'log_activity'])->prefix('admin')->name('admin.')->group(function () {
        Route::get('/', [AdminDashboardController::class, 'index'])->name('dashboard');

        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::get('/users/create', [UserController::class, 'create'])->name('users.create');
        Route::post('/users', [UserController::class, 'store'])->name('users.store');
        Route::get('/users/{user}/edit', [UserController::class, 'edit'])->name('users.edit');
        Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');
        Route::post('/users/{user}/toggle-active', [UserController::class, 'toggleActive'])->name('users.toggle-active');

        Route::get('/kategori', [KategoriController::class, 'index'])->name('kategori.index');
        Route::post('/kategori', [KategoriController::class, 'store'])->name('kategori.store');
        Route::put('/kategori/{kategori}', [KategoriController::class, 'update'])->name('kategori.update');
        Route::delete('/kategori/{kategori}', [KategoriController::class, 'destroy'])->name('kategori.destroy');

        Route::get('/instrumen', [InstrumenReviewController::class, 'index'])->name('instrumen.index');
        Route::post('/instrumen', [InstrumenReviewController::class, 'store'])->name('instrumen.store');
        Route::put('/instrumen/{instrumen}', [InstrumenReviewController::class, 'update'])->name('instrumen.update');
        Route::delete('/instrumen/{instrumen}', [InstrumenReviewController::class, 'destroy'])->name('instrumen.destroy');

        Route::get('/arsip', [ArsipAdminController::class, 'index'])->name('arsip.index');
        Route::put('/arsip/{arsip}', [ArsipAdminController::class, 'update'])->name('arsip.update');
        Route::delete('/arsip/{arsip}', [ArsipAdminController::class, 'destroy'])->name('arsip.destroy');
        Route::post('/arsip/{id}/restore', [ArsipAdminController::class, 'restore'])->name('arsip.restore');

        Route::get('/laporan', [LaporanAdminController::class, 'index'])->name('laporan.index');

        Route::get('/konfigurasi', [KonfigurasiController::class, 'index'])->name('konfigurasi.index');
        Route::put('/konfigurasi', [KonfigurasiController::class, 'update'])->name('konfigurasi.update');
        Route::get('/jenis-lampiran', [LampiranTypeController::class, 'index'])->name('lampiran-types.index');
        Route::post('/jenis-lampiran', [LampiranTypeController::class, 'store'])->name('lampiran-types.store');
        Route::put('/jenis-lampiran/{type}', [LampiranTypeController::class, 'update'])->name('lampiran-types.update');

        Route::get('/audit-log', [AuditLogController::class, 'index'])->name('audit-log.index');
    });
});
