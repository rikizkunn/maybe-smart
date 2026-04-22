<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

/**
 * Exception thrown when MQTT broker connection or operation fails.
 */
class MqttConnectionException extends RuntimeException
{
}
