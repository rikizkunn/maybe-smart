<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * API Resource for Notifikasi model.
 */
class NotifikasiResource extends JsonResource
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
            'user_id' => $this->user_id,
            'deteksi_id' => $this->deteksi_id,
            'deteksi' => new DeteksiResource($this->whenLoaded('deteksi')),
            'waktu_kirim' => $this->waktu_kirim?->toISOString(),
            'status' => $this->status,
            'channel' => $this->channel,
            'pesan' => $this->pesan,
            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}
