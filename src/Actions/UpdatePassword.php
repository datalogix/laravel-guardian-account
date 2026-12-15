<?php

namespace Datalogix\GuardianAccount\Actions;

use Datalogix\Guardian\Actions\Concerns\HasRateLimiter;
use Datalogix\Guardian\Actions\Concerns\SavesNewPassword;
use Datalogix\Guardian\Actions\Concerns\UsesTimebox;
use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Support\Security\NewPasswordRules;
use Datalogix\GuardianAccount\AccountPlugin;
use Datalogix\GuardianAccount\Exceptions\UpdatePasswordException;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Auth\UserProvider;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Hash;

/**
 * Unless the user just confirmed who they are another way than the password, it asks for the current one:
 * that is how a user who registered another way, and never knew it, chooses one.
 */
class UpdatePassword
{
    use HasRateLimiter;
    use SavesNewPassword;
    use UsesTimebox;

    /**
     * How long a confirmation another way than the password stands for the current password.
     */
    public const OTHER_CONFIRMATION_SECONDS = 600;

    /**
     * @param  array<string, mixed>  $data
     */
    public function __invoke(array $data = []): void
    {
        $auth = Guardian::auth();
        $user = $auth->user();

        if (! $user instanceof Model) {
            throw UpdatePasswordException::invalidCurrentPassword();
        }

        $maxAttempts = AccountPlugin::get()->getUpdatePasswordFeature()->getMaxAttempts();
        $throttleKey = $this->throttleKey($this->userKey($user), includeIp: false);

        $this->reserveAttempt(
            $throttleKey,
            $maxAttempts,
            // Under the new password: the current one is not asked for after confirming another way.
            fn (int $seconds): never => throw UpdatePasswordException::rateLimited($seconds, static::currentPasswordIsOptional() ? 'password' : 'current_password')
        );

        $skipsCurrentPassword = static::currentPasswordIsOptional();

        if (! $skipsCurrentPassword && ! $this->currentPasswordIsValid($user, (string) ($data['current_password'] ?? ''))) {
            throw UpdatePasswordException::invalidCurrentPassword();
        }

        $this->saveNewPassword($user, (string) ($data['password'] ?? ''));

        // Once: the next change asks for the password just chosen.
        if ($skipsCurrentPassword) {
            Guardian::markPasswordConfirmed();
        }

        $this->clearAttempts($throttleKey, $maxAttempts);
    }

    protected function currentPasswordIsValid(Model&Authenticatable $user, string $password): bool
    {
        return $this->timeboxed(function ($timebox) use ($user, $password) {
            // Through the provider, like logging in: it may check the password its own way.
            $provider = Guardian::findUserProvider();
            $valid = $provider instanceof UserProvider
                ? $provider->validateCredentials($user, ['password' => $password])
                : Hash::check($password, (string) $user->getAuthPassword());

            // Only a correct password returns early, so timing does not reveal a wrong one.
            if ($valid) {
                $timebox->returnEarly();
            }

            return $valid;
        });
    }

    /**
     * Right after confirming another way than the password, and for one change: whoever has the session
     * later must still know the password.
     */
    public static function currentPasswordIsOptional(): bool
    {
        $via = Guardian::passwordConfirmationMethod();

        return $via !== null && $via !== 'password' && Guardian::passwordWasRecentlyConfirmed(static::OTHER_CONFIRMATION_SECONDS);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public static function rules(): array
    {
        return [
            // Not the rules of a new password: a stricter policy must not lock users out.
            'current_password' => [static::currentPasswordIsOptional() ? 'nullable' : 'required', 'string'],
            ...NewPasswordRules::forForm(),
        ];
    }
}
