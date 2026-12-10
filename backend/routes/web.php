<?php

use App\Http\Controllers\Web\AuthWebController;
use App\Http\Controllers\Web\KategoriWebController;
use App\Http\Controllers\Web\KomponenWebController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\SensorController;
use App\Http\Controllers\Web\MaintenanceWebController;
use App\Http\Controllers\Web\DashboardController;
use App\Http\Controllers\Web\LaporanWebController;
use App\Http\Controllers\Web\MesinWebController;
use App\Http\Controllers\Web\AnalisisAiWebController;
use App\Http\Controllers\Web\PengaturanWebController;

Route::get('/', fn () => redirect('/dashboard'));

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthWebController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthWebController::class, 'login']);
    
});

Route::middleware(['auth', 'role:owner'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::post('/logout', [AuthWebController::class, 'logout'])->name('logout');

    Route::resource('kategori', KategoriWebController::class)
        ->except(['create', 'show', 'edit']);
    
    Route::resource('komponen', KomponenWebController::class)
    ->parameters(['komponen' => 'komponen'])
    ->except(['create', 'show', 'edit']);

    Route::get('/mesins/{mesin}/sensor-terkini', [SensorController::class, 'terkini'])->name('mesin.sensor.terkini');

    Route::get('/jadwal', [MaintenanceWebController::class, 'jadwal'])->name('jadwal');
    Route::get('/jadwal-maintenance', [MaintenanceWebController::class, 'jadwal'])->name('maintenance.jadwal');
    Route::post('/maintenance', [MaintenanceWebController::class, 'store'])->name('maintenance.store');
    Route::get('/riwayat', [MaintenanceWebController::class, 'riwayat'])->name('maintenance.riwayat');
    Route::get('/sensor', [MaintenanceWebController::class, 'dataSensor'])->name('data-sensor');
    Route::get('/laporan', [LaporanWebController::class, 'index'])->name('laporan.index');

    Route::get('/peralatan', [MesinWebController::class, 'index'])->name('mesins.index');
    Route::post('/peralatan', [MesinWebController::class, 'store'])->name('mesins.store');
    Route::put('/peralatan/{mesin}', [MesinWebController::class, 'update'])->name('mesins.update');
    Route::delete('/peralatan/{mesin}', [MesinWebController::class, 'destroy'])->name('mesins.destroy');

    Route::get('/analisis-ai', [AnalisisAiWebController::class, 'index'])->name('analisis-ai.index');

    Route::get('/pengaturan', [PengaturanWebController::class, 'index'])->name('pengaturan.index');
    Route::put('/pengaturan/bengkel', [PengaturanWebController::class, 'updateProfilBengkel'])->name('pengaturan.bengkel.update');
    Route::put('/pengaturan/akun', [PengaturanWebController::class, 'updateAkunSaya'])->name('pengaturan.akun.update');
    Route::post('/pengaturan/pengguna', [PengaturanWebController::class, 'simpanPengguna'])->name('pengaturan.pengguna.store');
    Route::patch('/pengaturan/pengguna/{pengguna}/role', [PengaturanWebController::class, 'updateRolePengguna'])->name('pengaturan.pengguna.role');
    Route::delete('/pengaturan/pengguna/{pengguna}', [PengaturanWebController::class, 'hapusPengguna'])->name('pengaturan.pengguna.destroy');
});