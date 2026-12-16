<?php

namespace Datalogix\GuardianAccount\Tests\Tallkit;

use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Datalogix\GuardianAccount\AccountPlugin;
use Datalogix\GuardianAccount\Support\Auth\EmailChangeUndo;
use Datalogix\GuardianAccount\Tests\Concerns\LogsInVerifiedUser;
use Datalogix\GuardianAccount\Tests\Concerns\MigratesProfileColumns;
use Illuminate\Support\Facades\Notification;

use function Orchestra\Testbench\Pest\defineEnvironment;

pest()->group('livewire');

uses(MigratesProfileColumns::class, LogsInVerifiedUser::class);

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [
        Fortress::make()->product()->default()
            ->emailVerification(isRequired: false)
            ->plugin(AccountPlugin::make(account: true, changeEmail: true, profileLocales: ['en' => 'English', 'pt_BR' => 'Português'], profileTimezone: true, profileAvatar: true)),
    ]);
});

beforeEach(function () {
    Notification::fake();
});

test('account', function () {
    $this->loginVerifiedUser();

    $this->assertRendersInBothLanguages(fn () => $this->get('/account'), [
        'Account',
        'Profile',
        'Update password',
        'Change e-mail',
    ]);
});

test('a listed page links back to the account', function () {
    $this->loginVerifiedUser();

    $this->assertRendersInBothLanguages(fn () => $this->get('/account/password'), [
        'Back to account',
        'Current password',
    ]);
});

test('profile', function () {
    $this->loginVerifiedUser();

    $this->assertRendersInBothLanguages(fn () => $this->get('/account/profile'), [
        'Profile',
        'How you appear and how the application talks to you.',
        'Photo',
        'Language',
        'Time zone',
    ], untranslatedLines: ['Português']);
});

test('update password', function () {
    $this->loginVerifiedUser();

    $this->assertRendersInBothLanguages(fn () => $this->get('/account/password'), [
        'Enter your current password, then choose a new one.',
        'Current password',
        'New password',
    ]);
});

test('update password after confirming another way', function () {
    $this->loginVerifiedUser();
    Guardian::markPasswordConfirmed(method: 'passkey');

    // With a password reset, it still asks for the current one.
    $this->get('/account/password')->assertOk()->assertSee(__('Current password'));

    Guardian::getDefaultFortress()->passwordReset(forgotPasswordRouteAction: false);

    $this->get('/account/password')->assertOk()->assertDontSee(__('Current password'));
});

test('change email', function () {
    $this->loginVerifiedUser();
    Guardian::markPasswordConfirmed();

    $this->assertRendersInBothLanguages(fn () => $this->get('/account/email'), [
        'Change e-mail',
        ['Current e-mail: :email', ['email' => 'me@example.com']],
        'New e-mail',
        'Send link',
    ]);
});

test('the slots are placed like those of the inertia pages', function () {
    $this->loginVerifiedUser();
    Guardian::markPasswordConfirmed();

    foreach (['account' => '/account', 'change-email' => '/account/email', 'update-password' => '/account/password'] as $page => $url) {
        Guardian::getCurrentOrDefaultFortress()
            ->slot("{$page}.before", 'before', livewire: fn () => '<p>slot: before</p>')
            ->slot("{$page}.after", 'after', livewire: fn () => '<p>slot: after</p>');

        $this->get($url)->assertOk()->assertSeeInOrder(['slot: before', 'slot: after'], false);
    }
});

test('the before slot of the profile comes under the title', function () {
    $this->loginVerifiedUser();

    Guardian::getCurrentOrDefaultFortress()
        ->slot('profile.before', 'before', livewire: fn () => '<p>slot: before</p>')
        ->slot('profile.after', 'after', livewire: fn () => '<p>slot: after</p>');

    $this->get('/account/profile')->assertOk()->assertSeeInOrder([
        'How you appear and how the application talks to you.',
        'slot: before',
        'name="name"',
        'slot: after',
    ], false);
});

test('profile shows the fields of its slot before the button', function () {
    $this->loginVerifiedUser();
    Guardian::getCurrentOrDefaultFortress()->slot('profile.fields', 'phone', livewire: fn () => '<input name="fields[phone]">');

    $this->get('/account/profile')->assertOk()->assertSeeInOrder(['name="timezone"', 'name="fields[phone]"', __('Save')], false);
});

test('undo email change', function () {
    $user = $this->createUser(['email' => 'attacker@example.com']);
    $url = app(EmailChangeUndo::class)->url(Guardian::getDefaultFortress(), $user, 'old@example.com', 'attacker@example.com');

    $this->assertRendersInBothLanguages(fn () => $this->get($url), [
        'Undo the e-mail change',
        ["If it wasn't you, undo it: your account gets :previous back, and every session is logged out.", ['previous' => 'old@example.com']],
        'Undo the change',
    ]);
});

test('undo email change with a link that no longer works only tells it', function () {
    $user = $this->createUser(['email' => 'attacker@example.com']);
    $url = app(EmailChangeUndo::class)->url(Guardian::getDefaultFortress(), $user, 'old@example.com', 'attacker@example.com');

    $this->get($url.'x')->assertOk()
        ->assertSeeText(__('This link no longer undoes the change: the e-mail was changed again, or the change was already undone.'))
        ->assertDontSee(__('Undo the change'))
        ->assertDontSee('<form', false)
        ->assertDontSee('type="submit"', false);
});

test('undo email change with an expired link tells it as visible text', function () {
    $user = $this->createUser(['email' => 'attacker@example.com']);
    $url = app(EmailChangeUndo::class)->url(Guardian::getDefaultFortress(), $user, 'old@example.com', 'attacker@example.com');
    $this->travel(8)->days();

    $this->get($url)->assertOk()
        ->assertSeeText(__('This link expired. Contact us to get your account back.'))
        ->assertDontSee('="'.e(__('This link expired. Contact us to get your account back.')), false)
        ->assertDontSee('type="submit"', false);
});

test('undo email change links to the login under the after slot', function () {
    $user = $this->createUser(['email' => 'attacker@example.com']);
    $url = app(EmailChangeUndo::class)->url(Guardian::getDefaultFortress(), $user, 'old@example.com', 'attacker@example.com');
    Guardian::getDefaultFortress()->slot('undo-email-change.after', 'after', livewire: fn () => '<p>slot: after</p>');

    $this->get($url)->assertOk()->assertSeeInOrder([__('Undo the change'), 'slot: after', __('Log in')], false);
    $this->get($url.'x')->assertOk()->assertSeeInOrder(['slot: after', __('Log in')], false);
});
