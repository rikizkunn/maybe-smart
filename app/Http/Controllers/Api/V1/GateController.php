<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\GateActionRequest;
use App\Events\GateStatusChanged;
use App\Models\Konfigurasi;
use App\Models\LogAktivitas;
use App\Services\MqttService;
use App\Traits\ApiResponseTrait;
use Illuminate\Http\JsonResponse;

/**
 * Gate control controller for opening/closing via MQTT.
 */
class GateController extends Controller
{
    use ApiResponseTrait;

    public function __construct(
        private readonly MqttService $mqttService,
    ) {}

    /**
     * Get current gate status.
     */
    public function status(): JsonResponse
    {
        $status = Konfigurasi::getValue('gate_status', 'closed');

        return $this->success([
            'status' => $status,
        ], 'Gate status retrieved');
    }

    /**
     * Open the gate via MQTT command.
     */
    public function open(GateActionRequest $request): JsonResponse
    {
        $this->mqttService->publishGateCommand(true);

        Konfigurasi::setValue('gate_status', 'open');

        LogAktivitas::log(
            'gate_open',
            'Gate opened via dashboard',
            ['triggered_by' => $request->user()->name],
            $request->user()->id
        );

        broadcast(new GateStatusChanged('open'))->toOthers();

        return $this->success(['status' => 'open'], 'Gate opened successfully');
    }

    /**
     * Close the gate via MQTT command.
     */
    public function close(GateActionRequest $request): JsonResponse
    {
        $this->mqttService->publishGateCommand(false);

        Konfigurasi::setValue('gate_status', 'closed');

        LogAktivitas::log(
            'gate_close',
            'Gate closed via dashboard',
            ['triggered_by' => $request->user()->name],
            $request->user()->id
        );

        broadcast(new GateStatusChanged('closed'))->toOthers();

        return $this->success(['status' => 'closed'], 'Gate closed successfully');
    }
}
