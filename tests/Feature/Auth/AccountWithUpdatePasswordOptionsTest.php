<?php

namespace Datalogix\GuardianAccount\Tests\Feature\Auth;

use Datalogix\Guardian\Fortress;
use Datalogix\GuardianAccount\AccountPlugin;

use function Orchestra\Testbench\Pest\defineEnvironment;

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [Fortress::make()->basic()->plugin(AccountPlugin::make(updatePasswordRouteSlug: 'security/password', updatePasswordMaxAttempts: 3, updatePasswordAliases: ['password']))]);
});

test('the options of the password update configure it', function () {
    expect(AccountPlugin::get()->getUpdatePasswordUrl())->toBe(url('/security/password'));
    expect(AccountPlugin::get()->getUpdatePasswordFeature()->getMaxAttempts())->toBe(3);
    $this->get('/password')->assertRedirect('/security/password');
});
