<?php

namespace Datalogix\GuardianAccount\Tests\Feature\Auth;

use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Datalogix\GuardianAccount\AccountPlugin;

use function Orchestra\Testbench\Pest\defineEnvironment;

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [Fortress::make()->basic()->plugin(AccountPlugin::make())]);
});

test('the account page is off by default', function () {
    expect(AccountPlugin::get()->getAccountUrl())->toBeNull();
    expect(AccountPlugin::for(Guardian::getDefaultFortress())->getAccountFeature()->isEnabled())->toBeFalse();
});

test('the password update is on by default', function () {
    expect(AccountPlugin::get()->getUpdatePasswordFeature()->isEnabled())->toBeTrue();
    expect(array_column(Guardian::getAuthenticatedPages(), 'page'))->toBe(['update-password']);
    expect(AccountPlugin::get()->getUpdatePasswordUrl())->toBe(url('/account/password'));
});

test('without the account page there is nowhere to go back', function () {
    $this->actingAs($this->createUser());

    $this->get('/account/password')->assertOk()->assertDontSee('back to account');
});
