<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Kamera;
use App\Models\Rekaman;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Service for IP camera operations: snapshot capture, recording management.
 */
class CameraService
{
    /**
     * Trigger a snapshot capture from an IP camera.
     *
     * Supports:
     *   - IP Webcam (Android): http://{ip}:{port}/shot.jpg
     *   - Generic cameras:     http://{ip}/snapshot
     *
     * @param Kamera $kamera The camera to capture from
     * @return string|null The stored file path, or null on failure
     */
    public function triggerCapture(Kamera $kamera): ?string
    {
        try {
            // IP Webcam (Android) uses /shot.jpg, generic cameras use /snapshot
            $snapshotUrl = "http://{$kamera->ip_address}/shot.jpg";

            $response = Http::timeout(10)->get($snapshotUrl);

            // Fallback to /snapshot if /shot.jpg fails
            if (!$response->successful()) {
                $snapshotUrl = "http://{$kamera->ip_address}/snapshot";
                $response = Http::timeout(10)->get($snapshotUrl);
            }

            if (!$response->successful()) {
                Log::error('Camera snapshot HTTP error', [
                    'kamera_id' => $kamera->id,
                    'ip' => $kamera->ip_address,
                    'status' => $response->status(),
                ]);
                return null;
            }

            return $this->saveSnapshot($response->body(), $kamera->id);
        } catch (\Throwable $e) {
            Log::error('Camera capture failed', [
                'kamera_id' => $kamera->id,
                'error' => $e->getMessage(),
            ]);
            return null;
        }
    }

    /**
     * Save snapshot image data to storage.
     *
     * @param string $imageData Raw image binary data
     * @param int $kameraId Camera ID for folder organization
     * @return string The relative storage path of the saved image
     */
    public function saveSnapshot(string $imageData, int $kameraId): string
    {
        $filename = sprintf(
            'snapshots/%d/%s_%s.jpg',
            $kameraId,
            now()->format('Y-m-d_H-i-s'),
            Str::random(8)
        );

        Storage::disk('public')->put($filename, $imageData);

        Log::info('Snapshot saved', [
            'kamera_id' => $kameraId,
            'path' => $filename,
            'size' => strlen($imageData),
        ]);

        return $filename;
    }

    /**
     * Start a recording session for a camera.
     *
     * @param Kamera $kamera The camera to start recording
     * @return Rekaman|null The created recording model, or null on failure
     */
    public function startRecording(Kamera $kamera): ?Rekaman
    {
        try {
            // Send start recording command to camera
            $response = Http::timeout(10)->post("http://{$kamera->ip_address}/recording/start");

            if (!$response->successful()) {
                Log::error('Start recording failed', [
                    'kamera_id' => $kamera->id,
                    'status' => $response->status(),
                ]);
                return null;
            }

            $filePath = sprintf(
                'recordings/%d/%s_%s.mp4',
                $kamera->id,
                now()->format('Y-m-d_H-i-s'),
                Str::random(8)
            );

            $rekaman = Rekaman::create([
                'kamera_id' => $kamera->id,
                'waktu_mulai' => now(),
                'file_path' => $filePath,
            ]);

            Log::info('Recording started', [
                'kamera_id' => $kamera->id,
                'rekaman_id' => $rekaman->id,
            ]);

            return $rekaman;
        } catch (\Throwable $e) {
            Log::error('Start recording exception', [
                'kamera_id' => $kamera->id,
                'error' => $e->getMessage(),
            ]);
            return null;
        }
    }

    /**
     * Stop a recording session for a camera.
     *
     * @param Kamera $kamera The camera to stop recording
     * @return Rekaman|null The updated recording model, or null on failure
     */
    public function stopRecording(Kamera $kamera): ?Rekaman
    {
        try {
            // Find the active recording for this camera
            $rekaman = Rekaman::where('kamera_id', $kamera->id)
                ->whereNull('waktu_selesai')
                ->latest('waktu_mulai')
                ->first();

            if ($rekaman === null) {
                Log::warning('No active recording found', ['kamera_id' => $kamera->id]);
                return null;
            }

            // Send stop recording command to camera
            Http::timeout(10)->post("http://{$kamera->ip_address}/recording/stop");

            $rekaman->update([
                'waktu_selesai' => now(),
            ]);

            // Try to get file size
            if (Storage::disk('public')->exists($rekaman->file_path)) {
                $rekaman->update([
                    'ukuran_file' => Storage::disk('public')->size($rekaman->file_path),
                ]);
            }

            Log::info('Recording stopped', [
                'kamera_id' => $kamera->id,
                'rekaman_id' => $rekaman->id,
                'duration' => $rekaman->duration,
            ]);

            return $rekaman->fresh();
        } catch (\Throwable $e) {
            Log::error('Stop recording exception', [
                'kamera_id' => $kamera->id,
                'error' => $e->getMessage(),
            ]);
            return null;
        }
    }
}
