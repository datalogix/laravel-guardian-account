<?php

namespace Datalogix\GuardianAccount\Actions;

use Datalogix\Guardian\Actions\Concerns\MarksEmailVerified;
use Datalogix\Guardian\Enums\Identifier;
use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Support\Database\UserAttributes;
use Datalogix\GuardianAccount\AccountPlugin;
use Datalogix\GuardianAccount\Enums\AccountPageEvent;
use Datalogix\GuardianAccount\Events\EmailChanged;
use Datalogix\GuardianAccount\Exceptions\ChangeEmailException;
use Datalogix\GuardianAccount\Support\Auth\EmailChangeUndo;
use Illuminate\Database\UniqueConstraintViolationException;

/**
 * Gives the account its previous e-mail back, verified, and signs every session out: whoever changed it may
 * still be logged in, and may know the password.
 */
class UndoEmailChange
{
    use MarksEmailVerified;

    public function __invoke(string $userId, string $to, string $from): void
    {
        [$user, $previous] = app(EmailChangeUndo::class)->resolve($userId, $to, $from);

        if ($user === null) {
            throw ChangeEmailException::invalidUndoLink();
        }

        $changedTo = (string) UserAttributes::get($user, 'email');

        if ($user->newQuery()->where('email', Identifier::Email->normalize($previous))->whereKeyNot($user->getKey())->exists()) {
            throw ChangeEmailException::emailTaken();
        }

        try {
            $user->forceFill([
                'email' => $previous,
                AccountPlugin::emailChangeUndoColumn() => null,
                ...($this->hasEmailVerifiedColumn($user::class) ? ['email_verified_at' => now()] : []),
            ])->save();
        } catch (UniqueConstraintViolationException) {
            throw ChangeEmailException::emailTaken();
        }

        $fortress = Guardian::getCurrentOrDefaultFortress();

        event(new EmailChanged($fortress, $user, $changedTo));

        $fortress->logoutEverywhere($user);
        $fortress->recordAccountEvent($user, AccountPageEvent::EmailChangeUndone, ['changed_to' => $changedTo]);
    }
}
