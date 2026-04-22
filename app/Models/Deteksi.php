<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Deteksi model representing detection events from cameras.
 *
 * @property int $id
 * @property int $kamera_id
 * @property \Illuminate\Support\Carbon $waktu_deteksi
 * @property string $jenis_deteksi
 * @property string|null $gambar
 * @property float|null $konfiden
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 */
class Deteksi extends Model
{
    use HasFactory;

    /**
     * The table associated with the model.
     */
    protected $table = 'deteksi';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'kamera_id',
        'waktu_deteksi',
        'jenis_deteksi',
        'gambar',
        'konfiden',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'waktu_deteksi' => 'datetime',
            'konfiden' => 'decimal:2',
        ];
    }

    /**
     * Get the camera associated with this detection.
     */
    public function kamera(): BelongsTo
    {
        return $this->belongsTo(Kamera::class, 'kamera_id');
    }

    /**
     * Get the notifications for this detection.
     */
    public function notifikasi(): HasMany
    {
        return $this->hasMany(Notifikasi::class, 'deteksi_id');
    }

    /**
     * Scope a query to only include motion detections.
     */
    public function scopeGerakan(Builder $query): Builder
    {
        return $query->where('jenis_deteksi', 'gerakan');
    }

    /**
     * Scope a query to only include face detections.
     */
    public function scopeWajah(Builder $query): Builder
    {
        return $query->where('jenis_deteksi', 'wajah');
    }

    /**
     * Scope a query to filter by date range.
     */
    public function scopeDateRange(Builder $query, string $from, string $to): Builder
    {
        return $query->whereBetween('waktu_deteksi', [$from, $to]);
    }

    /**
     * Get the full URL for the detection image.
     */
    public function getGambarUrlAttribute(): ?string
    {
        if ($this->gambar === null) {
            return null;
        }

        return asset('storage/' . $this->gambar);
    }
}
