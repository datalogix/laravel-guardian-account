<?php

namespace Datalogix\GuardianAccount\Tests\Tallkit;

use Datalogix\Guardian\Fortress;
use Datalogix\GuardianAccount\AccountPlugin;
use Datalogix\GuardianAccount\Tests\Concerns\LogsInVerifiedUser;
use Datalogix\GuardianAccount\Tests\Concerns\MigratesProfileColumns;
use Illuminate\Support\Facades\Notification;

use function Orchestra\Testbench\Pest\defineEnvironment;

pest()->group('livewire');

uses(MigratesProfileColumns::class, LogsInVerifiedUser::class);

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [Fortress::make()->product()->default()->emailVerification(isRequired: false)->plugin(AccountPlugin::make(profile: true))]);
});

beforeEach(function () {
    Notification::fake();
});

test('profile leaves out what the plugin does not ask', function () {
    $this->loginVerifiedUser();

    $this->get('/account/profile')->assertOk()
        ->assertSee('name="name"', false)
        ->assertDontSee('name="locale"', false)
        ->assertDontSee('name="timezone"', false)
        ->assertDontSee('name="avatar"', false);
});
