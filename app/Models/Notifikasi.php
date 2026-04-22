<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Notifikasi model representing notification records.
 *
 * @property int $id
 * @property int $user_id
 * @property int|null $deteksi_id
 * @property \Illuminate\Support\Carbon $waktu_kirim
 * @property string $status
 * @property string $channel
 * @property string $pesan
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 */
class Notifikasi extends Model
{
    use HasFactory;

    /**
     * The table associated with the model.
     */
    protected $table = 'notifikasi';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'deteksi_id',
        'waktu_kirim',
        'status',
        'channel',
        'pesan',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'waktu_kirim' => 'datetime',
        ];
    }

    /**
     * Get the user that owns the notification.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the detection associated with this notification.
     */
    public function deteksi(): BelongsTo
    {
        return $this->belongsTo(Deteksi::class, 'deteksi_id');
    }

    /**
     * Scope a query to only include pending notifications.
     */
    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', 'pending');
    }

    /**
     * Scope a query to only include sent notifications.
     */
    public function scopeSent(Builder $query): Builder
    {
        return $query->where('status', 'sent');
    }

    /**
     * Scope a query to only include failed notifications.
     */
    public function scopeFailed(Builder $query): Builder
    {
        return $query->where('status', 'failed');
    }

    /**
     * Scope a query to only include telegram notifications.
     */
    public function scopeTelegram(Builder $query): Builder
    {
        return $query->where('channel', 'telegram');
    }

    /**
     * Mark the notification as sent.
     */
    public function markAsSent(): bool
    {
        return $this->update(['status' => 'sent']);
    }

    /**
     * Mark the notification as failed.
     */
    public function markAsFailed(): bool
    {
        return $this->update(['status' => 'failed']);
    }
}
