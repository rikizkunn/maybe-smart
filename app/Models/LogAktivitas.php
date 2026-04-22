<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * LogAktivitas model representing activity logs for IoT events.
 *
 * @property int $id
 * @property int|null $user_id
 * @property string $jenis
 * @property string $deskripsi
 * @property array|null $metadata
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 */
class LogAktivitas extends Model
{
    use HasFactory;

    /**
     * The table associated with the model.
     */
    protected $table = 'log_aktivitas';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'jenis',
        'deskripsi',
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
            'metadata' => 'array',
        ];
    }

    /**
     * Get the user associated with the log entry.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Scope a query to filter by activity type.
     */
    public function scopeByJenis(Builder $query, string $jenis): Builder
    {
        return $query->where('jenis', $jenis);
    }

    /**
     * Scope a query to filter by date range.
     */
    public function scopeDateRange(Builder $query, string $from, string $to): Builder
    {
        return $query->whereBetween('created_at', [$from, $to]);
    }

    /**
     * Scope a query for gate activities only.
     */
    public function scopeGateActivities(Builder $query): Builder
    {
        return $query->whereIn('jenis', ['gate_open', 'gate_close']);
    }

    /**
     * Scope a query for lamp activities only.
     */
    public function scopeLampActivities(Builder $query): Builder
    {
        return $query->whereIn('jenis', ['lamp_on', 'lamp_off']);
    }

    /**
     * Create a new activity log entry.
     *
     * @param string $jenis Activity type
     * @param string $deskripsi Description
     * @param array<string, mixed>|null $metadata Additional metadata
     * @param int|null $userId User ID
     */
    public static function log(string $jenis, string $deskripsi, ?array $metadata = null, ?int $userId = null): self
    {
        return self::create([
            'user_id' => $userId,
            'jenis' => $jenis,
            'deskripsi' => $deskripsi,
            'metadata' => $metadata,
        ]);
    }
}
