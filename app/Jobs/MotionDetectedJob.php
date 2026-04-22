<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Events\MotionDetected as MotionDetectedEvent;
use App\Models\Deteksi;
use App\Models\Kamera;
use App\Models\Notifikasi;
use App\Models\User;
use App\Services\CameraService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

/**
 * Job triggered by PIR sensor MQTT message.
 * Captures camera snapshot, creates notification, dispatches Telegram job.
 */
class MotionDetectedJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * The queue this job runs on.
     */
    public string $queue = 'detections';

    /**
     * The number of times the job may be attempted.
     */
    public int $tries = 3;

    /**
     * Create a new job instance.
     *
     * @param Deteksi $deteksi The detection record
     */
    public function __construct(
        public readonly Deteksi $deteksi,
    ) {}

    /**
     * Execute the job.
     */
    public function handle(CameraService $cameraService): void
    {
        Log::info('MotionDetectedJob started', [
            'deteksi_id' => $this->deteksi->id,
            'kamera_id' => $this->deteksi->kamera_id,
        ]);

        $kamera = Kamera::find($this->deteksi->kamera_id);

        if ($kamera === null) {
            Log::error('Camera not found for detection', [
                'deteksi_id' => $this->deteksi->id,
                'kamera_id' => $this->deteksi->kamera_id,
            ]);
            return;
        }

        // Trigger camera capture
        $imagePath = $cameraService->triggerCapture($kamera);

        if ($imagePath !== null) {
            $this->deteksi->update(['gambar' => $imagePath]);
            Log::info('Snapshot captured for detection', [
                'deteksi_id' => $this->deteksi->id,
                'image_path' => $imagePath,
            ]);
        }

        // Broadcast motion detected event
        broadcast(new MotionDetectedEvent($this->deteksi->fresh()));

        // Create notification for each user with Telegram configured
        $users = User::whereNotNull('telegram_chat_id')
            ->where('telegram_chat_id', '!=', '')
            ->get();

        foreach ($users as $user) {
            $notifikasi = Notifikasi::create([
                'user_id' => $user->id,
                'deteksi_id' => $this->deteksi->id,
                'waktu_kirim' => now(),
                'status' => 'pending',
                'channel' => 'telegram',
                'pesan' => sprintf(
                    "🚨 Motion detected at %s\nCamera: %s\nType: %s\nTime: %s",
                    $kamera->lokasi,
                    $kamera->nama_kamera,
                    $this->deteksi->jenis_deteksi,
                    $this->deteksi->waktu_deteksi->format('Y-m-d H:i:s')
                ),
            ]);

            // Dispatch Telegram notification job
            SendTelegramNotificationJob::dispatch($notifikasi->id);
        }

        Log::info('MotionDetectedJob completed', [
            'deteksi_id' => $this->deteksi->id,
            'notifications_created' => $users->count(),
        ]);
    }

    /**
     * Handle a job failure.
     */
    public function failed(\Throwable $exception): void
    {
        Log::error('MotionDetectedJob failed', [
            'deteksi_id' => $this->deteksi->id,
            'error' => $exception->getMessage(),
        ]);
    }
}
