<?php

namespace Datalogix\GuardianAccount\Tests\Feature\Auth;

use Datalogix\Guardian\Events\AccountEventRecorded;
use Datalogix\Guardian\Events\RevokingAccess;
use Datalogix\Guardian\Events\SigningOut;
use Datalogix\Guardian\Exceptions\PasswordConfirmationException;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Datalogix\GuardianAccount\AccountPlugin;
use Datalogix\GuardianAccount\Actions\DeleteAccount;
use Datalogix\GuardianAccount\Enums\AccountPageEvent;
use Datalogix\GuardianAccount\Events\AccountDeleted;
use Datalogix\GuardianAccount\Events\AccountDeleting;
use Datalogix\GuardianAccount\Exceptions\AccountDeletionException;
use Datalogix\GuardianAccount\Framework\Livewire\Pages\DeleteAccount as DeleteAccountPage;
use Datalogix\GuardianAccount\Tests\TestCase;
use Datalogix\GuardianPluginKit\Testing\Attributes\WithFortresses;
use Datalogix\GuardianPluginKit\Testing\Fixtures\User;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

class AccountDeletionTest extends TestCase
{
    protected function fortresses(): array
    {
        return [Fortress::make()->basic()->plugin(AccountPlugin::make(accountDeletion: true))];
    }

    protected function anonymizing(): array
    {
        return [Fortress::make()->basic()->plugin(AccountPlugin::make(accountDeletionUsing: fn (User $user) => $user->forceFill(['name' => 'Deleted user', 'email' => 'deleted-'.$user->getKey().'@example.com'])->save()))];
    }

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
    }

    protected function signedInAndConfirmed(): User
    {
        $user = $this->createUser(['email' => 'me@example.com', 'remember_token' => 'token']);
        $this->actingAs($user);
        Guardian::markPasswordConfirmed();

        return $user;
    }

    public function test_typing_the_login_deletes_the_account_signs_out_and_forgets_it(): void
    {
        Event::fake([AccountDeleting::class, AccountDeleted::class, AccountEventRecorded::class]);
        $user = $this->signedInAndConfirmed();

        app(DeleteAccount::class)($user, ['confirmation' => 'ME@example.com']);

        $this->assertNull(User::find($user->getKey()));
        $this->assertGuest();
        Event::assertDispatched(AccountDeleting::class);
        Event::assertDispatched(AccountDeleted::class, fn (AccountDeleted $event) => $event->user->is($user));
        Event::assertDispatched(AccountEventRecorded::class, fn (AccountEventRecorded $event) => $event->event === AccountPageEvent::AccountDeleted && $event->mailTo === 'me@example.com');
    }

    public function test_a_user_without_an_e_mail_still_gets_the_event_dispatched(): void
    {
        Event::fake([AccountEventRecorded::class]);
        $user = $this->createUser(['email' => '', 'username' => 'jane']);
        $this->actingAs($user);
        Guardian::markPasswordConfirmed();

        app(DeleteAccount::class)($user, ['confirmation' => '']);

        // Whoever tells the user, by e-mail or another way, listens to it.
        Event::assertDispatched(AccountEventRecorded::class, fn ($event) => $event->event === AccountPageEvent::AccountDeleted && $event->mailTo === null);
    }

    public function test_signing_out_first_does_not_bring_the_user_back(): void
    {
        $user = $this->signedInAndConfirmed();

        app(DeleteAccount::class)($user, ['confirmation' => 'me@example.com']);

        $this->assertSame(0, User::query()->whereKey($user->getKey())->count());
    }

    public function test_a_deletion_that_fails_keeps_the_user_signed_in(): void
    {
        AccountPlugin::get()->configure(accountDeletionUsing: fn () => throw new \RuntimeException('Kept by the application.'));
        $user = $this->signedInAndConfirmed();

        try {
            app(DeleteAccount::class)($user, ['confirmation' => 'me@example.com']);
        } catch (\RuntimeException) {
        }

        $this->assertNotNull(User::find($user->getKey()));
        $this->assertAuthenticatedAs($user);
    }

    public function test_what_a_listener_deleted_comes_back_when_the_deletion_fails(): void
    {
        AccountPlugin::get()->configure(accountDeletionUsing: fn () => throw new \RuntimeException('Kept by the application.'));
        $user = $this->signedInAndConfirmed();
        $other = $this->createUser();
        Event::listen(AccountDeleting::class, fn () => $other->delete());

        try {
            app(DeleteAccount::class)($user, ['confirmation' => 'me@example.com']);
        } catch (\RuntimeException) {
        }

        $this->assertNotNull(User::find($other->getKey()));
    }

    public function test_something_else_typed_deletes_nothing(): void
    {
        $user = $this->signedInAndConfirmed();

        $this->expectException(AccountDeletionException::class);

        try {
            app(DeleteAccount::class)($user, ['confirmation' => 'someone@example.com']);
        } finally {
            $this->assertNotNull(User::find($user->getKey()));
            $this->assertAuthenticatedAs($user);
        }
    }

    public function test_it_needs_the_password_confirmed_first(): void
    {
        $user = $this->createUser();
        $this->actingAs($user);

        $this->expectException(PasswordConfirmationException::class);

        app(DeleteAccount::class)($user, ['confirmation' => $user->email]);
    }

    #[WithFortresses('anonymizing')]
    public function test_the_fortress_chooses_how_to_delete(): void
    {
        $user = $this->signedInAndConfirmed();

        app(DeleteAccount::class)($user, ['confirmation' => 'me@example.com']);

        $this->assertSame('Deleted user', User::find($user->getKey())->name);
    }

    #[WithFortresses('anonymizing')]
    public function test_an_anonymized_user_is_no_longer_remembered_by_other_browsers(): void
    {
        $user = $this->signedInAndConfirmed();

        app(DeleteAccount::class)($user, ['confirmation' => 'me@example.com']);

        $this->assertNull(User::find($user->getKey())->remember_token);
    }

    #[WithFortresses('anonymizing')]
    public function test_the_other_browsers_of_an_anonymized_user_are_signed_out(): void
    {
        $user = $this->signedInAndConfirmed();
        $hash = $user->password;

        app(DeleteAccount::class)($user, ['confirmation' => 'me@example.com']);

        // AuthenticateSession signs out a session whose password hash changed.
        $this->assertNotSame($hash, User::find($user->getKey())->password);
    }

    #[WithFortresses('anonymizing')]
    public function test_every_session_of_an_anonymized_user_is_revoked_this_one_too(): void
    {
        $revoked = [];
        Event::listen(RevokingAccess::class, function (RevokingAccess $event) use (&$revoked) {
            $revoked[] = [$event->user->getKey(), $event->everywhere];
        });
        $user = $this->signedInAndConfirmed();

        app(DeleteAccount::class)($user, ['confirmation' => 'me@example.com']);

        $this->assertSame([[$user->getKey(), true]], $revoked);
    }

    public function test_a_deleted_user_revokes_nothing_left(): void
    {
        Event::fake([RevokingAccess::class]);
        $user = $this->signedInAndConfirmed();

        app(DeleteAccount::class)($user, ['confirmation' => 'me@example.com']);

        Event::assertNotDispatched(RevokingAccess::class);
    }

    public function test_the_session_of_this_browser_is_ended_like_on_signing_out(): void
    {
        Event::fake([SigningOut::class]);
        $user = $this->signedInAndConfirmed();

        app(DeleteAccount::class)($user, ['confirmation' => 'me@example.com']);

        Event::assertDispatched(SigningOut::class, fn (SigningOut $event) => $event->user->is($user));
        $this->assertGuest();
    }

    public function test_the_livewire_page_deletes_and_sends_to_the_login(): void
    {
        $user = $this->signedInAndConfirmed();

        Livewire::test(DeleteAccountPage::class)
            ->set('confirmation', 'me@example.com')
            ->call('submit')
            ->assertRedirect(url('/login'));

        $this->assertNull(User::find($user->getKey()));
    }

    public function test_the_livewire_page_sends_to_the_password_confirmation(): void
    {
        $this->actingAs($this->createUser());

        Livewire::test(DeleteAccountPage::class)
            ->set('confirmation', 'whatever')
            ->call('submit')
            ->assertRedirect(url('/confirm-password'));
    }
}
