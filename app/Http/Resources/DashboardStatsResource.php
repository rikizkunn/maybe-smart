<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * API Resource for dashboard statistics.
 */
class DashboardStatsResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'temperature' => $this->resource['temperature'] ?? null,
            'humidity' => $this->resource['humidity'] ?? null,
            'gate_status' => $this->resource['gate_status'] ?? 'closed',
            'lamps' => $this->resource['lamps'] ?? [],
            'motion_today' => $this->resource['motion_today'] ?? 0,
            'events_today' => $this->resource['events_today'] ?? 0,
            'devices_online' => $this->resource['devices_online'] ?? 0,
            'recent_logs' => LogAktivitasResource::collection($this->resource['recent_logs'] ?? collect()),
            'cameras' => KameraResource::collection($this->resource['cameras'] ?? collect()),
        ];
    }
}
