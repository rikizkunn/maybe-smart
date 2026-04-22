<?php

declare(strict_types=1);

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\DashboardController;
use App\Http\Controllers\Api\V1\DeteksiController;
use App\Http\Controllers\Api\V1\GateController;
use App\Http\Controllers\Api\V1\KameraController;
use App\Http\Controllers\Api\V1\KonfigurasiController;
use App\Http\Controllers\Api\V1\LampController;
use App\Http\Controllers\Api\V1\LogAktivitasController;
use App\Http\Controllers\Api\V1\NotifikasiController;
use App\Http\Controllers\Api\V1\TelegramController;
use App\Http\Controllers\Api\V1\WeatherController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Smart Home IoT API v1 routes.
| All routes are prefixed with /api/v1/
|
*/

// Public routes
Route::prefix('v1')->group(function () {

    // Auth routes with rate limiting
    Route::middleware('throttle:10,1')->group(function () {
        Route::post('/auth/login', [AuthController::class, 'login'])->name('api.auth.login');
    });

    // Telegram webhook (public, verified by token)
    Route::post('/telegram/webhook', [TelegramController::class, 'webhook'])->name('api.telegram.webhook');

    // Protected routes
    Route::middleware('auth:sanctum')->group(function () {

        // Auth
        Route::post('/auth/logout', [AuthController::class, 'logout'])->name('api.auth.logout');
        Route::get('/auth/me', [AuthController::class, 'me'])->name('api.auth.me');

        // Dashboard
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('api.dashboard');

        // Cameras
        Route::apiResource('kamera', KameraController::class)->names([
            'index' => 'api.kamera.index',
            'store' => 'api.kamera.store',
            'show' => 'api.kamera.show',
            'update' => 'api.kamera.update',
            'destroy' => 'api.kamera.destroy',
        ]);
        Route::post('/kamera/{kamera}/toggle-status', [KameraController::class, 'toggleStatus'])
            ->name('api.kamera.toggle-status');
        Route::get('/kamera/{kamera}/stream', [KameraController::class, 'getStream'])
            ->name('api.kamera.stream');

        // Detections
        Route::get('/deteksi', [DeteksiController::class, 'index'])->name('api.deteksi.index');
        Route::get('/deteksi/{deteksi}', [DeteksiController::class, 'show'])->name('api.deteksi.show');
        Route::delete('/deteksi/{deteksi}', [DeteksiController::class, 'destroy'])->name('api.deteksi.destroy');

        // Activity Logs
        Route::get('/log-aktivitas', [LogAktivitasController::class, 'index'])->name('api.log-aktivitas.index');

        // Gate Control
        Route::get('/gate/status', [GateController::class, 'status'])->name('api.gate.status');
        Route::post('/gate/open', [GateController::class, 'open'])->name('api.gate.open');
        Route::post('/gate/close', [GateController::class, 'close'])->name('api.gate.close');

        // Lamp Control
        Route::get('/lamp', [LampController::class, 'index'])->name('api.lamp.index');
        Route::post('/lamp/toggle', [LampController::class, 'toggle'])->name('api.lamp.toggle');

        // Notifications
        Route::get('/notifikasi', [NotifikasiController::class, 'index'])->name('api.notifikasi.index');
        Route::post('/notifikasi/{notifikasi}/read', [NotifikasiController::class, 'markRead'])
            ->name('api.notifikasi.read');
        Route::delete('/notifikasi', [NotifikasiController::class, 'destroyAll'])
            ->name('api.notifikasi.destroy-all');

        // Configuration
        Route::get('/konfigurasi', [KonfigurasiController::class, 'index'])->name('api.konfigurasi.index');
        Route::put('/konfigurasi', [KonfigurasiController::class, 'bulkUpdate'])->name('api.konfigurasi.update');

        // Weather
        Route::get('/weather', [WeatherController::class, 'index'])->name('api.weather.index');

        // Telegram
        Route::post('/telegram/test', [TelegramController::class, 'test'])->name('api.telegram.test');
        Route::post('/telegram/set-webhook', [TelegramController::class, 'setWebhook'])
            ->name('api.telegram.set-webhook');
    });
});
