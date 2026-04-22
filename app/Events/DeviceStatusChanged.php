<?php

declare(strict_types=1);

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Broadcast event when a device status changes (online/offline/error).
 */
class DeviceStatusChanged implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    /**
     * Create a new event instance.
     *
     * @param int $deviceId Perangkat ID
     * @param string $nama Device name
     * @param string $status Device status: 'online', 'offline', or 'error'
     * @param string|null $lastSeen Last seen ISO timestamp
     */
    public function __construct(
        public readonly int $deviceId,
        public readonly string $nama,
        public readonly string $status,
        public readonly ?string $lastSeen,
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
        return 'device.status';
    }

    /**
     * Get the data to broadcast.
     *
     * @return array<string, mixed>
     */
    public function broadcastWith(): array
    {
        return [
            'device_id' => $this->deviceId,
            'nama' => $this->nama,
            'status' => $this->status,
            'last_seen' => $this->lastSeen,
        ];
    }
}
