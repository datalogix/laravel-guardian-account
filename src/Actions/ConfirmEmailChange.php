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
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Crypt;

class ConfirmEmailChange
{
    use MarksEmailVerified;

    /**
     * @param  Model&Authenticatable  $user
     */
    public function __invoke(Model $user, string|int $id, string $encryptedEmail, string $from): void
    {
        $previous = (string) UserAttributes::get($user, 'email');

        // For this user, and only while the address the link was asked from is still the current one.
        if ((string) $id !== UserAttributes::keyOf($user) || ! hash_equals(sha1($previous), $from)) {
            throw ChangeEmailException::invalidLink();
        }

        try {
            $email = Crypt::decryptString($encryptedEmail);
        } catch (DecryptException) {
            throw ChangeEmailException::invalidLink();
        }

        // Another account may have taken it since the link was sent.
        if ($user->newQuery()->where('email', Identifier::Email->normalize($email))->whereKeyNot($user->getKey())->exists()) {
            throw ChangeEmailException::emailTaken();
        }

        $fortress = Guardian::getCurrentOrDefaultFortress();
        $wasVerified = $fortress->hasVerifiedEmail($user);

        try {
            $user->forceFill([
                'email' => $email,
                // Opening the link sent there is what verifying an address means.
                ...($this->hasEmailVerifiedColumn($user::class) ? ['email_verified_at' => now()] : []),
            ])->save();
        } catch (UniqueConstraintViolationException) {
            // Taken between the check and the save.
            throw ChangeEmailException::emailTaken();
        }

        event(new EmailChanged($fortress, $user, $previous));

        if (blank($previous)) {
            // A first address has nobody to tell, but is kept all the same.
            $fortress->recordAccountEvent($user, AccountPageEvent::EmailChanged, notifyUser: false);

            return;
        }

        $undoUrl = null;

        // Not to an address never verified: one typed wrong on registering is a stranger's, who would get the account.
        if ($wasVerified && AccountPlugin::for($fortress)->undoesEmailChanges()) {
            $undo = app(EmailChangeUndo::class);
            $undoUrl = $undo->url($fortress, $user, $previous, $email);
            $undo->open($fortress, $user);
        }

        // Told to the old address, as the new one may be an attacker's, with a link to undo it.
        $fortress->recordAccountEvent($user, AccountPageEvent::EmailChanged, array_filter([
            'previous_email' => $previous,
            'undo_url' => $undoUrl,
        ]), mailTo: $previous);
    }
}
