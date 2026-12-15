<?php

namespace Datalogix\GuardianAccount\Tests\Feature\Auth;

use Datalogix\Guardian\Events\CollectingUserData;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Datalogix\GuardianAccount\AccountPlugin;
use Datalogix\GuardianAccount\Tests\Concerns\MigratesProfileColumns;

use function Orchestra\Testbench\Pest\defineEnvironment;

uses(MigratesProfileColumns::class);

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [Fortress::make()->basic()->plugin(AccountPlugin::make())]);
});

test('the profile is off by default', function () {
    expect(AccountPlugin::get()->getProfileFeature()->isEnabled())->toBeFalse();
    expect(array_column(Guardian::getAuthenticatedPages(), 'page'))->not->toContain('profile');
    expect(AccountPlugin::get()->usesProfileColumns())->toBeFalse();
});

test('the data export gets no profile without the page', function () {
    event($collecting = new CollectingUserData(Guardian::getDefaultFortress(), $this->createUser()));

    expect($collecting->sections())->not->toHaveKey('profile');
});
