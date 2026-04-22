<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Kamera model representing IP cameras in the smart home system.
 *
 * @property int $id
 * @property string $nama_kamera
 * @property string $lokasi
 * @property string $ip_address
 * @property string|null $stream_url
 * @property string $status
 * @property int $user_id
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 */
class Kamera extends Model
{
    use HasFactory;

    /**
     * The table associated with the model.
     */
    protected $table = 'kamera';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'nama_kamera',
        'lokasi',
        'ip_address',
        'stream_url',
        'status',
        'user_id',
    ];

    /**
     * Get the user that owns the camera.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the recordings for the camera.
     */
    public function rekaman(): HasMany
    {
        return $this->hasMany(Rekaman::class, 'kamera_id');
    }

    /**
     * Get the detections for the camera.
     */
    public function deteksi(): HasMany
    {
        return $this->hasMany(Deteksi::class, 'kamera_id');
    }

    /**
     * Scope a query to only include active cameras.
     */
    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('status', 'aktif');
    }

    /**
     * Scope a query to only include cameras with errors.
     */
    public function scopeError(Builder $query): Builder
    {
        return $query->where('status', 'error');
    }

    /**
     * Check if the camera is currently active.
     */
    public function isAktif(): bool
    {
        return $this->status === 'aktif';
    }

    /**
     * Get the snapshot URL for this camera.
     */
    public function getSnapshotUrlAttribute(): string
    {
        return "http://{$this->ip_address}/snapshot";
    }
}
