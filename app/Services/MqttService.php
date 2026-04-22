<?php

declare(strict_types=1);

namespace App\Services;

use App\Exceptions\MqttConnectionException;
use Illuminate\Support\Facades\Log;
use PhpMqtt\Client\MqttClient;
use PhpMqtt\Client\ConnectionSettings;

/**
 * Service for MQTT broker communication with NodeMCU devices.
 */
class MqttService
{
    private ?MqttClient $client = null;

    private string $host;
    private int $port;
    private string $username;
    private string $password;
    private string $clientId;
    private int $keepAlive;
    private bool $cleanSession;

    public function __construct()
    {
        $this->host = (string) config('mqtt.host', '127.0.0.1');
        $this->port = (int) config('mqtt.port', 1883);
        $this->username = (string) config('mqtt.username', '');
        $this->password = (string) config('mqtt.password', '');
        $this->clientId = (string) config('mqtt.client_id', 'laravel-smarthome');
        $this->keepAlive = (int) config('mqtt.keep_alive', 60);
        $this->cleanSession = (bool) config('mqtt.clean_session', true);
    }

    /**
     * Establish connection to the MQTT broker with reconnect logic.
     *
     * @throws MqttConnectionException
     */
    public function connect(): void
    {
        if ($this->client !== null && $this->client->isConnected()) {
            return;
        }

        try {
            $this->client = new MqttClient($this->host, $this->port, $this->clientId);

            $connectionSettings = (new ConnectionSettings())
                ->setKeepAliveInterval($this->keepAlive)
                ->setConnectTimeout(10)
                ->setSocketTimeout(5);

            if (!empty($this->username)) {
                $connectionSettings->setUsername($this->username)
                    ->setPassword($this->password);
            }

            $this->client->connect($connectionSettings, $this->cleanSession);

            Log::info('MQTT connected successfully', [
                'host' => $this->host,
                'port' => $this->port,
                'client_id' => $this->clientId,
            ]);
        } catch (\Throwable $e) {
            Log::error('MQTT connection failed', [
                'error' => $e->getMessage(),
                'host' => $this->host,
                'port' => $this->port,
            ]);
            throw new MqttConnectionException(
                "Failed to connect to MQTT broker: {$e->getMessage()}",
                (int) $e->getCode(),
                $e
            );
        }
    }

    /**
     * Disconnect from the MQTT broker.
     */
    public function disconnect(): void
    {
        if ($this->client !== null && $this->client->isConnected()) {
            try {
                $this->client->disconnect();
                Log::info('MQTT disconnected');
            } catch (\Throwable $e) {
                Log::warning('MQTT disconnect error', ['error' => $e->getMessage()]);
            }
        }

        $this->client = null;
    }

    /**
     * Publish a message to an MQTT topic.
     *
     * @param string $topic The MQTT topic to publish to
     * @param string $payload The message payload (JSON string)
     * @param int $qos Quality of Service level (0, 1, or 2)
     * @return bool Whether the publish was successful
     * @throws MqttConnectionException
     */
    public function publish(string $topic, string $payload, int $qos = 0): bool
    {
        try {
            $this->connect();
            $this->client->publish($topic, $payload, $qos);

            Log::debug('MQTT published', [
                'topic' => $topic,
                'payload' => $payload,
                'qos' => $qos,
            ]);

            return true;
        } catch (\Throwable $e) {
            Log::error('MQTT publish failed', [
                'topic' => $topic,
                'error' => $e->getMessage(),
            ]);

            if (!$e instanceof MqttConnectionException) {
                throw new MqttConnectionException(
                    "Failed to publish to {$topic}: {$e->getMessage()}",
                    (int) $e->getCode(),
                    $e
                );
            }

            throw $e;
        }
    }

    /**
     * Subscribe to an MQTT topic with a callback handler.
     *
     * @param string $topic The MQTT topic to subscribe to
     * @param callable $callback Callback receiving (string $topic, string $message)
     * @throws MqttConnectionException
     */
    public function subscribe(string $topic, callable $callback): void
    {
        try {
            $this->connect();
            $this->client->subscribe($topic, $callback, 0);

            Log::info('MQTT subscribed', ['topic' => $topic]);
        } catch (\Throwable $e) {
            Log::error('MQTT subscribe failed', [
                'topic' => $topic,
                'error' => $e->getMessage(),
            ]);

            if (!$e instanceof MqttConnectionException) {
                throw new MqttConnectionException(
                    "Failed to subscribe to {$topic}: {$e->getMessage()}",
                    (int) $e->getCode(),
                    $e
                );
            }

            throw $e;
        }
    }

    /**
     * Start the MQTT client loop (blocking).
     *
     * @param bool $allowSleep Whether to allow the loop to sleep between iterations
     * @throws MqttConnectionException
     */
    public function loop(bool $allowSleep = true): void
    {
        try {
            $this->connect();
            $this->client->loop($allowSleep);
        } catch (\Throwable $e) {
            throw new MqttConnectionException(
                "MQTT loop error: {$e->getMessage()}",
                (int) $e->getCode(),
                $e
            );
        }
    }

    /**
     * Publish gate open/close command to home/gate/set.
     *
     * @param bool $open True to open, false to close
     */
    public function publishGateCommand(bool $open): void
    {
        $payload = json_encode([
            'action' => $open ? 'open' : 'close',
            'timestamp' => now()->toISOString(),
        ]);

        $this->publish(config('mqtt.topics.gate_set', 'home/gate/set'), $payload);
    }

    /**
     * Publish lamp on/off command to home/lamp/{room}/set.
     *
     * @param string $room Room identifier (e.g., 'living_room', 'bedroom')
     * @param bool $on True to turn on, false to turn off
     */
    public function publishLampCommand(string $room, bool $on): void
    {
        $topic = str_replace('{room}', $room, config('mqtt.topics.lamp_set', "home/lamp/{$room}/set"));
        $payload = json_encode([
            'state' => $on ? 'on' : 'off',
            'room' => $room,
            'timestamp' => now()->toISOString(),
        ]);

        $this->publish($topic, $payload);
    }

    /**
     * Get the underlying MQTT client instance.
     */
    public function getClient(): ?MqttClient
    {
        return $this->client;
    }

    /**
     * Check if currently connected to broker.
     */
    public function isConnected(): bool
    {
        return $this->client !== null && $this->client->isConnected();
    }
}
