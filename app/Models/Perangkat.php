<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Perangkat model representing IoT devices (NodeMCU, sensors, actuators).
 *
 * @property int $id
 * @property string $nama
 * @property string $tipe
 * @property string $lokasi
 * @property string $status
 * @property \Illuminate\Support\Carbon|null $last_seen
 * @property array|null $metadata
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 */
class Perangkat extends Model
{
    use HasFactory;

    /**
     * The table associated with the model.
     */
    protected $table = 'perangkat';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'nama',
        'tipe',
        'lokasi',
        'status',
        'last_seen',
        'metadata',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'last_seen' => 'datetime',
            'metadata' => 'array',
        ];
    }

    /**
     * Scope a query to only include online devices.
     */
    public function scopeOnline(Builder $query): Builder
    {
        return $query->where('status', 'online');
    }

    /**
     * Scope a query to only include offline devices.
     */
    public function scopeOffline(Builder $query): Builder
    {
        return $query->where('status', 'offline');
    }

    /**
     * Scope a query to filter by device type.
     */
    public function scopeByTipe(Builder $query, string $tipe): Builder
    {
        return $query->where('tipe', $tipe);
    }

    /**
     * Mark the device as online and update last_seen.
     */
    public function markOnline(): bool
    {
        return $this->update([
            'status' => 'online',
            'last_seen' => now(),
        ]);
    }

    /**
     * Mark the device as offline.
     */
    public function markOffline(): bool
    {
        return $this->update(['status' => 'offline']);
    }

    /**
     * Mark the device as having an error.
     */
    public function markError(): bool
    {
        return $this->update(['status' => 'error']);
    }

    /**
     * Check if the device is currently online.
     */
    public function isOnline(): bool
    {
        return $this->status === 'online';
    }
}
