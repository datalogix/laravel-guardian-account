<?php

namespace Datalogix\GuardianAccount\Tests\Feature\Auth;

use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Datalogix\GuardianAccount\AccountPlugin;
use Datalogix\GuardianAccount\Actions\RequestEmailChange;
use Datalogix\GuardianAccount\Tests\Concerns\ChangesEmail;
use Datalogix\GuardianAccount\Tests\Concerns\MigratesProfileColumns;
use Illuminate\Support\Facades\Notification;

use function Orchestra\Testbench\Pest\defineEnvironment;

uses(MigratesProfileColumns::class, ChangesEmail::class);

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [Fortress::make()->product()->plugin(AccountPlugin::make(changeEmail: true, changeEmailUndoDays: false))->default()]);
});

beforeEach(function () {
    Notification::fake();
});

test('undoing the email change can be turned off', function () {
    expect($this->changed())->toBeNull();
    expect(AccountPlugin::get()->undoesEmailChanges())->toBeFalse();
    expect(AccountPlugin::get()->getUndoEmailChangeFeature()->getUrl())->toBeNull();
});

test('without undoing the email can change again right away', function () {
    $this->changed($user);
    $this->actingAs($user);
    Guardian::markPasswordConfirmed();

    expect(app(RequestEmailChange::class)($user, ['email' => 'another@example.com']))->toBe('another@example.com');
    expect($user->fresh()->email_change_undo_until)->toBeNull();
});

test('a change that could be undone keeps nothing once undoing is turned off', function () {
    $user = $this->createUser(['email_change_undo_until' => now()->addDays(5)]);
    $this->actingAs($user);
    Guardian::markPasswordConfirmed();

    expect(app(RequestEmailChange::class)($user, ['email' => 'another@example.com']))->toBe('another@example.com');
});
