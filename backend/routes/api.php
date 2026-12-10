<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\KomponenController;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\Api\SensorController;
use App\Http\Controllers\Api\KategoriController;
use App\Http\Controllers\Api\MesinController;
use App\Http\Controllers\Api\AnomaliController;
use App\Http\Controllers\Api\RiwayatController;
use App\Http\Controllers\Api\JadwalPerawatanController;
use App\Http\Controllers\Api\NotifikasiController;
use App\Http\Controllers\Api\KonfigurasiController;
use App\Http\Controllers\Api\LaporanController;

Route::post('/login', [AuthController::class, 'login']);

// Endpoint khusus perangkat IoT (ESP32) & Live Polling Dashboard Web
Route::post('/sensor-data', [SensorController::class, 'store']);
Route::get('/sensor/terkini/{mesin}', [SensorController::class, 'terkini']);

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/user', fn (Request $request) => $request->user());
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/logout', [AuthController::class, 'logout']);

    // Akses baca umum (Owner & Teknisi)
    Route::get('/komponens', [KomponenController::class, 'index']);
    Route::get('/komponens/{komponen}', [KomponenController::class, 'show']);
    Route::get('/kategoris', [KategoriController::class, 'index']);
    Route::get('/kategoris/{kategori}', [KategoriController::class, 'show']);
    Route::get('/sensor-data', [SensorController::class, 'index']);
    Route::get('/mesins/{mesin}/sensor-terkini', [SensorController::class, 'terkini']);

    // Monitoring Mesin Bubut & Mesin Pendukung
    Route::get('/mesins', [MesinController::class, 'index']);
    Route::get('/mesins/{mesin}', [MesinController::class, 'show']);
    Route::get('/mesins/{mesin}/grafik-sensor', [SensorController::class, 'grafik']);
    Route::get('/mesins/{mesin}/anomalis', [AnomaliController::class, 'index']);

    // Maintenance, Jadwal & Riwayat (Owner & Teknisi)
    Route::middleware('role:owner,teknisi')->group(function () {
        Route::get('/maintenance/jadwal', [JadwalPerawatanController::class, 'index']);
        Route::post('/maintenance', [JadwalPerawatanController::class, 'store']);
        Route::get('/maintenance/riwayat', [RiwayatController::class, 'index']);

        Route::post('/riwayats', [RiwayatController::class, 'store']);
        Route::get('/riwayats', [RiwayatController::class, 'index']);

        Route::get('/tugas-perawatan', [JadwalPerawatanController::class, 'index']);
        Route::post('/tugas-perawatan/{jadwal}/selesai', [JadwalPerawatanController::class, 'catatPelaksanaan']);
    });

    // Notifikasi Peringatan Servis & Anomali
    Route::get('/notifikasis', [NotifikasiController::class, 'index']);
    Route::put('/notifikasis/{notifikasi}/baca', [NotifikasiController::class, 'tandaiDibaca']);

    // Fitur Khusus Owner
    Route::middleware('role:owner')->group(function () {
        Route::apiResource('komponens', KomponenController::class)->except(['index', 'show']);
        Route::apiResource('kategoris', KategoriController::class)->except(['index', 'show']);
        Route::apiResource('users', UserController::class)->except(['show']);

        Route::post('/mesins', [MesinController::class, 'store']);
        Route::put('/mesins/{mesin}', [MesinController::class, 'update']);
        Route::delete('/mesins/{mesin}', [MesinController::class, 'destroy']);
        Route::post('/mesins/{mesin}/regenerate-key', [MesinController::class, 'regenerateApiKey']);

        Route::get('/mesins/{mesin}/konfigurasi', [KonfigurasiController::class, 'show']);
        Route::put('/mesins/{mesin}/konfigurasi', [KonfigurasiController::class, 'update']);
        Route::post('/mesins/{mesin}/baseline/mulai', [KonfigurasiController::class, 'mulaiBaseline']);
        Route::post('/mesins/{mesin}/baseline/tutup', [KonfigurasiController::class, 'tutupBaseline']);

        Route::post('/jadwal-perawatan', [JadwalPerawatanController::class, 'store']);
        Route::put('/jadwal-perawatan/{jadwal}', [JadwalPerawatanController::class, 'update']);
        Route::patch('/jadwal-perawatan/{jadwal}/nonaktifkan', [JadwalPerawatanController::class, 'nonaktifkan']);

        Route::get('/laporan-ringkas', [LaporanController::class, 'index']);
    });
});