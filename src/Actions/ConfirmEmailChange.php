<?php

namespace Datalogix\GuardianAccount\Actions;

use Datalogix\Guardian\Actions\Concerns\HasModelColumns;
use Datalogix\Guardian\Enums\IdentifierKey;
use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Support\UserAttributes;
use Datalogix\GuardianAccount\Enums\AccountPageEvent;
use Datalogix\GuardianAccount\Events\EmailChanged;
use Datalogix\GuardianAccount\Exceptions\EmailChangeException;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Crypt;

class ConfirmEmailChange
{
    use HasModelColumns;

    public function __invoke(Model $user, string|int $id, string $encryptedEmail, string $from): void
    {
        $previous = (string) UserAttributes::get($user, 'email');

        // For this user, and only while the address the link was asked from is still the current one.
        if ((string) $id !== (string) $user->getAuthIdentifier() || ! hash_equals(sha1($previous), $from)) {
            throw EmailChangeException::invalidLink();
        }

        try {
            $email = Crypt::decryptString($encryptedEmail);
        } catch (DecryptException) {
            throw EmailChangeException::invalidLink();
        }

        // Another account may have taken it since the link was sent.
        if ($user->newQuery()->where('email', IdentifierKey::Email->normalize($email))->whereKeyNot($user->getKey())->exists()) {
            throw EmailChangeException::emailTaken();
        }

        try {
            $user->forceFill([
                'email' => $email,
                // Opening the link sent there is what verifying an address means.
                ...($this->hasEmailVerifiedColumn($user::class) ? ['email_verified_at' => now()] : []),
            ])->save();
        } catch (UniqueConstraintViolationException) {
            // Taken between the check and the save.
            throw EmailChangeException::emailTaken();
        }

        $fortress = Guardian::getCurrentOrDefaultFortress();

        event(new EmailChanged($fortress, $user, $previous));

        // Told to the old address, as the new one may be an attacker's; a first address has nobody to tell, but is kept all the same.
        filled($previous)
            ? $fortress->recordAccountEvent($user, AccountPageEvent::EmailChanged, ['previous_email' => $previous], mailTo: $previous)
            : $fortress->recordAccountEvent($user, AccountPageEvent::EmailChanged, tellUser: false);
    }
}
