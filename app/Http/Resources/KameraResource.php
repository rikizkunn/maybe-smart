<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * API Resource for Kamera model.
 */
class KameraResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nama_kamera' => $this->nama_kamera,
            'lokasi' => $this->lokasi,
            'ip_address' => $this->ip_address,
            'stream_url' => $this->stream_url,
            'snapshot_url' => $this->snapshot_url,
            'status' => $this->status,
            'user_id' => $this->user_id,
            'user' => new UserResource($this->whenLoaded('user')),
            'rekaman_count' => $this->whenCounted('rekaman'),
            'deteksi_count' => $this->whenCounted('deteksi'),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
