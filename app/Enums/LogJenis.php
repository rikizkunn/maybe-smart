<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Activity log type enum.
 */
enum LogJenis: string
{
    case GateOpen = 'gate_open';
    case GateClose = 'gate_close';
    case LampOn = 'lamp_on';
    case LampOff = 'lamp_off';
    case RfidScan = 'rfid_scan';
    case Motion = 'motion';
    case System = 'system';

    /**
     * Get human-readable label.
     */
    public function label(): string
    {
        return match ($this) {
            self::GateOpen => 'Gate Opened',
            self::GateClose => 'Gate Closed',
            self::LampOn => 'Lamp On',
            self::LampOff => 'Lamp Off',
            self::RfidScan => 'RFID Scan',
            self::Motion => 'Motion Detected',
            self::System => 'System',
        };
    }
}
