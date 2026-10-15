<?php

namespace Datalogix\GuardianAccount\Tests\Feature\Auth;

use Datalogix\Guardian\Events\ForgettingUserData;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Datalogix\GuardianAccount\AccountPlugin;
use Datalogix\GuardianAccount\Actions\DeleteAccount;
use Datalogix\GuardianAccount\Tests\TestCase;
use Datalogix\GuardianPluginKit\Testing\Fixtures\User;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;

class AccountDeletionForgettingTest extends TestCase
{
    protected function fortresses(): array
    {
        return [Fortress::make()->basic()->plugin(AccountPlugin::make(accountDeletionUsing: fn (User $user) => $user->forceFill(['name' => 'Deleted user', 'email' => 'deleted-'.$user->getKey().'@example.com'])->save()))];
    }

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
    }

    protected function anonymized(): void
    {
        $user = $this->createUser(['email' => 'me@example.com']);
        $this->actingAs($user);
        Guardian::markPasswordConfirmed();
        Event::fake([ForgettingUserData::class]);

        app(DeleteAccount::class)($user, ['confirmation' => 'me@example.com']);
    }

    public function test_an_anonymized_user_is_forgotten_too(): void
    {
        $this->anonymized();

        Event::assertDispatched(ForgettingUserData::class, fn (ForgettingUserData $event) => $event->user->email === 'deleted-'.$event->user->getKey().'@example.com' && ! $event->secretsOnly);
    }

    public function test_nothing_is_forgotten_when_forgetting_deleted_users_is_off(): void
    {
        config(['guardian.forget_deleted_users' => false]);

        $this->anonymized();

        Event::assertNotDispatched(ForgettingUserData::class);
    }
}
