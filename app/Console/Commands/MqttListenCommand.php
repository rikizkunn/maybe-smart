<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Events\DeviceStatusChanged;
use App\Events\GateStatusChanged;
use App\Events\LampStatusChanged;
use App\Events\MotionDetected as MotionDetectedEvent;
use App\Events\TemperatureUpdated;
use App\Jobs\MotionDetectedJob;
use App\Models\Deteksi;
use App\Models\Kamera;
use App\Models\Konfigurasi;
use App\Models\LogAktivitas;
use App\Models\Perangkat;
use App\Services\MqttService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

/**
 * MQTT listener daemon command.
 * Subscribes to all smart home topics and dispatches events/jobs.
 */
class MqttListenCommand extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'mqtt:listen';

    /**
     * The console command description.
     */
    protected $description = 'Start the MQTT listener daemon for smart home sensor data';

    private MqttService $mqttService;
    private bool $running = true;

    public function __construct(MqttService $mqttService)
    {
        parent::__construct();
        $this->mqttService = $mqttService;
    }

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->info('Starting MQTT listener daemon...');

        // Register signal handlers for graceful shutdown
        if (function_exists('pcntl_signal')) {
            pcntl_signal(SIGTERM, fn () => $this->shutdown());
            pcntl_signal(SIGINT, fn () => $this->shutdown());
        }

        $reconnectDelay = (int) config('mqtt.reconnect_delay', 5);
        $maxReconnect = (int) config('mqtt.max_reconnect_attempts', 10);
        $reconnectCount = 0;

        while ($this->running) {
            try {
                $this->mqttService->connect();
                $this->subscribeAll();
                $reconnectCount = 0;

                $this->info('MQTT connected and subscribed to all topics');

                // Main loop
                while ($this->running && $this->mqttService->isConnected()) {
                    $this->mqttService->loop();

                    if (function_exists('pcntl_signal_dispatch')) {
                        pcntl_signal_dispatch();
                    }
                }
            } catch (\Throwable $e) {
                $reconnectCount++;
                Log::error('MQTT listener error', [
                    'error' => $e->getMessage(),
                    'attempt' => $reconnectCount,
                ]);

                $this->error("MQTT error (attempt {$reconnectCount}/{$maxReconnect}): {$e->getMessage()}");

                if ($reconnectCount >= $maxReconnect) {
                    $this->error('Max reconnect attempts reached. Exiting.');
                    return Command::FAILURE;
                }

                $this->mqttService->disconnect();
                $this->info("Reconnecting in {$reconnectDelay} seconds...");
                sleep($reconnectDelay);
            }
        }

        $this->mqttService->disconnect();
        $this->info('MQTT listener stopped gracefully');

        return Command::SUCCESS;
    }

    /**
     * Subscribe to all smart home MQTT topics.
     */
    private function subscribeAll(): void
    {
        // PIR motion sensor
        $this->mqttService->subscribe(config('mqtt.topics.pir', 'home/pir'), function (string $topic, string $message) {
            $this->handlePir($this->decodePayload($message));
        });

        // Temperature/humidity sensor
        $this->mqttService->subscribe(config('mqtt.topics.temp', 'home/temp'), function (string $topic, string $message) {
            $this->handleTemp($this->decodePayload($message));
        });

        // RFID gate scanner
        $this->mqttService->subscribe(config('mqtt.topics.gate_rfid', 'home/gate/rfid'), function (string $topic, string $message) {
            $this->handleRfid($this->decodePayload($message));
        });

        // Gate status updates
        $this->mqttService->subscribe(config('mqtt.topics.gate_status', 'home/gate/status'), function (string $topic, string $message) {
            $this->handleGateStatus($this->decodePayload($message));
        });

        // Lamp status updates (wildcard)
        $this->mqttService->subscribe(config('mqtt.topics.lamp_status', 'home/lamp/+/status'), function (string $topic, string $message) {
            $this->handleLampStatus($topic, $this->decodePayload($message));
        });

        // Device heartbeat (wildcard)
        $this->mqttService->subscribe(config('mqtt.topics.device_heartbeat', 'home/device/+/heartbeat'), function (string $topic, string $message) {
            $this->handleHeartbeat($topic, $this->decodePayload($message));
        });
    }

    /**
     * Handle PIR sensor motion detection.
     *
     * @param array<string, mixed> $payload Expected: {kamera_id?: int, lokasi?: string}
     */
    private function handlePir(array $payload): void
    {
        Log::info('PIR motion detected', $payload);

        $kameraId = $payload['kamera_id'] ?? null;

        if ($kameraId === null) {
            // Find first active camera as fallback
            $kamera = Kamera::aktif()->first();
            $kameraId = $kamera?->id;
        }

        if ($kameraId === null) {
            Log::warning('No camera available for motion detection');
            return;
        }

        $deteksi = Deteksi::create([
            'kamera_id' => $kameraId,
            'waktu_deteksi' => now(),
            'jenis_deteksi' => 'gerakan',
            'gambar' => null,
        ]);

        LogAktivitas::log('motion', 'Motion detected by PIR sensor', $payload);

        // Dispatch job for camera capture and notification
        MotionDetectedJob::dispatch($deteksi);

        // Broadcast event
        broadcast(new MotionDetectedEvent($deteksi));
    }

    /**
     * Handle temperature/humidity sensor data.
     *
     * @param array<string, mixed> $payload Expected: {temp: float, humidity: float}
     */
    private function handleTemp(array $payload): void
    {
        Log::debug('Temperature data received', $payload);

        $temp = (float) ($payload['temp'] ?? $payload['temperature'] ?? 0);
        $humidity = (float) ($payload['humidity'] ?? 0);

        Konfigurasi::setValue('current_temperature', (string) $temp);
        Konfigurasi::setValue('current_humidity', (string) $humidity);

        broadcast(new TemperatureUpdated($temp, $humidity, now()->toISOString()));
    }

    /**
     * Handle RFID card scan at gate.
     *
     * @param array<string, mixed> $payload Expected: {card_id: string, name?: string}
     */
    private function handleRfid(array $payload): void
    {
        Log::info('RFID scan detected', $payload);

        $cardId = $payload['card_id'] ?? 'unknown';

        LogAktivitas::log('rfid_scan', "RFID card scanned: {$cardId}", [
            'card_id' => $cardId,
            'name' => $payload['name'] ?? null,
        ]);

        // Update RFID device last_seen
        $device = Perangkat::where('tipe', 'rfid')->first();
        $device?->markOnline();

        if ($device) {
            broadcast(new DeviceStatusChanged(
                $device->id,
                $device->nama,
                'online',
                now()->toISOString()
            ));
        }

        broadcast(new GateStatusChanged('open'));
    }

    /**
     * Handle gate status update from NodeMCU.
     *
     * @param array<string, mixed> $payload Expected: {status: 'open'|'closed'}
     */
    private function handleGateStatus(array $payload): void
    {
        $status = $payload['status'] ?? 'closed';
        Log::info('Gate status updated', ['status' => $status]);

        Konfigurasi::setValue('gate_status', $status);

        $jenis = $status === 'open' ? 'gate_open' : 'gate_close';
        LogAktivitas::log($jenis, "Gate {$status} (sensor)", $payload);

        broadcast(new GateStatusChanged($status));
    }

    /**
     * Handle lamp status update from NodeMCU.
     *
     * @param string $topic MQTT topic (e.g., home/lamp/living_room/status)
     * @param array<string, mixed> $payload Expected: {state: 'on'|'off'}
     */
    private function handleLampStatus(string $topic, array $payload): void
    {
        // Parse room from topic: home/lamp/{room}/status
        $parts = explode('/', $topic);
        $room = $parts[2] ?? 'unknown';
        $state = $payload['state'] ?? $payload['status'] ?? 'off';

        Log::info('Lamp status updated', ['room' => $room, 'state' => $state]);

        Konfigurasi::setValue("lamp_{$room}_status", $state);

        $jenis = $state === 'on' ? 'lamp_on' : 'lamp_off';
        LogAktivitas::log($jenis, "Lamp {$room} turned {$state}", [
            'room' => $room,
            'state' => $state,
        ]);

        broadcast(new LampStatusChanged($room, $state));
    }

    /**
     * Handle device heartbeat for online status tracking.
     *
     * @param string $topic MQTT topic (e.g., home/device/nodemcu_1/heartbeat)
     * @param array<string, mixed> $payload Expected: {device_id?: int, nama?: string}
     */
    private function handleHeartbeat(string $topic, array $payload): void
    {
        $parts = explode('/', $topic);
        $deviceName = $parts[2] ?? 'unknown';

        Log::debug('Device heartbeat', ['device' => $deviceName, 'payload' => $payload]);

        $device = null;

        if (isset($payload['device_id'])) {
            $device = Perangkat::find($payload['device_id']);
        }

        if ($device === null) {
            $device = Perangkat::where('nama', $deviceName)->first();
        }

        if ($device !== null) {
            $device->markOnline();

            broadcast(new DeviceStatusChanged(
                $device->id,
                $device->nama,
                'online',
                now()->toISOString()
            ));
        }
    }

    /**
     * Decode JSON payload from MQTT message.
     *
     * @param string $message Raw MQTT message
     * @return array<string, mixed>
     */
    private function decodePayload(string $message): array
    {
        $data = json_decode($message, true);

        if (!is_array($data)) {
            Log::warning('Invalid MQTT payload (not JSON)', ['raw' => $message]);
            return ['raw' => $message];
        }

        return $data;
    }

    /**
     * Graceful shutdown handler.
     */
    private function shutdown(): void
    {
        $this->info('Shutdown signal received...');
        $this->running = false;
    }
}
