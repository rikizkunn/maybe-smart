<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\DashboardStatsResource;
use App\Http\Resources\KameraResource;
use App\Http\Resources\LogAktivitasResource;
use App\Models\Deteksi;
use App\Models\Kamera;
use App\Models\Konfigurasi;
use App\Models\LogAktivitas;
use App\Models\Perangkat;
use App\Traits\ApiResponseTrait;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/**
 * Dashboard controller providing aggregated smart home statistics.
 */
class DashboardController extends Controller
{
    use ApiResponseTrait;

    /**
     * Get dashboard statistics including sensor data, device status, and recent events.
     */
    public function index(Request $request): JsonResponse
    {
        $today = Carbon::today();

        // Get lamp statuses from konfigurasi
        $lampKeys = Konfigurasi::where('key', 'like', 'lamp_%_status')->get();
        $lamps = [];
        foreach ($lampKeys as $config) {
            $room = str_replace(['lamp_', '_status'], '', $config->key);
            $lamps[$room] = $config->value === 'on';
        }

        $stats = [
            'temperature' => Konfigurasi::getValue('current_temperature'),
            'humidity' => Konfigurasi::getValue('current_humidity'),
            'gate_status' => Konfigurasi::getValue('gate_status', 'closed'),
            'lamps' => $lamps,
            'motion_today' => Deteksi::whereDate('waktu_deteksi', $today)->count(),
            'events_today' => LogAktivitas::whereDate('created_at', $today)->count(),
            'devices_online' => Perangkat::online()->count(),
            'recent_logs' => LogAktivitas::with('user')
                ->latest()
                ->limit(10)
                ->get(),
            'cameras' => Kamera::aktif()->get(),
        ];

        return $this->success(
            new DashboardStatsResource($stats),
            'Dashboard data retrieved'
        );
    }
}
