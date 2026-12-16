<?php

use App\Http\Controllers\AktivitasController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DowntimeController;
use App\Http\Controllers\LandingController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\MasterDataController;
use App\Http\Controllers\MesinController;
use App\Http\Controllers\NotifikasiController;
use App\Http\Controllers\ProduksiController;
use App\Http\Controllers\TargetController;
use Illuminate\Support\Facades\Route;

Route::get('/', LandingController::class)->name('landing');
Route::get('/contoh-rekap', [LandingController::class, 'sample'])->name('landing.contoh');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'create'])->name('login');
    Route::post('/login', [AuthController::class, 'store'])->name('login.store');
});

Route::middleware(['auth', 'active'])->group(function () {
    Route::post('/logout', [AuthController::class, 'destroy'])->name('logout');

    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    Route::get('/produksi', [ProduksiController::class, 'index'])->name('produksi.index');
    Route::middleware('role:OPERATOR,ADMIN,SUPERVISOR')->group(function () {
        Route::post('/produksi', [ProduksiController::class, 'store'])->name('produksi.store');
        Route::post('/produksi/stok-masuk', [ProduksiController::class, 'storeStokMasuk'])->name('produksi.stok.store');
        Route::post('/produksi/pasang-jig', [ProduksiController::class, 'storePasangJig'])->name('produksi.jig.store');
        Route::post('/produksi/gerek/{jig}/lanjut', [ProduksiController::class, 'advanceGerek'])->name('produksi.gerek.advance');
        Route::post('/produksi/open', [ProduksiController::class, 'storeOpenBatch'])->name('produksi.open.store');
        Route::post('/produksi/open/{openBatch}/lanjut', [ProduksiController::class, 'advanceOpen'])->name('produksi.open.advance');
    });
    Route::post('/produksi/{produksi}/verifikasi', [ProduksiController::class, 'verify'])
        ->middleware('role:SUPERVISOR,ADMIN')
        ->name('produksi.verify');
    Route::put('/produksi/stok-masuk/{stokMasuk}', [ProduksiController::class, 'auditStokMasuk'])
        ->middleware('role:SUPERVISOR,ADMIN')
        ->name('produksi.stok.audit');

    Route::get('/mesin', [MesinController::class, 'index'])->name('mesin.index');
    Route::patch('/mesin/{mesin}/status', [MesinController::class, 'updateStatus'])
        ->middleware('role:ADMIN,SUPERVISOR')
        ->name('mesin.status');

    Route::middleware('role:OPERATOR,SUPERVISOR,ADMIN')->group(function () {
        Route::post('/downtime', [DowntimeController::class, 'store'])->name('downtime.store');
        Route::put('/downtime/{downtime}/selesai', [DowntimeController::class, 'resolve'])->name('downtime.resolve');
    });

    Route::get('/target', [TargetController::class, 'index'])->name('target.index');
    Route::middleware('role:ADMIN,SUPERVISOR')->group(function () {
        Route::post('/target', [TargetController::class, 'store'])->name('target.store');
        Route::delete('/target/{target}', [TargetController::class, 'destroy'])->name('target.destroy');
    });

    Route::middleware('role:ADMIN,SUPERVISOR,MANAGER')->group(function () {
        Route::get('/laporan', [LaporanController::class, 'index'])->name('laporan.index');
        Route::get('/laporan/unduh', [LaporanController::class, 'export'])->name('laporan.export');
    });

    Route::middleware('role:ADMIN,SUPERVISOR')->group(function () {
        Route::get('/master', [MasterDataController::class, 'index'])->name('master.index');
        Route::put('/master/mesin/{mesin}', [MasterDataController::class, 'updateMesin'])->name('master.mesin.update');
        Route::get('/aktivitas', AktivitasController::class)->name('aktivitas.index');
    });

    Route::middleware('role:ADMIN')->prefix('master')->name('master.')->group(function () {
        Route::post('/mesin', [MasterDataController::class, 'storeMesin'])->name('mesin.store');
        Route::delete('/mesin/{mesin}', [MasterDataController::class, 'destroyMesin'])->name('mesin.destroy');
        Route::post('/produk', [MasterDataController::class, 'storeProduct'])->name('produk.store');
        Route::post('/alasan-downtime', [MasterDataController::class, 'storeDowntimeReason'])->name('alasan.store');
        Route::post('/pengguna', [MasterDataController::class, 'storeUser'])->name('pengguna.store');
    });

    Route::post('/notifikasi/baca-semua', [NotifikasiController::class, 'readAll'])->name('notifikasi.read-all');
    Route::post('/notifikasi/tutup', [NotifikasiController::class, 'dismiss'])->name('notifikasi.dismiss');
    Route::post('/notifikasi/{notification}/baca', [NotifikasiController::class, 'read'])->name('notifikasi.read');
});
