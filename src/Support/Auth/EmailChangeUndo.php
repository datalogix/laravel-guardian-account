<?php

namespace Datalogix\GuardianAccount\Support\Auth;

use Datalogix\Guardian\Enums\Identifier;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\FortressRegistry;
use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Support\Database\UserAttributes;
use Datalogix\Guardian\Support\Security\KeyedHash;
use Datalogix\GuardianAccount\AccountPlugin;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\URL;

/**
 * The link the old address gets to undo an e-mail change. Signed, it works while the e-mail is still the new
 * one: once undone, or changed again, it no longer does. So, while it may still be opened, the e-mail cannot
 * be changed again: whoever changed it could otherwise kill the link with a second change. Undoing it keeps the
 * e-mail from changing for as long again.
 */
class EmailChangeUndo
{
    public function url(Fortress $fortress, Model $user, string $previous, string $new): string
    {
        $plugin = AccountPlugin::for($fortress);

        return URL::temporarySignedRoute(
            $fortress->generateRouteName($plugin->getUndoEmailChangeFeature()->getRouteName()),
            now()->addDays($plugin->getChangeEmailUndoDays()),
            ['user' => UserAttributes::keyOf($user), 'to' => KeyedHash::make($this->normalize($new)), 'from' => Crypt::encryptString($previous)],
        );
    }

    /**
     * Keeps the e-mail from changing again for as long as the link of this change works.
     */
    public function open(Fortress $fortress, Model $user): void
    {
        $user->forceFill([AccountPlugin::emailChangeUndoColumn() => now()->addDays(AccountPlugin::for($fortress)->getChangeEmailUndoDays())])->save();
    }

    /**
     * Only while a fortress undoes e-mail changes: any of them, as another one may have sent the link.
     */
    public function isOpen(Model $user): bool
    {
        if (collect(app(FortressRegistry::class)->all())->doesntContain(fn (Fortress $fortress): bool => AccountPlugin::tryFor($fortress)?->undoesEmailChanges() ?? false)) {
            return false;
        }

        $until = UserAttributes::get($user, AccountPlugin::emailChangeUndoColumn());

        return filled($until) && Date::parse($until)->isFuture();
    }

    /**
     * Whether the link of the request works, `valid`, `expired` or `invalid`, with the user, the previous
     * address and the current one.
     *
     * @return array{0: string, 1: ?Model, 2: ?string, 3: ?string}
     */
    public function linkState(Request $request): array
    {
        if (! URL::hasCorrectSignature($request)) {
            return ['invalid', null, null, null];
        }

        [$user, $previous] = $this->resolve((string) $request->query('user'), (string) $request->query('to'), (string) $request->query('from'));

        if ($user === null) {
            return ['invalid', null, null, null];
        }

        return [URL::signatureHasNotExpired($request) ? 'valid' : 'expired', $user, $previous, (string) UserAttributes::get($user, 'email')];
    }

    /**
     * The user and the previous address, while the e-mail is still the one the link was made for.
     *
     * @return array{0: (Model&Authenticatable)|null, 1: ?string}
     */
    public function resolve(string $userId, string $to, string $from): array
    {
        try {
            $previous = Crypt::decryptString($from);
        } catch (DecryptException) {
            return [null, null];
        }

        $user = Guardian::getCurrentOrDefaultFortress()->getUserProvider()->retrieveById($userId);

        if (! $user instanceof Model || ! KeyedHash::check($this->normalize((string) UserAttributes::get($user, 'email')), $to)) {
            return [null, null];
        }

        return [$user, $previous];
    }

    /**
     * Enough to recognize an address: `n•••@example.com`.
     */
    public function mask(?string $email): ?string
    {
        if (blank($email) || ! str_contains($email, '@')) {
            return $email;
        }

        [$name, $domain] = explode('@', $email, 2);

        return mb_substr($name, 0, 1).'•••@'.$domain;
    }

    protected function normalize(string $email): string
    {
        return (string) Identifier::Email->normalize($email);
    }
}
