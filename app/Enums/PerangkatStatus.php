<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Device status enum.
 */
enum PerangkatStatus: string
{
    case Online = 'online';
    case Offline = 'offline';
    case Error = 'error';

    /**
     * Get human-readable label.
     */
    public function label(): string
    {
        return match ($this) {
            self::Online => 'Online',
            self::Offline => 'Offline',
            self::Error => 'Error',
        };
    }
}
