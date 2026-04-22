<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * API Resource for Deteksi model.
 */
class DeteksiResource extends JsonResource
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
            'kamera_id' => $this->kamera_id,
            'kamera' => new KameraResource($this->whenLoaded('kamera')),
            'waktu_deteksi' => $this->waktu_deteksi?->toISOString(),
            'jenis_deteksi' => $this->jenis_deteksi,
            'gambar' => $this->gambar,
            'gambar_url' => $this->gambar_url,
            'konfiden' => $this->konfiden,
            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}
