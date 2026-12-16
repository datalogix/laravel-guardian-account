<?php

namespace Datalogix\GuardianAccount\Tests\Feature\Auth;

use Closure;
use Datalogix\Guardian\Actions\ResetPassword;
use Datalogix\Guardian\Events\AccountEventRecorded;
use Datalogix\Guardian\Events\PasswordChanged;
use Datalogix\Guardian\Events\RevokingAccess;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Testing\Fixtures\User;
use Datalogix\GuardianAccount\AccountPlugin;
use Datalogix\GuardianAccount\Actions\RequestEmailChange;
use Datalogix\GuardianAccount\Actions\UndoEmailChange;
use Datalogix\GuardianAccount\Enums\AccountPageEvent;
use Datalogix\GuardianAccount\Events\EmailChanged;
use Datalogix\GuardianAccount\Exceptions\ChangeEmailException;
use Datalogix\GuardianAccount\Framework\Livewire\Pages\UndoEmailChange as UndoEmailChangePage;
use Datalogix\GuardianAccount\Notifications\EmailChangeNotification;
use Datalogix\GuardianAccount\Support\Auth\EmailChangeUndo;
use Datalogix\GuardianAccount\Tests\Concerns\ChangesEmail;
use Datalogix\GuardianAccount\Tests\Concerns\MigratesProfileColumns;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;

use function Orchestra\Testbench\Pest\defineEnvironment;

uses(MigratesProfileColumns::class, ChangesEmail::class);

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [Fortress::make()->product()->plugin(AccountPlugin::make(changeEmail: true))->default()]);
});

beforeEach(function () {
    Notification::fake();
});

function queryOf(string $url): array
{
    parse_str((string) parse_url($url, PHP_URL_QUERY), $query);

    return $query;
}

test('the old address gets a link to undo it', function () {
    $url = $this->changed();

    expect($url)->toStartWith(url('/account/email/undo').'?');
    expect(AccountPageEvent::EmailChanged->action(['undo_url' => $url], Guardian::getDefaultFortress()))->toBe(['label' => 'Undo this change', 'url' => $url]);
});

test('the page asks before undoing so mail scanners undo nothing', function () {
    $url = $this->changed($user);

    $this->get($url)->assertOk()->assertSee('guardian test page: undo-email-change valid old@example.com a•••@example.com');

    expect($user->fresh()->email)->toBe('attacker@example.com');
})->group('livewire');

test('undoing gives the old address back and logs every session out', function () {
    $url = $this->changed($user);
    Event::fake([AccountEventRecorded::class, RevokingAccess::class]);
    $query = queryOf($url);

    app(UndoEmailChange::class)($query['user'], $query['to'], $query['from']);

    expect($user->fresh()->email)->toBe('old@example.com');
    expect($user->fresh()->email_verified_at)->not->toBeNull();
    Event::assertDispatched(RevokingAccess::class, fn (RevokingAccess $event) => $event->everywhere);
    Event::assertDispatched(AccountEventRecorded::class, fn (AccountEventRecorded $event) => $event->type === AccountPageEvent::EmailChangeUndone
        && $event->details === ['changed_to' => 'attacker@example.com']);
    expect(AccountPageEvent::EmailChangeUndone->isSecurityEvent())->toBeTrue();
    expect(AccountPageEvent::EmailChangeUndone->isRecoverableByPasswordReset())->toBeTrue();
});

test('undoing dispatches the change back to the old address', function () {
    $url = $this->changed($user);
    Event::fake([EmailChanged::class]);
    $query = queryOf($url);

    app(UndoEmailChange::class)($query['user'], $query['to'], $query['from']);

    Event::assertDispatchedTimes(EmailChanged::class, 1);
    Event::assertDispatched(EmailChanged::class, fn (EmailChanged $event) => $event->user->is($user)
        && $event->user->email === 'old@example.com'
        && $event->previousEmail === 'attacker@example.com'
        && $event->fortress === Guardian::getDefaultFortress());
});

// A→B, then B→C: the second change would kill the link of the first, and send the next one to B.
test('the email cannot change again while the change can be undone', function () {
    $url = $this->changed($user);
    $this->actingAs($user);
    Guardian::markPasswordConfirmed();

    try {
        app(RequestEmailChange::class)($user, ['email' => 'another@example.com']);
        $this->fail('The e-mail changed again while the change could be undone.');
    } catch (ChangeEmailException $exception) {
        expect($exception->errors()['email'])->toBe([__('Your e-mail was changed recently and cannot be changed again for a few days.')]);
    }

    Notification::assertNotSentTo(new AnonymousNotifiable, EmailChangeNotification::class, fn ($notification, $channels, AnonymousNotifiable $notifiable) => $notifiable->routes['mail'] === 'another@example.com');
    expect($user->fresh()->email)->toBe('attacker@example.com');

    $this->get($url)->assertOk()->assertSee('undo-email-change valid');
    $query = queryOf($url);
    app(UndoEmailChange::class)($query['user'], $query['to'], $query['from']);
    expect($user->fresh()->email)->toBe('old@example.com');
})->group('livewire');

test('clearing the cache does not let the email change again', function () {
    $this->changed($user);
    Cache::flush();
    $user = $user->fresh();
    $this->actingAs($user);
    Guardian::markPasswordConfirmed();

    expect(fn () => app(RequestEmailChange::class)($user, ['email' => 'another@example.com']))
        ->toThrow(ChangeEmailException::class);
});

test('the users table keeps until when it can be undone', function () {
    expect(Schema::hasColumn('users', 'email_change_undo_until'))->toBeTrue();
    expect(AccountPlugin::get()->usesUserColumns())->toBeTrue();

    $this->travelTo(now()->startOfSecond());
    $query = queryOf($this->changed($user));
    expect(Date::parse($user->fresh()->email_change_undo_until))->toEqual(now()->addDays(3));

    $this->travel(1)->days();
    app(UndoEmailChange::class)($query['user'], $query['to'], $query['from']);
    expect(Date::parse($user->fresh()->email_change_undo_until))->toEqual(now()->addDays(3));
});

// Whoever changed it may know the password: with it, they would log in again and change the e-mail once more.
test('undoing replaces the password with one nobody knows', function () {
    $query = queryOf($this->changed($user));
    $user->forceFill(['remember_token' => 'old-token'])->save();
    Event::fake([PasswordChanged::class]);
    $reasons = [];
    Guardian::getDefaultFortress()->savingPassword('test', function (Model $user, string $password, string $reason) use (&$reasons): array {
        $reasons[] = $reason;

        return ['name' => 'Saved with the password'];
    });

    app(UndoEmailChange::class)($query['user'], $query['to'], $query['from']);

    $user = $user->fresh();
    expect(Hash::check('password', $user->password))->toBeFalse();
    expect($user->remember_token)->not->toBe('old-token');
    expect($user->name)->toBe('Saved with the password');
    expect($reasons)->toBe(['undo-email-change']);
    expect(Guardian::getDefaultFortress()->getUserProvider()->validateCredentials($user, ['password' => 'password']))->toBeFalse();
    // Nobody chose it: told by the undo, not as a changed password.
    Event::assertNotDispatched(PasswordChanged::class);
});

test('undoing ignores the rules of a new password', function () {
    $query = queryOf($this->changed($user));
    Guardian::getDefaultFortress()->newPasswordRules('test', fn (): array => [fn (string $attribute, mixed $value, Closure $fail) => $fail('Refused.')]);

    app(UndoEmailChange::class)($query['user'], $query['to'], $query['from']);

    expect($user->fresh()->email)->toBe('old@example.com');
});

test('after undoing the owner gets the account back with a password reset', function () {
    $query = queryOf($this->changed($user));
    app(UndoEmailChange::class)($query['user'], $query['to'], $query['from']);

    $token = Password::broker()->createToken($user->fresh());
    app(ResetPassword::class)(['token' => $token, 'identifier' => 'old@example.com', 'password' => 'new-password-123', 'password_confirmation' => 'new-password-123']);

    expect(Hash::check('new-password-123', $user->fresh()->password))->toBeTrue();
});

test('a link asked for before the change cannot change it again', function () {
    Event::fake([AccountEventRecorded::class]);
    $user = $this->createUser(['email' => 'old@example.com', 'email_verified_at' => now()]);
    $this->actingAs($user);
    Guardian::markPasswordConfirmed();
    app(RequestEmailChange::class)($user, ['email' => 'attacker@example.com']);
    app(RequestEmailChange::class)($user, ['email' => 'another@example.com']);

    $links = [];
    Notification::assertSentTo(new AnonymousNotifiable, EmailChangeNotification::class, function (EmailChangeNotification $notification, array $channels, AnonymousNotifiable $notifiable) use (&$links): true {
        $links[$notifiable->routes['mail']] = $notification->url;

        return true;
    });

    $this->get($links['attacker@example.com']);
    $this->get($links['another@example.com'])->assertSessionHasErrors('email');

    expect($user->fresh()->email)->toBe('attacker@example.com');
});

// Whoever changed it may still log in another way than the password, and would change it again.
test('the email cannot change again for as long once undone', function () {
    $query = queryOf($this->changed($user));
    $this->travel(2)->days();
    app(UndoEmailChange::class)($query['user'], $query['to'], $query['from']);
    $this->actingAs($user->fresh());
    Guardian::markPasswordConfirmed();

    expect(fn () => app(RequestEmailChange::class)($user->fresh(), ['email' => 'another@example.com']))
        ->toThrow(ChangeEmailException::class);

    $this->travel(4)->days();
    $this->actingAs($user->fresh());
    Guardian::markPasswordConfirmed();

    expect(app(RequestEmailChange::class)($user->fresh(), ['email' => 'another@example.com']))->toBe('another@example.com');
});

test('the email can change again once the link expired', function () {
    $this->changed($user);
    $this->travel(4)->days();
    $this->actingAs($user);
    Guardian::markPasswordConfirmed();

    expect(app(RequestEmailChange::class)($user, ['email' => 'another@example.com']))->toBe('another@example.com');
});

test('an address never verified gets no link to undo it', function () {
    expect($this->changed($user, isVerified: false))->toBeNull();

    expect($user->fresh()->email)->toBe('attacker@example.com');
    expect($user->fresh()->email_change_undo_until)->toBeNull();
    Event::assertDispatched(AccountEventRecorded::class, fn (AccountEventRecorded $event) => $event->type === AccountPageEvent::EmailChanged
        && $event->mailTo === 'old@example.com'
        && $event->details === ['previous_email' => 'old@example.com']);
});

test('the link works once', function () {
    $query = queryOf($this->changed());
    app(UndoEmailChange::class)($query['user'], $query['to'], $query['from']);

    expect(fn () => app(UndoEmailChange::class)($query['user'], $query['to'], $query['from']))
        ->toThrow(ChangeEmailException::class);
});

test('the link survives a key rotation', function () {
    $url = $this->changed($user);
    config(['app.previous_keys' => [config('app.key')], 'app.key' => 'base64:'.base64_encode(random_bytes(32))]);

    $this->get($url)->assertOk()->assertSee('undo-email-change valid');
    $query = queryOf($url);
    app(UndoEmailChange::class)($query['user'], $query['to'], $query['from']);
    expect($user->fresh()->email)->toBe('old@example.com');
})->group('livewire');

test('the link stops once the email changes again', function () {
    $url = $this->changed($user);
    $user->forceFill(['email' => 'another@example.com'])->save();

    $this->get($url)->assertOk()->assertSee('undo-email-change invalid');
})->group('livewire');

test('the link expires after three days', function () {
    $url = $this->changed();

    $this->travel(4)->days();

    $this->get($url)->assertOk()->assertSee('undo-email-change expired');
})->group('livewire');

test('a tampered link is refused', function () {
    $this->get($this->changed().'x')->assertOk()->assertSee('undo-email-change invalid');
})->group('livewire');

test('the old address taken meanwhile is not given back', function () {
    $query = queryOf($this->changed($user));
    $this->createUser(['email' => 'old@example.com']);

    expect(fn () => app(UndoEmailChange::class)($query['user'], $query['to'], $query['from']))
        ->toThrow(ChangeEmailException::class);
});

test('the livewire page undoes it and sends to choose a new password', function () {
    $url = $this->changed($user);
    Livewire::withQueryParams(queryOf($url))->test(UndoEmailChangePage::class)
        ->assertSet('state', 'valid')
        ->call('submit')
        ->assertRedirect(url('/forgot-password'));

    expect($user->fresh()->email)->toBe('old@example.com');
})->group('livewire');

test('the old address taken while undoing is not given back', function () {
    $query = queryOf($this->changed($user));
    User::updating(function () {
        User::withoutEvents(fn () => $this->createUser(['email' => 'old@example.com']));
    });

    try {
        app(UndoEmailChange::class)($query['user'], $query['to'], $query['from']);
        $this->fail('The address was given back.');
    } catch (ChangeEmailException $exception) {
        expect($exception->errors())->toHaveKey('email');
    }

    expect($user->fresh()->email)->toBe('attacker@example.com');
});

test('a link whose previous address cannot be read is invalid', function () {
    $query = queryOf($this->changed());

    expect(app(EmailChangeUndo::class)->resolve($query['user'], $query['to'], 'not-encrypted'))->toBe([null, null]);
});

test('the livewire page tells a link that expired while open', function () {
    $url = $this->changed($user);
    $page = Livewire::withQueryParams(queryOf($url))->test(UndoEmailChangePage::class)->assertSet('state', 'valid');

    $this->travel(8)->days();

    $page->call('submit')->assertSet('state', 'expired')->assertNoRedirect();
    expect($user->fresh()->email)->toBe('attacker@example.com');
})->group('livewire');

test('the livewire page does nothing with an invalid link', function () {
    Livewire::test(UndoEmailChangePage::class)
        ->assertSet('state', 'invalid')
        ->call('submit')
        ->assertSet('state', 'invalid')
        ->assertNoRedirect();
})->group('livewire');

test('the livewire page tells the old address taken meanwhile', function () {
    $url = $this->changed($user);
    $page = Livewire::withQueryParams(queryOf($url))->test(UndoEmailChangePage::class)->assertSet('state', 'valid');
    $this->createUser(['email' => 'old@example.com']);

    $page->call('submit')->assertSet('state', 'invalid')->assertNoRedirect();
    expect($user->fresh()->email)->toBe('attacker@example.com');
})->group('livewire');
