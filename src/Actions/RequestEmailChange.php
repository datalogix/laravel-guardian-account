<?php

namespace Datalogix\GuardianAccount\Actions;

use Datalogix\Guardian\Actions\Concerns\HasRateLimiter;
use Datalogix\Guardian\Actions\Contracts\HasValidationRules;
use Datalogix\Guardian\Enums\IdentifierKey;
use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Support\UserAttributes;
use Datalogix\GuardianAccount\AccountPlugin;
use Datalogix\GuardianAccount\Enums\AccountPageEvent;
use Datalogix\GuardianAccount\Exceptions\AccountPasswordConfirmationException;
use Datalogix\GuardianAccount\Exceptions\EmailChangeException;
use Datalogix\GuardianAccount\Notifications\EmailChangeNotification;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;

/**
 * Sends a link to the new address. Nothing changes until it is opened: the link carries the new
 * e-mail, encrypted, and dies once the current one changes.
 */
class RequestEmailChange implements HasValidationRules
{
    use HasRateLimiter;

    public const DECAY_SECONDS = 3600;

    public function __invoke(Model $user, array $data = []): string
    {
        if (! Guardian::passwordWasRecentlyConfirmed()) {
            throw AccountPasswordConfirmationException::requiredForChangingEmail();
        }

        $email = (string) IdentifierKey::Email->normalize($data['email'] ?? '');

        if ($email === IdentifierKey::Email->normalize((string) UserAttributes::get($user, 'email'))) {
            throw EmailChangeException::sameEmail();
        }

        $maxAttempts = AccountPlugin::get()->getEmailChangeFeature()->getMaxAttempts();
        $onLockout = fn (int $seconds) => throw EmailChangeException::rateLimited($seconds);

        // Per IP too, whoever is signed in: each attempt tells whether an address has an account.
        $this->reserveAttempt(
            $this->throttleKey(),
            $this->ipMaxAttempts($maxAttempts),
            $onLockout,
            static::DECAY_SECONDS,
        );

        $this->reserveAttempt(
            $this->throttleKey((string) $user->getAuthIdentifier(), includeIp: false),
            $maxAttempts,
            $onLockout,
            static::DECAY_SECONDS,
        );

        // Here rather than in the rules: after the limits, so addresses cannot be tried one after another.
        if ($user->newQuery()->where('email', $email)->whereKeyNot($user->getKey())->exists()) {
            throw EmailChangeException::emailTaken();
        }

        $minutes = (int) config('auth.verification.expire', 60);

        Notification::route('mail', $email)->notify(app(EmailChangeNotification::class, [
            'url' => $this->verificationUrl($user, $email, $minutes),
            'minutes' => $minutes,
        ]));

        Guardian::recordAccountEvent($user, AccountPageEvent::EmailChangeRequested);

        return $email;
    }

    protected function verificationUrl(Model $user, string $email, int $minutes): string
    {
        return URL::temporarySignedRoute(
            Guardian::generateRouteName(AccountPlugin::get()->getEmailChangeFeature()->getEndpointName('verify')),
            now()->addMinutes($minutes),
            [
                'id' => $user->getAuthIdentifier(),
                'email' => Crypt::encryptString($email),
                'from' => sha1((string) UserAttributes::get($user, 'email')),
            ],
        );
    }

    public static function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email', 'max:255'],
        ];
    }
}
