<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Camera status enum.
 */
enum KameraStatus: string
{
    case Aktif = 'aktif';
    case Nonaktif = 'nonaktif';
    case Error = 'error';

    /**
     * Get human-readable label.
     */
    public function label(): string
    {
        return match ($this) {
            self::Aktif => 'Aktif',
            self::Nonaktif => 'Nonaktif',
            self::Error => 'Error',
        };
    }
}
