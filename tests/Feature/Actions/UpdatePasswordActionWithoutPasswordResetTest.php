<?php

namespace Datalogix\GuardianAccount\Tests\Feature\Actions;

use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Datalogix\GuardianAccount\AccountPlugin;
use Datalogix\GuardianAccount\Actions\UpdatePassword;
use Illuminate\Support\Facades\Hash;

use function Orchestra\Testbench\Pest\defineEnvironment;

// Without a password reset, confirming another way is how a user who never knew the password chooses one.
defineEnvironment(function () {
    $this->withFortresses(fn (): array => [Fortress::make()->basic()->passwordReset(forgotPasswordRouteAction: false, resetPasswordRouteAction: false)->plugin(AccountPlugin::make())]);
});

function loginUserWithoutReset(): mixed
{
    $user = test()->createUser(['password' => Hash::make('current-password-123')]);
    test()->actingAs($user);

    return $user;
}

test('a confirmation with a provider stands for the current password', function () {
    $user = loginUserWithoutReset();
    Guardian::markPasswordConfirmed(method: 'passkey');

    expect(UpdatePassword::rules()['current_password'])->toBe(['nullable', 'string']);

    app(UpdatePassword::class)(['password' => 'new-password-123', 'password_confirmation' => 'new-password-123']);

    expect(Hash::check('new-password-123', $user->fresh()->password))->toBeTrue();
});

test('a confirmation with a provider stands for one change', function () {
    loginUserWithoutReset();
    Guardian::markPasswordConfirmed(method: 'passkey');

    app(UpdatePassword::class)(['password' => 'new-password-123', 'password_confirmation' => 'new-password-123']);

    expect(UpdatePassword::rules()['current_password'])->toBe(['required', 'string']);
    expect(Guardian::passwordWasRecentlyConfirmed())->toBeTrue();
});

test('a confirmation with a provider stands for the current password only for a few minutes', function () {
    loginUserWithoutReset();
    Guardian::markPasswordConfirmed(time() - UpdatePassword::OTHER_CONFIRMATION_SECONDS - 1, 'passkey');

    expect(Guardian::passwordConfirmationMethod())->toBe('passkey');
    expect(UpdatePassword::rules()['current_password'])->toBe(['required', 'string']);
});

test('after a confirmation with a provider the limit is told under the new password', function () {
    loginUserWithoutReset();
    Guardian::markPasswordConfirmed(method: 'passkey');

    for ($i = 0; $i <= AccountPlugin::get()->getUpdatePasswordFeature()->getMaxAttempts(); $i++) {
        // The current one again: refused, each attempt counts.
        $errors = $this->validationErrorsOf(fn () => app(UpdatePassword::class)(['password' => 'current-password-123', 'password_confirmation' => 'current-password-123']));
    }

    expect($errors['password'][0])->toMatch('/\\d+ seconds/');
});

test('a confirmation with the password still asks for it', function () {
    loginUserWithoutReset();
    Guardian::markPasswordConfirmed();

    $errors = $this->validationErrorsOf(fn () => app(UpdatePassword::class)(['password' => 'new-password-123', 'password_confirmation' => 'new-password-123']));

    expect($errors)->toHaveKey('current_password');
    expect(UpdatePassword::rules()['current_password'])->toBe(['required', 'string']);
});

test('a confirmation with a provider stops counting once it expires', function () {
    loginUserWithoutReset();
    Guardian::markPasswordConfirmed(time() - config('auth.password_timeout', 10800) - 1, 'passkey');

    expect(Guardian::passwordConfirmationMethod())->toBeNull();
    expect(UpdatePassword::rules()['current_password'])->toBe(['required', 'string']);
});
