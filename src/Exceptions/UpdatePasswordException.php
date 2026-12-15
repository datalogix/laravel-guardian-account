<?php

namespace Datalogix\GuardianAccount\Exceptions;

use Datalogix\Guardian\Exceptions\PasswordChangeException;

class UpdatePasswordException extends PasswordChangeException
{
    public static function invalidCurrentPassword(): static
    {
        return static::withMessages([
            'current_password' => [__('The current password is incorrect.')],
        ]);
    }
}
