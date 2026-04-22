<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Detection type enum.
 */
enum DeteksiJenis: string
{
    case Gerakan = 'gerakan';
    case Wajah = 'wajah';
    case Objek = 'objek';

    /**
     * Get human-readable label.
     */
    public function label(): string
    {
        return match ($this) {
            self::Gerakan => 'Gerakan',
            self::Wajah => 'Wajah',
            self::Objek => 'Objek',
        };
    }
}
