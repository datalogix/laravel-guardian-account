<?php

namespace Datalogix\GuardianAccount\Exceptions;

use Datalogix\Guardian\Exceptions\Concerns\HasRateLimitedMessage;
use Illuminate\Validation\ValidationException;

class ProfileException extends ValidationException
{
    use HasRateLimitedMessage;

    public static function avatarNotStored(): static
    {
        return static::withMessages([
            'avatar' => [__('The photo could not be saved. Please try again.')],
        ]);
    }

    public static function rateLimited(int $seconds): static
    {
        return static::withRateLimitedMessage('name', $seconds);
    }
}
