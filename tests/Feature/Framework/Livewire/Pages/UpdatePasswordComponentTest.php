<?php

namespace Datalogix\GuardianAccount\Tests\Feature\Framework\Livewire\Pages;

use Datalogix\Guardian\Fortress;
use Datalogix\GuardianAccount\AccountPlugin;
use Datalogix\GuardianAccount\Framework\Livewire\Pages\UpdatePassword;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;

use function Orchestra\Testbench\Pest\defineEnvironment;

pest()->group('livewire');

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [Fortress::make()->basic()->plugin(AccountPlugin::make())]);
});

test('the page is for logged in users', function () {
    $this->get('/account/password')->assertRedirect(url('/login'));

    $this->actingAs($this->createUser())->get('/account/password')->assertOk();
});

test('submit changes the password and forgets every field', function () {
    $user = $this->createUser(['password' => Hash::make('current-password-123')]);
    $this->actingAs($user);

    Livewire::test(UpdatePassword::class)
        ->set('current_password', 'current-password-123')
        ->set('password', 'new-password-123')
        ->set('password_confirmation', 'new-password-123')
        ->call('submit')
        ->assertHasNoErrors()
        ->assertNoRedirect()
        ->assertSet('current_password', '')
        ->assertSet('password', '')
        ->assertSet('password_confirmation', '');

    expect(Hash::check('new-password-123', $user->fresh()->password))->toBeTrue();
});

test('submit shows a wrong current password', function () {
    $this->actingAs($this->createUser(['password' => Hash::make('current-password-123')]));

    Livewire::test(UpdatePassword::class)
        ->set('current_password', 'wrong')
        ->set('password', 'new-password-123')
        ->set('password_confirmation', 'new-password-123')
        ->call('submit')
        ->assertHasErrors('current_password');
});
