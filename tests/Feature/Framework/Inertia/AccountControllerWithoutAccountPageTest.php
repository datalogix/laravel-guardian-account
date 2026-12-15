<?php

namespace Datalogix\GuardianAccount\Tests\Feature\Framework\Inertia;

use Datalogix\Guardian\Fortress;
use Datalogix\GuardianAccount\AccountPlugin;

use function Orchestra\Testbench\Pest\defineEnvironment;

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [Fortress::make()->inertia()->basic()->plugin(AccountPlugin::make())->default()]);
});

test('without the account page there is nowhere to go back', function () {
    $this->actingAs($this->createUser());

    $this->assertInertiaPage($this->inertiaGet('/account/password'), 'Guardian/UpdatePassword', ['accountUrl' => null]);
});
