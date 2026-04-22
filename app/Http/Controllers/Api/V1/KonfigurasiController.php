<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateKonfigurasiRequest;
use App\Models\Konfigurasi;
use App\Traits\ApiResponseTrait;
use Illuminate\Http\JsonResponse;

/**
 * Configuration controller for system settings management.
 */
class KonfigurasiController extends Controller
{
    use ApiResponseTrait;

    /**
     * Get all configuration values as key-value map.
     */
    public function index(): JsonResponse
    {
        $configs = Konfigurasi::all()->mapWithKeys(function ($config) {
            return [$config->key => [
                'value' => Konfigurasi::getValue($config->key),
                'tipe' => $config->tipe,
                'deskripsi' => $config->deskripsi,
            ]];
        });

        return $this->success($configs, 'Configuration retrieved');
    }

    /**
     * Bulk update multiple configuration keys at once.
     */
    public function bulkUpdate(UpdateKonfigurasiRequest $request): JsonResponse
    {
        $configs = $request->validated('configs');
        $updated = [];

        foreach ($configs as $config) {
            $existing = Konfigurasi::where('key', $config['key'])->first();
            $tipe = $existing?->tipe ?? 'string';

            Konfigurasi::setValue($config['key'], $config['value'] ?? '', $tipe);
            $updated[] = $config['key'];
        }

        return $this->success([
            'updated_keys' => $updated,
        ], 'Configuration updated successfully');
    }
}
