<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Konfigurasi;
use App\Models\Perangkat;
use Illuminate\Support\Facades\Log;

/**
 * Handler for Telegram bot commands received via webhook.
 * Supports: /status, /gate, /lamp
 */
class TelegramBotCommandHandler
{
    public function __construct(
        private readonly MqttService $mqttService,
    ) {}

    /**
     * Handle an incoming bot command and return the response text.
     *
     * @param string $chatId Telegram chat ID
     * @param string $text The message text from the user
     * @return string|null Response text, or null if not a command
     */
    public function handle(string $chatId, string $text): ?string
    {
        $text = trim($text);

        if (!str_starts_with($text, '/')) {
            return null;
        }

        $parts = explode(' ', $text);
        $command = strtolower($parts[0]);

        return match ($command) {
            '/status' => $this->handleStatus(),
            '/gate' => $this->handleGate($parts),
            '/lamp' => $this->handleLamp($parts),
            '/help' => $this->handleHelp(),
            '/start' => $this->handleStart(),
            default => "❓ Unknown command. Type /help for available commands.",
        };
    }

    /**
     * Handle /status command — returns current gate, lamp, temp status.
     */
    private function handleStatus(): string
    {
        $temp = Konfigurasi::getValue('current_temperature', 'N/A');
        $humidity = Konfigurasi::getValue('current_humidity', 'N/A');
        $gateStatus = Konfigurasi::getValue('gate_status', 'closed');

        // Get lamp statuses
        $lampConfigs = Konfigurasi::where('key', 'like', 'lamp_%_status')->get();
        $lampLines = [];
        foreach ($lampConfigs as $config) {
            $room = str_replace(['lamp_', '_status'], '', $config->key);
            $icon = $config->value === 'on' ? '💡' : '⚫';
            $lampLines[] = "  {$icon} {$room}: {$config->value}";
        }

        $devicesOnline = Perangkat::online()->count();
        $devicesTotal = Perangkat::count();

        $lampSection = empty($lampLines)
            ? "  No lamps configured"
            : implode("\n", $lampLines);

        return <<<MSG
📊 <b>Smart Home Status</b>

🌡 Temperature: {$temp}°C
💧 Humidity: {$humidity}%
🚪 Gate: {$gateStatus}
📡 Devices: {$devicesOnline}/{$devicesTotal} online

💡 <b>Lamps:</b>
{$lampSection}
MSG;
    }

    /**
     * Handle /gate open|close command.
     *
     * @param array<int, string> $parts Command parts
     */
    private function handleGate(array $parts): string
    {
        $action = strtolower($parts[1] ?? '');

        if (!in_array($action, ['open', 'close'], true)) {
            return "Usage: /gate open or /gate close";
        }

        try {
            $this->mqttService->publishGateCommand($action === 'open');
            Konfigurasi::setValue('gate_status', $action === 'open' ? 'open' : 'closed');

            $icon = $action === 'open' ? '🔓' : '🔒';
            return "{$icon} Gate {$action} command sent!";
        } catch (\Throwable $e) {
            Log::error('Gate command via Telegram failed', ['error' => $e->getMessage()]);
            return "❌ Failed to send gate command. Check MQTT connection.";
        }
    }

    /**
     * Handle /lamp {room} on|off command.
     *
     * @param array<int, string> $parts Command parts
     */
    private function handleLamp(array $parts): string
    {
        $room = $parts[1] ?? '';
        $state = strtolower($parts[2] ?? '');

        if (empty($room) || !in_array($state, ['on', 'off'], true)) {
            return "Usage: /lamp {room} on|off\nExample: /lamp living_room on";
        }

        try {
            $this->mqttService->publishLampCommand($room, $state === 'on');
            Konfigurasi::setValue("lamp_{$room}_status", $state);

            $icon = $state === 'on' ? '💡' : '⚫';
            return "{$icon} Lamp {$room} turned {$state}!";
        } catch (\Throwable $e) {
            Log::error('Lamp command via Telegram failed', ['error' => $e->getMessage()]);
            return "❌ Failed to send lamp command. Check MQTT connection.";
        }
    }

    /**
     * Handle /help command.
     */
    private function handleHelp(): string
    {
        return <<<MSG
🏠 <b>Smart Home Bot Commands</b>

/status — View current system status
/gate open — Open the gate
/gate close — Close the gate
/lamp {room} on — Turn on a lamp
/lamp {room} off — Turn off a lamp
/help — Show this help message
MSG;
    }

    /**
     * Handle /start command.
     */
    private function handleStart(): string
    {
        return "🏠 <b>Welcome to Smart Home Bot!</b>\n\nType /help to see available commands.";
    }
}
