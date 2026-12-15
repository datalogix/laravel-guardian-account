<?php

namespace Datalogix\GuardianAccount\Tests\Feature\Auth;

use Datalogix\Guardian\Fortress;
use Datalogix\GuardianAccount\AccountPlugin;
use Datalogix\GuardianAccount\Actions\UpdateProfile;
use Datalogix\GuardianAccount\Tests\Concerns\MigratesProfileColumns;
use Datalogix\GuardianAccount\Tests\Concerns\UpdatesProfile;

use function Orchestra\Testbench\Pest\defineEnvironment;

uses(MigratesProfileColumns::class, UpdatesProfile::class);

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [Fortress::make()->basic()->plugin(AccountPlugin::make(profile: true))]);
});

test('without languages or time zones only the name is saved', function () {
    $user = $this->createUser();
    $this->actingAs($user);

    $this->updateProfile(['name' => 'Jane', 'locale' => 'pt_BR', 'timezone' => 'America/Sao_Paulo']);

    expect($user->fresh()->name)->toBe('Jane');
    expect($user->fresh()->locale)->toBeNull();
    expect($user->fresh()->timezone)->toBeNull();
    expect(array_keys(UpdateProfile::rules()))->toBe(['name']);
    expect(AccountPlugin::get()->usesProfileColumns())->toBeFalse();
});
