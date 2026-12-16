<?php

namespace Datalogix\GuardianAccount\Actions;

use Datalogix\Guardian\Actions\Concerns\MarksEmailVerified;
use Datalogix\Guardian\Actions\Concerns\SavesNewPassword;
use Datalogix\Guardian\Enums\Identifier;
use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Support\Database\UserAttributes;
use Datalogix\GuardianAccount\AccountPlugin;
use Datalogix\GuardianAccount\Enums\AccountPageEvent;
use Datalogix\GuardianAccount\Events\EmailChanged;
use Datalogix\GuardianAccount\Exceptions\ChangeEmailException;
use Datalogix\GuardianAccount\Support\Auth\EmailChangeUndo;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Str;

/**
 * Gives the account its previous e-mail back, verified, and logs every session out: whoever changed it may
 * still be logged in, and may know the password. So the password is replaced by one nobody knows, and the e-mail
 * can't change again for another `changeEmailUndoDays`: the owner chooses a new password with a reset, sent to the
 * address given back.
 */
class UndoEmailChange
{
    use MarksEmailVerified;
    use SavesNewPassword;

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

        $fortress = Guardian::getCurrentOrDefaultFortress();

        try {
            // Through the hooks of the plugins, like any new password, but with none of the rules of one: nobody chose it.
            $fortress->wrapInDatabaseTransaction(fn () => $this->storePassword($user, Str::random(64), [
                'email' => $previous,
                // Not cleared: whoever changed it may still log in another way, and would change it again.
                AccountPlugin::emailChangeUndoColumn() => now()->addDays(AccountPlugin::for($fortress)->getChangeEmailUndoDays()),
                ...($this->hasEmailVerifiedColumn($user::class) ? ['email_verified_at' => now()] : []),
            ], reason: 'undo-email-change', fortresses: $this->fortressesOf($user, $fortress)));
        } catch (UniqueConstraintViolationException) {
            throw ChangeEmailException::emailTaken();
        }

        event(new EmailChanged($fortress, $user, $changedTo));

        $fortress->logoutEverywhere($user);
        $fortress->recordAccountEvent($user, AccountPageEvent::EmailChangeUndone, ['changed_to' => $changedTo]);
    }
}
