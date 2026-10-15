<?php

namespace Datalogix\GuardianAccount\Tests\Feature\Auth;

use Datalogix\Guardian\Actions\ForgotPassword;
use Datalogix\Guardian\Events\AccountEventRecorded;
use Datalogix\Guardian\Exceptions\PasswordConfirmationException;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Datalogix\GuardianAccount\AccountPlugin;
use Datalogix\GuardianAccount\Actions\RequestEmailChange;
use Datalogix\GuardianAccount\Enums\AccountPageEvent;
use Datalogix\GuardianAccount\Events\EmailChanged;
use Datalogix\GuardianAccount\Exceptions\EmailChangeException;
use Datalogix\GuardianAccount\Framework\Livewire\Pages\ChangeEmail;
use Datalogix\GuardianAccount\Notifications\EmailChangeNotification;
use Datalogix\GuardianAccount\Tests\TestCase;
use Datalogix\GuardianPluginKit\Testing\Fixtures\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use PDOException;

class EmailChangeTest extends TestCase
{
    protected function fortresses(): array
    {
        return [Fortress::make()->product()->plugin(AccountPlugin::make(emailChange: true))->default()];
    }

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
    }

    protected function signedInAndConfirmed()
    {
        $user = $this->createUser(['email' => 'old@example.com', 'email_verified_at' => now()]);
        $this->actingAs($user);
        Guardian::markPasswordConfirmed();

        return $user;
    }

    protected function linkSentTo(string $email): string
    {
        $url = null;

        Notification::assertSentTo(
            new AnonymousNotifiable,
            EmailChangeNotification::class,
            function (EmailChangeNotification $notification, array $channels, AnonymousNotifiable $notifiable) use ($email, &$url) {
                $url = $notification->url;

                return $notifiable->routes['mail'] === $email;
            },
        );

        return $url;
    }

    public function test_asking_sends_a_link_to_the_new_address_and_changes_nothing_yet(): void
    {
        $user = $this->signedInAndConfirmed();

        app(RequestEmailChange::class)($user, ['email' => 'New@Example.com']);

        $this->assertNotNull($this->linkSentTo('new@example.com'));
        $this->assertSame('old@example.com', $user->fresh()->email);
    }

    public function test_opening_the_link_changes_the_email_and_tells_the_old_address(): void
    {
        Event::fake([EmailChanged::class, AccountEventRecorded::class]);
        $user = $this->signedInAndConfirmed();
        app(RequestEmailChange::class)($user, ['email' => 'new@example.com']);

        $this->get($this->linkSentTo('new@example.com'))->assertRedirect(url('/account/email'));

        $this->assertSame('new@example.com', $user->fresh()->email);
        $this->assertNotNull($user->fresh()->email_verified_at);
        Event::assertDispatched(EmailChanged::class, fn (EmailChanged $event) => $event->previousEmail === 'old@example.com');
        Event::assertDispatched(AccountEventRecorded::class, fn (AccountEventRecorded $event) => $event->user->is($user)
            && $event->event === AccountPageEvent::EmailChanged
            && $event->details['previous_email'] === 'old@example.com'
            && $event->mailTo === 'old@example.com'
            && $event->tellUser);
    }

    public function test_a_first_address_is_recorded_without_telling_the_user(): void
    {
        Event::fake([AccountEventRecorded::class]);
        $user = $this->createUser(['email' => '']);
        $this->actingAs($user);
        Guardian::markPasswordConfirmed();
        app(RequestEmailChange::class)($user, ['email' => 'first@example.com']);

        $this->get($this->linkSentTo('first@example.com'));

        Event::assertDispatched(AccountEventRecorded::class, fn (AccountEventRecorded $event) => $event->event === AccountPageEvent::EmailChanged
            && $event->user->is($user)
            && ! $event->tellUser);
    }

    public function test_the_link_needs_the_password_confirmed_first(): void
    {
        $user = $this->createUser();
        $this->actingAs($user);

        $this->expectException(PasswordConfirmationException::class);

        app(RequestEmailChange::class)($user, ['email' => 'new@example.com']);
    }

    public function test_the_current_email_is_refused(): void
    {
        $user = $this->signedInAndConfirmed();

        $this->expectException(EmailChangeException::class);

        app(RequestEmailChange::class)($user, ['email' => 'OLD@example.com']);
    }

    public function test_a_tampered_link_changes_nothing(): void
    {
        $user = $this->signedInAndConfirmed();
        app(RequestEmailChange::class)($user, ['email' => 'new@example.com']);

        $this->get($this->linkSentTo('new@example.com').'x')->assertForbidden();

        $this->assertSame('old@example.com', $user->fresh()->email);
    }

    public function test_the_link_of_another_user_changes_nothing(): void
    {
        $user = $this->signedInAndConfirmed();
        app(RequestEmailChange::class)($user, ['email' => 'new@example.com']);
        $link = $this->linkSentTo('new@example.com');

        $other = $this->createUser(['email' => 'other@example.com']);
        $this->actingAs($other);

        $this->get($link)->assertRedirect(url('/account/email'))->assertSessionHasErrors('email');

        $this->assertSame('other@example.com', $other->fresh()->email);
        $this->assertSame('old@example.com', $user->fresh()->email);
    }

    public function test_a_link_dies_once_the_email_changed(): void
    {
        $user = $this->signedInAndConfirmed();
        app(RequestEmailChange::class)($user, ['email' => 'first@example.com']);
        $first = $this->linkSentTo('first@example.com');
        app(RequestEmailChange::class)($user, ['email' => 'second@example.com']);
        $second = $this->linkSentTo('second@example.com');

        $this->get($second);
        $this->get($first)->assertSessionHasErrors('email');

        $this->assertSame('second@example.com', $user->fresh()->email);
    }

    public function test_an_address_taken_meanwhile_is_refused(): void
    {
        $user = $this->signedInAndConfirmed();
        app(RequestEmailChange::class)($user, ['email' => 'new@example.com']);
        $this->createUser(['email' => 'new@example.com']);

        $this->get($this->linkSentTo('new@example.com'))->assertSessionHasErrors('email');

        $this->assertSame('old@example.com', $user->fresh()->email);
    }

    public function test_an_address_taken_while_saving_is_refused(): void
    {
        $user = $this->signedInAndConfirmed();
        app(RequestEmailChange::class)($user, ['email' => 'new@example.com']);
        // Taken after the check: only the unique index of the column sees it.
        User::updating(fn () => throw new UniqueConstraintViolationException(
            'sqlite', 'update "users" ...', [], new PDOException('UNIQUE constraint failed: users.email', 23000),
        ));

        $this->get($this->linkSentTo('new@example.com'))->assertSessionHasErrors('email');

        $this->assertSame('old@example.com', $user->fresh()->email);
    }

    public function test_an_address_of_another_account_counts_against_the_limit(): void
    {
        $user = $this->signedInAndConfirmed();
        $this->createUser(['email' => 'taken@example.com']);

        for ($i = 0; $i < AccountPlugin::get()->getEmailChangeFeature()->getMaxAttempts(); $i++) {
            try {
                app(RequestEmailChange::class)($user, ['email' => 'taken@example.com']);
            } catch (EmailChangeException $exception) {
                $this->assertSame(EmailChangeException::emailTaken()->getMessage(), $exception->getMessage());
            }
        }

        $this->expectRateLimitedBy(EmailChangeException::class);

        app(RequestEmailChange::class)($user, ['email' => 'taken@example.com']);
    }

    public function test_one_address_cannot_ask_on_and_on_from_many_accounts(): void
    {
        $maxAttempts = AccountPlugin::get()->getEmailChangeFeature()->getMaxAttempts();

        for ($i = 0; $i < $maxAttempts * ForgotPassword::IP_ATTEMPTS_MULTIPLIER; $i++) {
            $user = $this->createUser(['email' => "owner{$i}@example.com"]);
            $this->actingAs($user);
            Guardian::markPasswordConfirmed();

            app(RequestEmailChange::class)($user, ['email' => "new{$i}@example.com"]);
        }

        $this->expectRateLimitedBy(EmailChangeException::class);

        app(RequestEmailChange::class)($user, ['email' => 'one-more@example.com']);
    }

    public function test_asking_is_rate_limited(): void
    {
        $user = $this->signedInAndConfirmed();

        for ($i = 0; $i < AccountPlugin::get()->getEmailChangeFeature()->getMaxAttempts(); $i++) {
            app(RequestEmailChange::class)($user, ['email' => "new{$i}@example.com"]);
        }

        $this->expectRateLimitedBy(EmailChangeException::class);

        app(RequestEmailChange::class)($user, ['email' => 'one-more@example.com']);
    }

    public function test_the_livewire_page_sends_the_link(): void
    {
        $this->signedInAndConfirmed();

        Livewire::test(ChangeEmail::class)
            ->set('email', 'new@example.com')
            ->call('submit')
            ->assertHasNoErrors()
            ->assertSet('email', '');

        $this->assertNotNull($this->linkSentTo('new@example.com'));
    }

    public function test_the_livewire_page_sends_to_the_password_confirmation(): void
    {
        $this->actingAs($this->createUser());

        Livewire::test(ChangeEmail::class)
            ->set('email', 'new@example.com')
            ->call('submit')
            ->assertRedirect(url('/confirm-password'));
    }

    public function test_the_livewire_page_refuses_an_email_of_another_account(): void
    {
        $this->signedInAndConfirmed();
        $this->createUser(['email' => 'taken@example.com']);

        Livewire::test(ChangeEmail::class)
            ->set('email', 'taken@example.com')
            ->call('submit')
            ->assertHasErrors('email');
    }

    public function test_an_address_never_verified_can_be_changed(): void
    {
        $this->actingAs($this->createUser(['email' => 'typo@exmaple.com', 'email_verified_at' => null]));

        $this->get('/account/email')->assertOk();
    }

    public function test_the_mail_carries_the_link_and_when_it_expires(): void
    {
        $mail = (new EmailChangeNotification('https://example.com/account/email/verify?signature=x', 45))->toMail(new AnonymousNotifiable);

        $this->assertSame(__('Confirm your new e-mail address'), $mail->subject);
        $this->assertSame('https://example.com/account/email/verify?signature=x', $mail->actionUrl);
        $this->assertContains(__('This link expires in :count minutes.', ['count' => 45]), $mail->outroLines);
    }
}
