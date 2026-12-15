<?php

namespace Datalogix\GuardianAccount\Tests\Feature\Actions;

use Datalogix\Guardian\Enums\AccountEvent;
use Datalogix\Guardian\Events\AccountEventRecorded;
use Datalogix\Guardian\Events\PasswordChanged;
use Datalogix\Guardian\Exceptions\PasswordChangeException;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Testing\Fixtures\ProviderlessGuard;
use Datalogix\GuardianAccount\AccountPlugin;
use Datalogix\GuardianAccount\Actions\UpdatePassword;
use Illuminate\Auth\Events\OtherDeviceLogout;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;

use function Orchestra\Testbench\Pest\defineEnvironment;

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [Fortress::make()->basic()->plugin(AccountPlugin::make())]);
});

function loginUser(array $attributes = [])
{
    $user = test()->createUser(['password' => Hash::make('current-password-123'), ...$attributes]);
    test()->actingAs($user);

    return $user;
}

function updatePassword(string $password = 'new-password-123', string $current = 'current-password-123'): void
{
    app(UpdatePassword::class)([
        'current_password' => $current,
        'password' => $password,
        'password_confirmation' => $password,
    ]);
}

it('changes the password given the current one', function () {
    Event::fake([PasswordChanged::class, OtherDeviceLogout::class]);
    $user = loginUser(['remember_token' => 'old-token']);

    updatePassword();

    $user = $user->fresh();
    expect(Hash::check('new-password-123', $user->password))->toBeTrue();
    expect($user->remember_token)->not->toBe('old-token');
    expect(Guardian::user()->getKey())->toBe($user->getKey());
    Event::assertDispatched(PasswordChanged::class, fn (PasswordChanged $event) => $event->user->is($user));
    Event::assertDispatched(OtherDeviceLogout::class);
});

it('refuses a wrong current password', function () {
    $user = loginUser();

    $errors = $this->validationErrorsOf(fn () => updatePassword(current: 'wrong-password'));

    expect($errors['current_password'])->toBe(['The current password is incorrect.']);
    expect(Hash::check('current-password-123', $user->fresh()->password))->toBeTrue();
});

test('the wrong current password message is translated', function () {
    expect(__('The current password is incorrect.', [], 'pt_BR'))->toBe('A senha atual está incorreta.');
});

it('refuses the current password as the new one', function () {
    loginUser();

    $errors = $this->validationErrorsOf(fn () => updatePassword('current-password-123'));

    expect($errors['password'])->toBe([__('The new password must be different from the current one.')]);
});

it('refuses a guest', function () {
    expect(fn () => updatePassword())->toThrow(PasswordChangeException::class);
});

test('wrong current passwords are rate limited', function () {
    loginUser();

    for ($i = 0; $i < AccountPlugin::get()->getUpdatePasswordFeature()->getMaxAttempts(); $i++) {
        $this->validationErrorsOf(fn () => updatePassword(current: 'wrong-password'));
    }

    $errors = $this->validationErrorsOf(fn () => updatePassword());

    // On the field of the current password, the one the wrong attempts were about.
    expect($errors['current_password'][0])->toMatch('/\\d+ seconds/');
    expect($errors)->not->toHaveKey('password');
});

it('records the security event', function () {
    Event::fake([AccountEventRecorded::class]);
    $user = loginUser();

    updatePassword();

    Event::assertDispatched(AccountEventRecorded::class, fn (AccountEventRecorded $event) => $event->user->is($user)
        && $event->type === AccountEvent::PasswordChanged);
});

test('a confirmation with a provider stands for the current password', function () {
    $user = loginUser();
    Guardian::markPasswordConfirmed(method: 'passkey');

    expect(UpdatePassword::rules()['current_password'])->toBe(['nullable', 'string']);

    app(UpdatePassword::class)(['password' => 'new-password-123', 'password_confirmation' => 'new-password-123']);

    expect(Hash::check('new-password-123', $user->fresh()->password))->toBeTrue();
});

test('a confirmation with a provider stands for one change', function () {
    loginUser();
    Guardian::markPasswordConfirmed(method: 'passkey');

    app(UpdatePassword::class)(['password' => 'new-password-123', 'password_confirmation' => 'new-password-123']);

    expect(UpdatePassword::rules()['current_password'])->toBe(['required', 'string']);
    expect(Guardian::passwordWasRecentlyConfirmed())->toBeTrue();
});

test('a confirmation with a provider stands for the current password only for a few minutes', function () {
    loginUser();
    Guardian::markPasswordConfirmed(time() - UpdatePassword::OTHER_CONFIRMATION_SECONDS - 1, 'passkey');

    expect(Guardian::passwordConfirmationMethod())->toBe('passkey');
    expect(UpdatePassword::rules()['current_password'])->toBe(['required', 'string']);
});

test('after a confirmation with a provider the limit is told under the new password', function () {
    loginUser();
    Guardian::markPasswordConfirmed(method: 'passkey');

    for ($i = 0; $i <= AccountPlugin::get()->getUpdatePasswordFeature()->getMaxAttempts(); $i++) {
        // The current one again: refused, each attempt counts.
        $errors = $this->validationErrorsOf(fn () => app(UpdatePassword::class)(['password' => 'current-password-123', 'password_confirmation' => 'current-password-123']));
    }

    expect($errors['password'][0])->toMatch('/\\d+ seconds/');
});

test('a confirmation with the password still asks for it', function () {
    loginUser();
    Guardian::markPasswordConfirmed();

    $errors = $this->validationErrorsOf(fn () => app(UpdatePassword::class)(['password' => 'new-password-123', 'password_confirmation' => 'new-password-123']));

    expect($errors)->toHaveKey('current_password');
    expect(UpdatePassword::rules()['current_password'])->toBe(['required', 'string']);
});

test('a confirmation with a provider stops counting once it expires', function () {
    loginUser();
    Guardian::markPasswordConfirmed(time() - config('auth.password_timeout', 10800) - 1, 'passkey');

    expect(Guardian::passwordConfirmationMethod())->toBeNull();
    expect(UpdatePassword::rules()['current_password'])->toBe(['required', 'string']);
});

test('a guard without a provider checks the current password against its hash', function () {
    $user = $this->createUser(['password' => Hash::make('current-password-123')]);
    Auth::extend('providerless', fn () => new ProviderlessGuard($user));
    config(['auth.guards.providerless' => ['driver' => 'providerless']]);
    Guardian::setCurrentFortress(Fortress::make()->basic('providerless')->guard('providerless')->plugin(AccountPlugin::make()));

    $errors = $this->validationErrorsOf(fn () => updatePassword(current: 'wrong-password'));
    expect($errors)->toHaveKey('current_password');

    updatePassword();

    expect(Hash::check('new-password-123', $user->fresh()->password))->toBeTrue();
    // No session guard to keep this browser remembered with the new token.
    expect(Cookie::getQueuedCookies())->toBeEmpty();
});
