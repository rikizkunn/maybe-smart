<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * API Resource for Rekaman model.
 */
class RekamanResource extends JsonResource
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
            'waktu_mulai' => $this->waktu_mulai?->toISOString(),
            'waktu_selesai' => $this->waktu_selesai?->toISOString(),
            'file_path' => $this->file_path,
            'ukuran_file' => $this->ukuran_file,
            'formatted_size' => $this->formatted_size,
            'duration' => $this->duration,
            'is_recording' => $this->isRecording(),
            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}
