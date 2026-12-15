<?php

namespace Datalogix\GuardianAccount\Tests\Feature\Auth;

use Datalogix\Guardian\Actions\ForgotPassword;
use Datalogix\Guardian\Events\AccountEventRecorded;
use Datalogix\Guardian\Exceptions\PasswordConfirmationException;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Testing\Fixtures\User;
use Datalogix\GuardianAccount\AccountPlugin;
use Datalogix\GuardianAccount\Actions\ConfirmEmailChange;
use Datalogix\GuardianAccount\Actions\RequestEmailChange;
use Datalogix\GuardianAccount\Enums\AccountPageEvent;
use Datalogix\GuardianAccount\Events\EmailChanged;
use Datalogix\GuardianAccount\Exceptions\ChangeEmailException;
use Datalogix\GuardianAccount\Framework\Livewire\Pages\ChangeEmail;
use Datalogix\GuardianAccount\Notifications\EmailChangeNotification;
use Datalogix\GuardianAccount\Tests\Concerns\MigratesProfileColumns;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use PDOException;

use function Orchestra\Testbench\Pest\defineEnvironment;

uses(MigratesProfileColumns::class);

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [Fortress::make()->product()->plugin(AccountPlugin::make(changeEmail: true))->default()]);
});

beforeEach(function () {
    Notification::fake();
});

function loggedInAndConfirmed()
{
    $user = test()->createUser(['email' => 'old@example.com', 'email_verified_at' => now()]);
    test()->actingAs($user);
    Guardian::markPasswordConfirmed();

    return $user;
}

function linkSentTo(string $email): string
{
    $url = null;

    Notification::assertSentTo(
        new AnonymousNotifiable,
        EmailChangeNotification::class,
        function (EmailChangeNotification $notification, array $channels, AnonymousNotifiable $notifiable) use ($email, &$url): bool {
            $url = $notification->url;

            return $notifiable->routes['mail'] === $email;
        },
    );

    return $url;
}

test('asking sends a link to the new address and changes nothing yet', function () {
    $user = loggedInAndConfirmed();

    app(RequestEmailChange::class)($user, ['email' => 'New@Example.com']);

    expect(linkSentTo('new@example.com'))->not->toBeNull();
    expect($user->fresh()->email)->toBe('old@example.com');
});

test('opening the link changes the email and tells the old address', function () {
    Event::fake([EmailChanged::class, AccountEventRecorded::class]);
    $user = loggedInAndConfirmed();
    app(RequestEmailChange::class)($user, ['email' => 'new@example.com']);

    $this->get(linkSentTo('new@example.com'))->assertRedirect(url('/account/email'));

    expect($user->fresh()->email)->toBe('new@example.com');
    expect($user->fresh()->email_verified_at)->not->toBeNull();
    Event::assertDispatched(EmailChanged::class, fn (EmailChanged $event) => $event->previousEmail === 'old@example.com');
    Event::assertDispatched(AccountEventRecorded::class, fn (AccountEventRecorded $event) => $event->user->is($user)
        && $event->type === AccountPageEvent::EmailChanged
        && $event->details['previous_email'] === 'old@example.com'
        && $event->mailTo === 'old@example.com'
        && $event->notifyUser);
});

test('a first address is recorded without telling the user', function () {
    Event::fake([AccountEventRecorded::class]);
    $user = $this->createUser(['email' => '']);
    $this->actingAs($user);
    Guardian::markPasswordConfirmed();
    app(RequestEmailChange::class)($user, ['email' => 'first@example.com']);

    $this->get(linkSentTo('first@example.com'));

    Event::assertDispatched(AccountEventRecorded::class, fn (AccountEventRecorded $event) => $event->type === AccountPageEvent::EmailChanged
        && $event->user->is($user)
        && ! $event->notifyUser);
});

test('the link needs the password confirmed first', function () {
    $user = $this->createUser();
    $this->actingAs($user);

    expect(fn () => app(RequestEmailChange::class)($user, ['email' => 'new@example.com']))
        ->toThrow(PasswordConfirmationException::class);
});

test('the current email is refused', function () {
    $user = loggedInAndConfirmed();

    expect(fn () => app(RequestEmailChange::class)($user, ['email' => 'OLD@example.com']))
        ->toThrow(ChangeEmailException::class);
});

test('a tampered link changes nothing', function () {
    $user = loggedInAndConfirmed();
    app(RequestEmailChange::class)($user, ['email' => 'new@example.com']);

    $this->get(linkSentTo('new@example.com').'x')->assertForbidden();

    expect($user->fresh()->email)->toBe('old@example.com');
});

test('the link of another user changes nothing', function () {
    $user = loggedInAndConfirmed();
    app(RequestEmailChange::class)($user, ['email' => 'new@example.com']);
    $link = linkSentTo('new@example.com');

    $other = $this->createUser(['email' => 'other@example.com']);
    $this->actingAs($other);

    $this->get($link)->assertRedirect(url('/account/email'))->assertSessionHasErrors('email');

    expect($other->fresh()->email)->toBe('other@example.com');
    expect($user->fresh()->email)->toBe('old@example.com');
});

test('a link dies once the email changed', function () {
    $user = loggedInAndConfirmed();
    app(RequestEmailChange::class)($user, ['email' => 'first@example.com']);
    $first = linkSentTo('first@example.com');
    app(RequestEmailChange::class)($user, ['email' => 'second@example.com']);
    $second = linkSentTo('second@example.com');

    $this->get($second);
    $this->get($first)->assertSessionHasErrors('email');

    expect($user->fresh()->email)->toBe('second@example.com');
});

test('an address taken meanwhile is refused', function () {
    $user = loggedInAndConfirmed();
    app(RequestEmailChange::class)($user, ['email' => 'new@example.com']);
    $this->createUser(['email' => 'new@example.com']);

    $this->get(linkSentTo('new@example.com'))->assertSessionHasErrors('email');

    expect($user->fresh()->email)->toBe('old@example.com');
});

test('an address taken while saving is refused', function () {
    $user = loggedInAndConfirmed();
    app(RequestEmailChange::class)($user, ['email' => 'new@example.com']);
    // Taken after the check: only the unique index of the column sees it.
    User::updating(fn () => throw new UniqueConstraintViolationException(
        'sqlite', 'update "users" ...', [], new PDOException('UNIQUE constraint failed: users.email', 23000),
    ));

    $this->get(linkSentTo('new@example.com'))->assertSessionHasErrors('email');

    expect($user->fresh()->email)->toBe('old@example.com');
});

test('an address of another account counts against the limit', function () {
    $user = loggedInAndConfirmed();
    $this->createUser(['email' => 'taken@example.com']);

    for ($i = 0; $i < AccountPlugin::get()->getChangeEmailFeature()->getMaxAttempts(); $i++) {
        try {
            app(RequestEmailChange::class)($user, ['email' => 'taken@example.com']);
        } catch (ChangeEmailException $exception) {
            expect($exception->getMessage())->toBe(ChangeEmailException::emailTaken()->getMessage());
        }
    }

    $this->expectRateLimited(ChangeEmailException::class);

    app(RequestEmailChange::class)($user, ['email' => 'taken@example.com']);
});

test('one address cannot ask on and on from many accounts', function () {
    $maxAttempts = AccountPlugin::get()->getChangeEmailFeature()->getMaxAttempts();

    for ($i = 0; $i < $maxAttempts * ForgotPassword::IP_ATTEMPTS_MULTIPLIER; $i++) {
        $user = $this->createUser(['email' => "owner{$i}@example.com"]);
        $this->actingAs($user);
        Guardian::markPasswordConfirmed();

        app(RequestEmailChange::class)($user, ['email' => "new{$i}@example.com"]);
    }

    $this->expectRateLimited(ChangeEmailException::class);

    app(RequestEmailChange::class)($user, ['email' => 'one-more@example.com']);
});

test('asking is rate limited', function () {
    $user = loggedInAndConfirmed();

    for ($i = 0; $i < AccountPlugin::get()->getChangeEmailFeature()->getMaxAttempts(); $i++) {
        app(RequestEmailChange::class)($user, ['email' => "new{$i}@example.com"]);
    }

    $this->expectRateLimited(ChangeEmailException::class);

    app(RequestEmailChange::class)($user, ['email' => 'one-more@example.com']);
});

test('the livewire page sends the link', function () {
    loggedInAndConfirmed();

    Livewire::test(ChangeEmail::class)
        ->set('email', 'new@example.com')
        ->call('submit')
        ->assertHasNoErrors()
        ->assertSet('email', '');

    expect(linkSentTo('new@example.com'))->not->toBeNull();
})->group('livewire');

test('the livewire page sends to the password confirmation', function () {
    $this->actingAs($this->createUser());

    Livewire::test(ChangeEmail::class)
        ->set('email', 'new@example.com')
        ->call('submit')
        ->assertRedirect(url('/confirm-password'));

    expect(session('url.intended'))->toBe(url('/account/email'));
})->group('livewire');

test('the livewire page refuses an email of another account', function () {
    loggedInAndConfirmed();
    $this->createUser(['email' => 'taken@example.com']);

    Livewire::test(ChangeEmail::class)
        ->set('email', 'taken@example.com')
        ->call('submit')
        ->assertHasErrors('email');
})->group('livewire');

test('an address never verified can be changed', function () {
    $this->actingAs($this->createUser(['email' => 'typo@exmaple.com', 'email_verified_at' => null]));
    Guardian::markPasswordConfirmed();

    $this->get('/account/email')->assertOk();
});

test('the page asks for the password before the address is typed', function () {
    $this->actingAs($this->createUser());

    $this->get('/account/email')->assertRedirect(url('/confirm-password'));
    expect(session('url.intended'))->toBe(url('/account/email'));
});

test('the mail carries the link and when it expires', function () {
    $mail = (new EmailChangeNotification('https://example.com/account/email/verify?signature=x', 45))->toMail(new AnonymousNotifiable);

    expect($mail->subject)->toBe(__('Confirm your new e-mail address'));
    expect($mail->actionUrl)->toBe('https://example.com/account/email/verify?signature=x');
    expect($mail->outroLines)->toContain(__('This link expires in :count minutes.', ['count' => 45]));
});

test('a link with an address that cannot be read is refused', function () {
    $user = loggedInAndConfirmed();

    expect(fn () => app(ConfirmEmailChange::class)($user, $user->getKey(), 'not-encrypted', sha1('old@example.com')))
        ->toThrow(ChangeEmailException::class);
});
