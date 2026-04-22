<?php

declare(strict_types=1);

namespace App\Events;

use App\Http\Resources\DeteksiResource;
use App\Models\Deteksi;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Broadcast event when motion is detected by PIR sensor.
 */
class MotionDetected implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    /**
     * Create a new event instance.
     *
     * @param Deteksi $deteksi The detection record
     */
    public function __construct(
        public readonly Deteksi $deteksi,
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
        return 'motion.detected';
    }

    /**
     * Get the data to broadcast.
     *
     * @return array<string, mixed>
     */
    public function broadcastWith(): array
    {
        $this->deteksi->load('kamera');

        return (new DeteksiResource($this->deteksi))->resolve();
    }
}
