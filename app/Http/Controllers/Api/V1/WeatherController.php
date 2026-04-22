<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Konfigurasi;
use App\Traits\ApiResponseTrait;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Weather controller fetching OpenWeatherMap data for Purwakarta.
 */
class WeatherController extends Controller
{
    use ApiResponseTrait;

    /**
     * Get current weather for Purwakarta, cached for 10 minutes.
     */
    public function index(): JsonResponse
    {
        $weather = Cache::remember('weather_purwakarta', 600, function () {
            return $this->fetchWeather();
        });

        if ($weather === null) {
            return $this->error('Failed to fetch weather data', null, 503);
        }

        return $this->success($weather, 'Weather data retrieved');
    }

    /**
     * Fetch weather data from OpenWeatherMap API.
     *
     * @return array<string, mixed>|null
     */
    private function fetchWeather(): ?array
    {
        $apiKey = Konfigurasi::getValue('weather_api_key', config('services.openweathermap.key', ''));
        $cityId = Konfigurasi::getValue('purwakarta_city_id', '1625822');

        if (empty($apiKey)) {
            Log::warning('OpenWeatherMap API key not configured');
            return null;
        }

        try {
            $response = Http::timeout(10)->get('https://api.openweathermap.org/data/2.5/weather', [
                'id' => $cityId,
                'appid' => $apiKey,
                'units' => 'metric',
                'lang' => 'id',
            ]);

            if (!$response->successful()) {
                Log::error('OpenWeatherMap API error', [
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);
                return null;
            }

            $data = $response->json();

            return [
                'temp' => $data['main']['temp'] ?? null,
                'feels_like' => $data['main']['feels_like'] ?? null,
                'humidity' => $data['main']['humidity'] ?? null,
                'description' => $data['weather'][0]['description'] ?? null,
                'icon' => isset($data['weather'][0]['icon'])
                    ? "https://openweathermap.org/img/wn/{$data['weather'][0]['icon']}@2x.png"
                    : null,
                'wind_speed' => $data['wind']['speed'] ?? null,
                'city' => $data['name'] ?? 'Purwakarta',
            ];
        } catch (\Throwable $e) {
            Log::error('Weather fetch failed', ['error' => $e->getMessage()]);
            return null;
        }
    }
}
