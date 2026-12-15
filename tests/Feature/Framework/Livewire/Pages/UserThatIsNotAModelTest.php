<?php

namespace Datalogix\GuardianAccount\Tests\Feature\Framework\Livewire\Pages;

use Datalogix\Guardian\Fortress;
use Datalogix\GuardianAccount\AccountPlugin;
use Datalogix\GuardianAccount\Framework\Livewire\Pages\ChangeEmail;
use Datalogix\GuardianAccount\Framework\Livewire\Pages\Profile;
use Illuminate\Auth\GenericUser;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

use function Orchestra\Testbench\Pest\defineEnvironment;

pest()->group('livewire');

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [Fortress::make()->basic()->plugin(AccountPlugin::make(profile: true, changeEmail: true))]);
});

// A user from a provider other than Eloquent: the pages have no model to read nor to save.
beforeEach(function () {
    $this->actingAs(new GenericUser(['id' => 1, 'name' => 'Jane', 'email' => 'jane@example.com']));
});

test('the profile shows and saves nothing', function () {
    Livewire::test(Profile::class)
        ->assertSet('name', '')
        ->set('name', 'Another name')
        ->call('submit')
        ->assertHasNoErrors()
        ->assertNoRedirect();
});

test('the e-mail change sends nothing', function () {
    Notification::fake();

    Livewire::test(ChangeEmail::class)
        ->set('email', 'new@example.com')
        ->call('submit')
        ->assertHasNoErrors()
        ->assertNoRedirect();

    Notification::assertNothingSent();
});
