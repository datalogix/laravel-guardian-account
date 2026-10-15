<?php

namespace Datalogix\GuardianAccount\Tests\Feature\Framework\Inertia;

use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Datalogix\GuardianAccount\AccountPlugin;
use Datalogix\GuardianAccount\Notifications\EmailChangeNotification;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;
use PHPUnit\Framework\Attributes\Group;

#[Group('inertia')]
class ChangeEmailControllerTest extends InertiaTestCase
{
    protected function fortresses(): array
    {
        return [Fortress::make()->inertia()->product()->plugin(AccountPlugin::make(emailChange: true))->default()];
    }

    public function test_it_renders_the_page(): void
    {
        $this->actingAs($this->createUser(['email' => 'me@example.com']));

        $this->assertPage($this->inertiaGet('/account/email'), 'Guardian/ChangeEmail', [
            'currentEmail' => 'me@example.com',
            'endpoints.submit' => url('/account/email'),
        ]);
    }

    public function test_submit_sends_the_link(): void
    {
        Notification::fake();
        $this->actingAs($this->createUser());
        Guardian::markPasswordConfirmed();

        $this->from('/account/email')->inertiaPost('/account/email', ['email' => 'new@example.com'])
            ->assertRedirect(url('/account/email'))
            ->assertSessionHas('status');

        Notification::assertSentTo(new AnonymousNotifiable, EmailChangeNotification::class);
    }

    public function test_submit_asks_for_the_password_first(): void
    {
        $this->actingAs($this->createUser());

        $this->inertiaPost('/account/email', ['email' => 'new@example.com'])->assertRedirect(url('/confirm-password'));
    }
}
