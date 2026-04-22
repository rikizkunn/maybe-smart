<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\LampToggleRequest;
use App\Events\LampStatusChanged;
use App\Models\Konfigurasi;
use App\Models\LogAktivitas;
use App\Services\MqttService;
use App\Traits\ApiResponseTrait;
use Illuminate\Http\JsonResponse;

/**
 * Lamp control controller for toggling room lights via MQTT.
 */
class LampController extends Controller
{
    use ApiResponseTrait;

    public function __construct(
        private readonly MqttService $mqttService,
    ) {}

    /**
     * Get all lamp statuses.
     */
    public function index(): JsonResponse
    {
        $lampKeys = Konfigurasi::where('key', 'like', 'lamp_%_status')->get();
        $lamps = [];

        foreach ($lampKeys as $config) {
            $room = str_replace(['lamp_', '_status'], '', $config->key);
            $lamps[$room] = [
                'room' => $room,
                'status' => $config->value === 'on',
            ];
        }

        return $this->success($lamps, 'Lamp statuses retrieved');
    }

    /**
     * Toggle a lamp in a specific room via MQTT command.
     */
    public function toggle(LampToggleRequest $request): JsonResponse
    {
        $room = $request->validated('room');
        $state = $request->validated('state');

        $this->mqttService->publishLampCommand($room, $state);

        $configKey = "lamp_{$room}_status";
        Konfigurasi::setValue($configKey, $state ? 'on' : 'off');

        $jenis = $state ? 'lamp_on' : 'lamp_off';
        LogAktivitas::log(
            $jenis,
            "Lamp {$room} turned " . ($state ? 'on' : 'off') . ' via dashboard',
            ['room' => $room, 'state' => $state, 'triggered_by' => $request->user()->name],
            $request->user()->id
        );

        broadcast(new LampStatusChanged($room, $state ? 'on' : 'off'))->toOthers();

        return $this->success([
            'room' => $room,
            'status' => $state,
        ], "Lamp {$room} toggled successfully");
    }
}
