<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Konfigurasi model representing system configuration key-value pairs.
 *
 * @property int $id
 * @property string $key
 * @property string|null $value
 * @property string $tipe
 * @property string|null $deskripsi
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 */
class Konfigurasi extends Model
{
    use HasFactory;

    /**
     * The table associated with the model.
     */
    protected $table = 'konfigurasi';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'key',
        'value',
        'tipe',
        'deskripsi',
    ];

    /**
     * Get a configuration value by key with automatic type casting.
     *
     * @param string $key Configuration key
     * @param mixed $default Default value if key not found
     * @return mixed
     */
    public static function getValue(string $key, mixed $default = null): mixed
    {
        $config = self::where('key', $key)->first();

        if ($config === null) {
            return $default;
        }

        return match ($config->tipe) {
            'boolean' => in_array(strtolower((string) $config->value), ['true', '1', 'yes', 'on'], true),
            'integer' => (int) $config->value,
            'json' => json_decode((string) $config->value, true),
            default => $config->value,
        };
    }

    /**
     * Set a configuration value by key.
     *
     * @param string $key Configuration key
     * @param mixed $value Configuration value
     * @param string $tipe Value type
     */
    public static function setValue(string $key, mixed $value, string $tipe = 'string'): self
    {
        $storeValue = match ($tipe) {
            'json' => is_string($value) ? $value : json_encode($value),
            'boolean' => $value ? 'true' : 'false',
            default => (string) $value,
        };

        return self::updateOrCreate(
            ['key' => $key],
            ['value' => $storeValue, 'tipe' => $tipe]
        );
    }

    /**
     * Get a boolean configuration value.
     *
     * @param string $key Configuration key
     * @param bool $default Default value
     */
    public static function getBool(string $key, bool $default = false): bool
    {
        return (bool) self::getValue($key, $default);
    }

    /**
     * Get all configuration values as a key-value array.
     *
     * @return array<string, mixed>
     */
    public static function getAllValues(): array
    {
        $configs = [];

        foreach (self::all() as $config) {
            $configs[$config->key] = self::getValue($config->key);
        }

        return $configs;
    }
}
