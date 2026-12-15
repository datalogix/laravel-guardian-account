<?php

namespace Datalogix\GuardianAccount\Actions;

use Datalogix\Guardian\Actions\Concerns\HasRateLimiter;
use Datalogix\Guardian\Enums\Identifier;
use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Support\Database\UserAttributes;
use Datalogix\GuardianAccount\AccountPlugin;
use Datalogix\GuardianAccount\Enums\AccountPageEvent;
use Datalogix\GuardianAccount\Exceptions\AccountPasswordConfirmationException;
use Datalogix\GuardianAccount\Exceptions\ChangeEmailException;
use Datalogix\GuardianAccount\Notifications\EmailChangeNotification;
use Datalogix\GuardianAccount\Support\Auth\EmailChangeUndo;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;

/**
 * Sends a link to the new address. Nothing changes until it is opened: the link carries the new
 * e-mail, encrypted, and dies once the current one changes.
 */
class RequestEmailChange
{
    use HasRateLimiter;

    public const DECAY_SECONDS = 3600;

    /**
     * @param  array<string, mixed>  $data
     */
    public function __invoke(Model $user, array $data = []): string
    {
        if (! Guardian::passwordWasRecentlyConfirmed()) {
            throw AccountPasswordConfirmationException::requiredForChangingEmail();
        }

        $email = (string) Identifier::Email->normalize($data['email'] ?? '');

        if ($email === Identifier::Email->normalize((string) UserAttributes::get($user, 'email'))) {
            throw ChangeEmailException::sameEmail();
        }

        if (app(EmailChangeUndo::class)->isOpen($user)) {
            throw ChangeEmailException::undoStillOpen();
        }

        $maxAttempts = AccountPlugin::get()->getChangeEmailFeature()->getMaxAttempts();
        $onLockout = fn (int $seconds): never => throw ChangeEmailException::rateLimited($seconds);

        // Per IP too, whoever is logged in: each attempt tells whether an address has an account.
        $this->reserveAttempt(
            $this->throttleKey(),
            $this->ipMaxAttempts($maxAttempts),
            $onLockout,
            static::DECAY_SECONDS,
        );

        $this->reserveAttempt(
            $this->throttleKey($this->userKey($user), includeIp: false),
            $maxAttempts,
            $onLockout,
            static::DECAY_SECONDS,
        );

        // Here rather than in the rules: after the limits, so addresses cannot be tried one after another.
        if ($user->newQuery()->where('email', $email)->whereKeyNot($user->getKey())->exists()) {
            throw ChangeEmailException::emailTaken();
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
            Guardian::generateRouteName(AccountPlugin::get()->getChangeEmailFeature()->getEndpointName('verify')),
            now()->addMinutes($minutes),
            [
                'id' => UserAttributes::keyOf($user),
                'email' => Crypt::encryptString($email),
                'from' => sha1((string) UserAttributes::get($user, 'email')),
            ],
        );
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public static function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email', 'max:255'],
        ];
    }
}
