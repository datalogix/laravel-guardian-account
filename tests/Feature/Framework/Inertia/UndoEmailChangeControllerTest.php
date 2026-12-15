<?php

namespace Datalogix\GuardianAccount\Tests\Feature\Framework\Inertia;

use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Datalogix\GuardianAccount\AccountPlugin;
use Datalogix\GuardianAccount\Support\Auth\EmailChangeUndo;
use Datalogix\GuardianAccount\Tests\Concerns\MigratesProfileColumns;

use function Orchestra\Testbench\Pest\defineEnvironment;

uses(MigratesProfileColumns::class);

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [Fortress::make()->inertia()->product()->default()->plugin(AccountPlugin::make(changeEmail: true))]);
});

test('the page asks then undoes it', function () {
    $user = $this->createUser(['email' => 'attacker@example.com']);
    $url = app(EmailChangeUndo::class)->url(Guardian::getDefaultFortress(), $user, 'old@example.com', 'attacker@example.com');
    $page = $this->inertiaGet($url);

    $this->assertInertiaPage($page, 'Guardian/UndoEmailChange', [
        'state' => 'valid',
        'previousEmail' => 'old@example.com',
        'currentEmail' => 'a•••@example.com',
    ]);

    // A full page load: the user is logged out, and the page may not be one of Inertia.
    $this->inertiaPost($page->json('props.endpoints.submit'))
        ->assertStatus(409)
        ->assertHeader('X-Inertia-Location', url('/forgot-password'));

    expect($user->fresh()->email)->toBe('old@example.com');
});

test('a tampered link is refused', function () {
    $user = $this->createUser(['email' => 'attacker@example.com']);
    $url = app(EmailChangeUndo::class)->url(Guardian::getDefaultFortress(), $user, 'old@example.com', 'attacker@example.com');
    $submit = $this->inertiaGet($url)->json('props.endpoints.submit');

    $this->inertiaPost(str_replace('?', '?x=1&', $submit))->assertForbidden();

    expect($user->fresh()->email)->toBe('attacker@example.com');
});

test('an address taken meanwhile goes back with the error', function () {
    $user = $this->createUser(['email' => 'attacker@example.com']);
    $url = app(EmailChangeUndo::class)->url(Guardian::getDefaultFortress(), $user, 'old@example.com', 'attacker@example.com');
    $submit = $this->inertiaGet($url)->json('props.endpoints.submit');
    $this->createUser(['email' => 'old@example.com']);

    $this->from($url)->inertiaPost($submit)->assertRedirect($url)->assertSessionHasErrors('email');
    expect($user->fresh()->email)->toBe('attacker@example.com');
});

test('a link that expired while open goes back to the page which tells it', function () {
    $user = $this->createUser(['email' => 'attacker@example.com']);
    $url = app(EmailChangeUndo::class)->url(Guardian::getDefaultFortress(), $user, 'old@example.com', 'attacker@example.com');
    $submit = $this->inertiaGet($url)->json('props.endpoints.submit');

    $this->travel(8)->days();

    $this->inertiaPost($submit)->assertRedirect(AccountPlugin::get()->getUndoEmailChangeFeature()->getUrl().'?'.parse_url($submit, PHP_URL_QUERY));
    expect($user->fresh()->email)->toBe('attacker@example.com');
});
