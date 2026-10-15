<?php

namespace Datalogix\GuardianAccount\Exceptions;

use Datalogix\Guardian\Exceptions\Concerns\HasRateLimitedMessage;
use Illuminate\Validation\ValidationException;

class EmailChangeException extends ValidationException
{
    use HasRateLimitedMessage;

    public static function sameEmail(): static
    {
        return static::withMessages([
            'email' => [__('The new e-mail must be different from the current one.')],
        ]);
    }

    public static function invalidLink(): static
    {
        return static::withMessages([
            'email' => [__('This link to change your e-mail is no longer valid. Please ask for another one.')],
        ]);
    }

    public static function emailTaken(): static
    {
        return static::withMessages([
            'email' => [__('The email has already been taken.')],
        ]);
    }

    public static function rateLimited(int $seconds): static
    {
        return static::rateLimitedMessage('email', $seconds);
    }
}
