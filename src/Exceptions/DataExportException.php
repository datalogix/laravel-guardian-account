<?php

namespace Datalogix\GuardianAccount\Exceptions;

use Datalogix\Guardian\Exceptions\Concerns\HasRateLimitedMessage;
use Illuminate\Validation\ValidationException;

class DataExportException extends ValidationException
{
    use HasRateLimitedMessage;

    public static function rateLimited(int $seconds): static
    {
        return static::rateLimitedMessage('export', $seconds);
    }
}
