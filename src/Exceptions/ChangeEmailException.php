<?php

namespace Datalogix\GuardianAccount\Exceptions;

use Datalogix\Guardian\Exceptions\Concerns\HasRateLimitedMessage;
use Illuminate\Validation\ValidationException;

class ChangeEmailException extends ValidationException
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

    public static function invalidUndoLink(): static
    {
        return static::withMessages([
            'email' => [__('This link no longer undoes the change: the e-mail was changed again, or the change was already undone.')],
        ]);
    }

    public static function undoStillOpen(): static
    {
        return static::withMessages([
            'email' => [__('Your e-mail was changed recently and cannot be changed again while the previous address can still undo that change.')],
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
        return static::withRateLimitedMessage('email', $seconds);
    }
}
