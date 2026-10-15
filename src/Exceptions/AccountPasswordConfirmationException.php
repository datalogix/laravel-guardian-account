<?php

namespace Datalogix\GuardianAccount\Exceptions;

use Datalogix\Guardian\Exceptions\PasswordConfirmationException;

class AccountPasswordConfirmationException extends PasswordConfirmationException
{
    public static function requiredForChangingEmail(): static
    {
        return static::withMessages([
            'password' => [__('Please confirm your password before changing your e-mail.')],
        ]);
    }

    public static function requiredForDeletingAccount(): static
    {
        return static::withMessages([
            'password' => [__('Please confirm your password before deleting your account.')],
        ]);
    }

    public static function requiredForExportingData(): static
    {
        return static::withMessages([
            'password' => [__('Please confirm your password before exporting your data.')],
        ]);
    }
}
