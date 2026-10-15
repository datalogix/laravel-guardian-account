<?php

namespace Datalogix\GuardianAccount\Exceptions;

use Illuminate\Validation\ValidationException;

class AccountDeletionException extends ValidationException
{
    public static function confirmationMismatch(): static
    {
        return static::withMessages([
            'confirmation' => [__('What you typed does not match.')],
        ]);
    }
}
