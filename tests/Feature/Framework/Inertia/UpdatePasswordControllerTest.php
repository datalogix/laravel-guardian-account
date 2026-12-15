<?php

namespace Datalogix\GuardianAccount\Tests\Feature\Framework\Inertia;

use Datalogix\Guardian\Fortress;
use Datalogix\GuardianAccount\AccountPlugin;
use Illuminate\Support\Facades\Hash;

use function Orchestra\Testbench\Pest\defineEnvironment;

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [Fortress::make()->inertia()->basic()->plugin(AccountPlugin::make())->default()]);
});

it('renders the page', function () {
    $this->actingAs($this->createUser());

    $this->assertInertiaPage($this->inertiaGet('/account/password'), 'Guardian/UpdatePassword', [
        'requiresCurrentPassword' => true,
        'endpoints.submit' => url('/account/password'),
    ]);
});

test('guests are sent to the login', function () {
    $this->inertiaGet('/account/password')->assertRedirect(url('/login'));
});

test('submit changes the password and stays on the page', function () {
    $user = $this->createUser(['password' => Hash::make('current-password-123')]);

    $this->actingAs($user)->from('/account/password')->inertiaPost('/account/password', [
        'current_password' => 'current-password-123',
        'password' => 'new-password-123',
        'password_confirmation' => 'new-password-123',
    ])->assertRedirect(url('/account/password'))->assertSessionHas('status');

    expect(Hash::check('new-password-123', $user->fresh()->password))->toBeTrue();
    $this->assertAuthenticatedAs($user);
});

test('submit validates the current password', function () {
    $this->actingAs($this->createUser(['password' => Hash::make('current-password-123')]));

    $this->inertiaPost('/account/password', [
        'current_password' => 'wrong',
        'password' => 'new-password-123',
        'password_confirmation' => 'new-password-123',
    ])->assertSessionHasErrors('current_password');
});
