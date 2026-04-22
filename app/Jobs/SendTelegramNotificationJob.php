<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Models\Deteksi;
use App\Models\Notifikasi;
use App\Services\TelegramService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

/**
 * Job for sending Telegram notifications asynchronously.
 * Retries 3 times with 30s backoff on failure.
 */
class SendTelegramNotificationJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * The queue this job runs on.
     */
    public string $queue = 'notifications';

    /**
     * The number of times the job may be attempted.
     */
    public int $tries = 3;

    /**
     * The number of seconds to wait before retrying.
     *
     * @var array<int, int>
     */
    public array $backoff = [30, 60, 120];

    /**
     * Create a new job instance.
     *
     * @param int $notifikasiId The notification record ID
     */
    public function __construct(
        public readonly int $notifikasiId,
    ) {}

    /**
     * Execute the job.
     */
    public function handle(TelegramService $telegramService): void
    {
        $notifikasi = Notifikasi::with(['user', 'deteksi.kamera'])->find($this->notifikasiId);

        if ($notifikasi === null) {
            Log::warning('Notification not found', ['id' => $this->notifikasiId]);
            return;
        }

        if ($notifikasi->user === null || !$notifikasi->user->hasTelegram()) {
            Log::warning('User has no Telegram configured', [
                'notifikasi_id' => $this->notifikasiId,
                'user_id' => $notifikasi->user_id,
            ]);
            $notifikasi->markAsFailed();
            return;
        }

        $success = false;

        if ($notifikasi->deteksi !== null && $notifikasi->deteksi->kamera !== null) {
            // Send motion alert with image
            $success = $telegramService->sendMotionAlert(
                $notifikasi->user,
                $notifikasi->deteksi,
                $notifikasi->deteksi->kamera
            );
        } else {
            // Send text-only message
            $success = $telegramService->sendMessage(
                $notifikasi->user->telegram_chat_id,
                $notifikasi->pesan
            );
        }

        if ($success) {
            $notifikasi->markAsSent();
            Log::info('Telegram notification sent', [
                'notifikasi_id' => $this->notifikasiId,
            ]);
        } else {
            // Will retry if attempts remain
            throw new \RuntimeException("Failed to send Telegram notification #{$this->notifikasiId}");
        }
    }

    /**
     * Handle a job failure after all retries are exhausted.
     */
    public function failed(\Throwable $exception): void
    {
        Log::error('SendTelegramNotificationJob permanently failed', [
            'notifikasi_id' => $this->notifikasiId,
            'error' => $exception->getMessage(),
        ]);

        $notifikasi = Notifikasi::find($this->notifikasiId);
        $notifikasi?->markAsFailed();
    }
}
