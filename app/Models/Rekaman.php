<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Rekaman model representing camera recordings.
 *
 * @property int $id
 * @property int $kamera_id
 * @property \Illuminate\Support\Carbon $waktu_mulai
 * @property \Illuminate\Support\Carbon|null $waktu_selesai
 * @property string $file_path
 * @property int|null $ukuran_file
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 */
class Rekaman extends Model
{
    use HasFactory;

    /**
     * The table associated with the model.
     */
    protected $table = 'rekaman';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'kamera_id',
        'waktu_mulai',
        'waktu_selesai',
        'file_path',
        'ukuran_file',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'waktu_mulai' => 'datetime',
            'waktu_selesai' => 'datetime',
            'ukuran_file' => 'integer',
        ];
    }

    /**
     * Get the camera that owns the recording.
     */
    public function kamera(): BelongsTo
    {
        return $this->belongsTo(Kamera::class, 'kamera_id');
    }

    /**
     * Get the duration of the recording in seconds.
     */
    public function getDurationAttribute(): ?int
    {
        if ($this->waktu_selesai === null) {
            return null;
        }

        return (int) $this->waktu_mulai->diffInSeconds($this->waktu_selesai);
    }

    /**
     * Check if the recording is still in progress.
     */
    public function isRecording(): bool
    {
        return $this->waktu_selesai === null;
    }

    /**
     * Get human-readable file size.
     */
    public function getFormattedSizeAttribute(): ?string
    {
        if ($this->ukuran_file === null) {
            return null;
        }

        $units = ['B', 'KB', 'MB', 'GB'];
        $size = (float) $this->ukuran_file;
        $unitIndex = 0;

        while ($size >= 1024 && $unitIndex < count($units) - 1) {
            $size /= 1024;
            $unitIndex++;
        }

        return round($size, 2) . ' ' . $units[$unitIndex];
    }
}
