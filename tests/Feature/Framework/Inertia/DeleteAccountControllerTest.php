<?php

namespace Datalogix\GuardianAccount\Tests\Feature\Framework\Inertia;

use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Datalogix\GuardianAccount\AccountPlugin;
use Datalogix\GuardianPluginKit\Testing\Fixtures\User;
use Illuminate\Support\Facades\Notification;
use PHPUnit\Framework\Attributes\Group;

#[Group('inertia')]
class DeleteAccountControllerTest extends InertiaTestCase
{
    protected function fortresses(): array
    {
        return [Fortress::make()->inertia()->basic()->plugin(AccountPlugin::make(accountDeletion: true))->default()];
    }

    public function test_it_renders_the_page(): void
    {
        $this->actingAs($this->createUser(['email' => 'me@example.com']));

        $this->assertPage($this->inertiaGet('/account/delete'), 'Guardian/DeleteAccount', [
            'confirmationValue' => 'me@example.com',
            'endpoints.submit' => url('/account/delete'),
        ]);
    }

    public function test_submit_deletes_the_account(): void
    {
        Notification::fake();
        $user = $this->createUser(['email' => 'me@example.com']);
        $this->actingAs($user);
        Guardian::markPasswordConfirmed();

        $this->inertiaPost('/account/delete', ['confirmation' => 'me@example.com'])->assertRedirect(url('/login'));

        $this->assertNull(User::find($user->getKey()));
        $this->assertGuest();
    }
}
