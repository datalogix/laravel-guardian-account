<?php

namespace Datalogix\GuardianAccount\Tests\Feature\Auth;

use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Datalogix\GuardianAccount\AccountPlugin;

use function Orchestra\Testbench\Pest\defineEnvironment;

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [Fortress::make()->basic()->plugin(AccountPlugin::make(updatePassword: false, updatePasswordRouteSlug: 'password'))]);
});

test('the password update is turned off', function () {
    expect(AccountPlugin::get()->getUpdatePasswordFeature()->isEnabled())->toBeFalse();
    expect(Guardian::getAuthenticatedPages())->toBe([]);
    $this->actingAs($this->createUser())->get('/account/password')->assertNotFound();
});
