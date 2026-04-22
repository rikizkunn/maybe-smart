<?php

declare(strict_types=1);

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Broadcast event when temperature/humidity sensor data is received.
 */
class TemperatureUpdated implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    /**
     * Create a new event instance.
     *
     * @param float $temp Temperature in Celsius
     * @param float $humidity Humidity percentage
     * @param string $timestamp ISO 8601 timestamp
     */
    public function __construct(
        public readonly float $temp,
        public readonly float $humidity,
        public readonly string $timestamp,
    ) {}

    /**
     * Get the channels the event should broadcast on.
     *
     * @return array<int, Channel>
     */
    public function broadcastOn(): array
    {
        return [new Channel('smarthome')];
    }

    /**
     * The event's broadcast name.
     */
    public function broadcastAs(): string
    {
        return 'temperature.updated';
    }

    /**
     * Get the data to broadcast.
     *
     * @return array<string, mixed>
     */
    public function broadcastWith(): array
    {
        return [
            'temp' => $this->temp,
            'humidity' => $this->humidity,
            'timestamp' => $this->timestamp,
        ];
    }
}
