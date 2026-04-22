<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\TelegramBotCommandHandler;
use App\Services\TelegramService;
use App\Traits\ApiResponseTrait;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Telegram\Bot\Api as Telegram;

/**
 * Telegram webhook and test endpoints.
 */
class TelegramController extends Controller
{
    use ApiResponseTrait;

    public function __construct(
        private readonly TelegramService $telegramService,
    ) {}

    /**
     * Handle incoming Telegram webhook (bot commands).
     */
    public function webhook(Request $request): JsonResponse
    {
        try {
            $update = $request->all();
            Log::info('Telegram webhook received', $update);

            // Process bot commands
            if (isset($update['message']['text'])) {
                $chatId = (string) ($update['message']['chat']['id'] ?? '');
                $text = $update['message']['text'];

                $handler = app(TelegramBotCommandHandler::class);
                $response = $handler->handle($chatId, $text);

                if ($response !== null) {
                    $this->telegramService->sendMessage($chatId, $response);
                }
            }

            return $this->success(null, 'Webhook processed');
        } catch (\Throwable $e) {
            Log::error('Telegram webhook error', ['error' => $e->getMessage()]);
            return $this->success(null, 'Webhook received');
        }
    }

    /**
     * Send a test message to the authenticated user's Telegram.
     */
    public function test(Request $request): JsonResponse
    {
        $user = $request->user();

        if (!$user->hasTelegram()) {
            return $this->error('No Telegram chat ID configured for your account', null, 422);
        }

        $success = $this->telegramService->sendMessage(
            $user->telegram_chat_id,
            "✅ <b>Smart Home Bot Connected!</b>\n\nHi {$user->name}, your Telegram notifications are working correctly."
        );

        if ($success) {
            return $this->success(null, 'Test message sent successfully');
        }

        return $this->error('Failed to send test message', null, 500);
    }

    /**
     * Register webhook URL with Telegram.
     */
    public function setWebhook(): JsonResponse
    {
        try {
            $webhookUrl = config('telegram.webhook_url');

            if (empty($webhookUrl)) {
                return $this->error('Webhook URL not configured', null, 422);
            }

            $api = $this->telegramService->getApi();
            $api->setWebhook(['url' => $webhookUrl]);

            return $this->success(['webhook_url' => $webhookUrl], 'Webhook registered successfully');
        } catch (\Throwable $e) {
            Log::error('Set webhook failed', ['error' => $e->getMessage()]);
            return $this->error('Failed to set webhook: ' . $e->getMessage(), null, 500);
        }
    }
}
