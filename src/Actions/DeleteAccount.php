<?php

namespace Datalogix\GuardianAccount\Actions;

use Datalogix\Guardian\Actions\Contracts\HasValidationRules;
use Datalogix\Guardian\Events\RevokingAccess;
use Datalogix\Guardian\Events\SigningOut;
use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Support\UserAttributes;
use Datalogix\GuardianAccount\AccountPlugin;
use Datalogix\GuardianAccount\Enums\AccountPageEvent;
use Datalogix\GuardianAccount\Events\AccountDeleted;
use Datalogix\GuardianAccount\Events\AccountDeleting;
use Datalogix\GuardianAccount\Exceptions\AccountDeletionException;
use Datalogix\GuardianAccount\Exceptions\AccountPasswordConfirmationException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Str;

class DeleteAccount implements HasValidationRules
{
    public function __invoke(Model $user, array $data = []): void
    {
        if (! Guardian::passwordWasRecentlyConfirmed()) {
            throw AccountPasswordConfirmationException::requiredForDeletingAccount();
        }

        if (Guardian::getIdentifierKey()->normalize((string) ($data['confirmation'] ?? '')) !== static::confirmationFor($user)) {
            throw AccountDeletionException::confirmationMismatch();
        }

        $fortress = Guardian::getCurrentOrDefaultFortress();
        $email = UserAttributes::get($user, 'email');

        // First: if it fails, the user is still signed in to an account that is still there. The listeners
        // of AccountDeleting too, so the data of the application they delete comes back with it.
        Guardian::wrapInDatabaseTransaction(function () use ($fortress, $user) {
            event(new AccountDeleting($fortress, $user));

            (AccountPlugin::for($fortress)->getAccountDeleter() ?? fn (Model $user) => $user->delete())($user);
        });

        $anonymized = $user->exists && ! (method_exists($user, 'trashed') && $user->trashed());

        // A deleted user is forgotten by `forget_deleted_users` itself, and a soft deleted one can come back.
        // One the fortress anonymized instead is still there, with its providers and devices still able to sign in.
        if ($anonymized && (config('guardian.forget_deleted_users') ?? true)) {
            Guardian::forgetUser($user);
        }

        // Its other browsers too: a password nobody knows signs them out on their next request.
        if ($anonymized) {
            event(new RevokingAccess($fortress, $user, everywhere: true));
            $user->forceFill([UserAttributes::passwordColumn($user) => Hash::make(Str::random(64))])->save();
        }

        // Signing out saves a new remember token, which would bring a deleted user back.
        $user->setRememberToken(null);
        Guardian::user()?->setRememberToken(null);

        // One still there, anonymized or soft deleted: the cookies of its other browsers must stop signing in.
        if ($user->exists && filled($user->getRememberTokenName())) {
            $user->forceFill([$user->getRememberTokenName() => null])->save();
        }

        // What is kept about this browser, in every fortress: invalidating the session signs them all out.
        event(new SigningOut($fortress, $user));
        Guardian::auth()->logout();
        Session::invalidate();
        Session::regenerateToken();

        // Also without an e-mail: the listeners may tell it another way.
        $fortress->recordAccountEvent($user, AccountPageEvent::AccountDeleted, mailTo: filled($email) ? (string) $email : null);

        event(new AccountDeleted($fortress, $user));
    }

    public static function confirmationFor(Model $user): string
    {
        $identifierKey = Guardian::getIdentifierKey();

        return (string) $identifierKey->normalize((string) $user->getAttribute($identifierKey->value));
    }

    public static function rules(): array
    {
        return [
            'confirmation' => ['required', 'string'],
        ];
    }
}
