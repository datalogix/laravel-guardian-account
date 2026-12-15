<?php

namespace Datalogix\GuardianAccount\Tests\Feature\Framework\Inertia;

use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Datalogix\GuardianAccount\AccountPlugin;
use Datalogix\GuardianAccount\Framework\Inertia\Controllers\ChangeEmailController;
use Datalogix\GuardianAccount\Notifications\EmailChangeNotification;
use Illuminate\Http\Request;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;

use function Orchestra\Testbench\Pest\defineEnvironment;

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [Fortress::make()->inertia()->product()->plugin(AccountPlugin::make(changeEmail: true))->default()]);
});

it('renders the page', function () {
    $this->actingAs($this->createUser(['email' => 'me@example.com']));
    Guardian::markPasswordConfirmed();

    $this->assertInertiaPage($this->inertiaGet('/account/email'), 'Guardian/ChangeEmail', [
        'currentEmail' => 'me@example.com',
        'endpoints.submit' => url('/account/email'),
    ]);
});

test('submit sends the link', function () {
    Notification::fake();
    $this->actingAs($this->createUser());
    Guardian::markPasswordConfirmed();

    $this->from('/account/email')->inertiaPost('/account/email', ['email' => 'new@example.com'])
        ->assertRedirect(url('/account/email'))
        ->assertSessionHas('status');

    Notification::assertSentTo(new AnonymousNotifiable, EmailChangeNotification::class);
});

test('submit asks for the password first', function () {
    $this->actingAs($this->createUser());

    $this->inertiaPost('/account/email', ['email' => 'new@example.com'])->assertRedirect(url('/confirm-password'));
});

test('submit asks for the password again once it expired meanwhile', function () {
    $this->actingAs($this->createUser());

    $response = app(ChangeEmailController::class)->submit(Request::create('/account/email', 'POST', ['email' => 'new@example.com']));

    expect($response->getTargetUrl())->toBe(url('/confirm-password'));
    expect(session('url.intended'))->toBe(url('/account/email'));
});
