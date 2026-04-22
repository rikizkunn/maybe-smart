<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Deteksi;
use App\Models\Kamera;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Telegram\Bot\Api as Telegram;
use Telegram\Bot\FileUpload\InputFile;

/**
 * Service for sending Telegram bot notifications.
 */
class TelegramService
{
    private Telegram $telegram;

    /**
     * Create a new TelegramService instance.
     */
    public function __construct()
    {
        $token = config('telegram.bot_token', '');
        $this->telegram = new Telegram($token);
    }

    /**
     * Send a text message to a Telegram chat.
     *
     * @param string $chatId Telegram chat ID
     * @param string $text Message text
     * @return bool Whether the message was sent successfully
     */
    public function sendMessage(string $chatId, string $text): bool
    {
        try {
            $this->telegram->sendMessage([
                'chat_id' => $chatId,
                'text' => $text,
                'parse_mode' => 'HTML',
            ]);

            Log::info('Telegram message sent', ['chat_id' => $chatId]);
            return true;
        } catch (\Throwable $e) {
            Log::error('Telegram sendMessage failed', [
                'chat_id' => $chatId,
                'error' => $e->getMessage(),
            ]);
            return false;
        }
    }

    /**
     * Send a photo with caption to a Telegram chat.
     * Falls back to sendMessage if image sending fails.
     *
     * @param string $chatId Telegram chat ID
     * @param string $imagePath Relative path in public storage
     * @param string $caption Photo caption
     * @return bool Whether the photo was sent successfully
     */
    public function sendPhoto(string $chatId, string $imagePath, string $caption): bool
    {
        try {
            $fullPath = Storage::disk('public')->path($imagePath);

            if (!file_exists($fullPath)) {
                Log::warning('Telegram photo file not found, falling back to text', [
                    'path' => $fullPath,
                ]);
                return $this->sendMessage($chatId, $caption);
            }

            $this->telegram->sendPhoto([
                'chat_id' => $chatId,
                'photo' => InputFile::create($fullPath),
                'caption' => $caption,
                'parse_mode' => 'HTML',
            ]);

            Log::info('Telegram photo sent', [
                'chat_id' => $chatId,
                'image' => $imagePath,
            ]);
            return true;
        } catch (\Throwable $e) {
            Log::error('Telegram sendPhoto failed, falling back to text', [
                'chat_id' => $chatId,
                'error' => $e->getMessage(),
            ]);
            // Fallback to text message
            return $this->sendMessage($chatId, $caption);
        }
    }

    /**
     * Send a motion alert notification to a user.
     *
     * @param User $user User with telegram_chat_id
     * @param Deteksi $deteksi Detection record
     * @param Kamera $kamera Associated camera
     * @return bool Whether the alert was sent successfully
     */
    public function sendMotionAlert(User $user, Deteksi $deteksi, Kamera $kamera): bool
    {
        if (!$user->hasTelegram()) {
            Log::warning('User has no Telegram chat ID', ['user_id' => $user->id]);
            return false;
        }

        $message = sprintf(
            "🚨 <b>Motion Detected</b>\n\n📍 Location: %s\n📷 Camera: %s\n🔍 Type: %s\n🕐 Time: %s",
            e($kamera->lokasi),
            e($kamera->nama_kamera),
            e($deteksi->jenis_deteksi),
            $deteksi->waktu_deteksi->format('Y-m-d H:i:s')
        );

        if ($deteksi->gambar) {
            return $this->sendPhoto($user->telegram_chat_id, $deteksi->gambar, $message);
        }

        return $this->sendMessage($user->telegram_chat_id, $message);
    }

    /**
     * Get the underlying Telegram API instance.
     */
    public function getApi(): Telegram
    {
        return $this->telegram;
    }
}
