<?php

namespace Datalogix\GuardianAccount\Tests\Feature\Framework\Inertia;

use Datalogix\Guardian\Fortress;
use Datalogix\GuardianAccount\AccountPlugin;

use function Orchestra\Testbench\Pest\defineEnvironment;

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [Fortress::make()->inertia()->basic()->plugin(AccountPlugin::make(account: true))->default()]);
});

it('renders the links', function () {
    $this->actingAs($this->createUser());

    $this->assertInertiaPage($this->inertiaGet('/account'), 'Guardian/Account', [
        'links.0.page' => 'update-password',
        'links.0.url' => url('/account/password'),
    ]);
});

test('a listed page links back to the account', function () {
    $this->actingAs($this->createUser());

    $response = $this->inertiaGet('/account/password');

    $this->assertInertiaPage($response, 'Guardian/UpdatePassword', ['accountUrl' => url('/account')]);
    expect($response->json('props.slots')['update-password.top'])->toBe(['BackToAccount']);
});

test('the account page does not link back to itself', function () {
    $this->actingAs($this->createUser());

    $this->assertInertiaPage($this->inertiaGet('/account'), 'Guardian/Account', ['accountUrl' => null]);
});

test('a page that is not listed does not link back', function () {
    $this->actingAs($this->createUser());

    $this->assertInertiaPage($this->inertiaGet('/confirm-password'), 'Guardian/ConfirmPassword', ['accountUrl' => null]);
});
