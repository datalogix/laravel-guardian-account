<?php

namespace Datalogix\GuardianAccount\Tests\Feature\Enums;

use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Support\Registries\EventTypes;
use Datalogix\GuardianAccount\Enums\AccountPageEvent;

test('the types of the plugin are registered', function () {
    $types = app(EventTypes::class);

    expect($types->getAccountEvent('email_change_requested'))->toBe(AccountPageEvent::EmailChangeRequested);
    expect($types->getAccountEvent('email_changed'))->toBe(AccountPageEvent::EmailChanged);
    expect($types->accountEventFrom('profile_updated'))->toBe(AccountPageEvent::ProfileUpdated);
});

test('only email change requests are not kept by default', function () {
    expect(AccountPageEvent::EmailChangeRequested->isKeptByDefault())->toBeFalse();
    expect(AccountPageEvent::EmailChanged->isKeptByDefault())->toBeTrue();
    expect(AccountPageEvent::ProfileUpdated->isKeptByDefault())->toBeTrue();
    expect(AccountPageEvent::EmailChangeUndone->isKeptByDefault())->toBeTrue();
});

test('an email change is not recovered by resetting the password', function () {
    expect(AccountPageEvent::EmailChanged->isRecoverableByPasswordReset())->toBeFalse();
});

test('an email change request is not a security event', function () {
    $event = AccountPageEvent::EmailChangeRequested;

    expect($event->isSecurityEvent())->toBeFalse();
    expect($event->isNotifiedByDefault())->toBeFalse();
    expect($event->label())->toBe($event->describe());
    expect($event->lines())->toBe([]);
});

test('every security event explains itself without an action of its own', function () {
    foreach ([AccountPageEvent::EmailChanged] as $event) {
        expect($event->isSecurityEvent())->toBeTrue($event->value);
        expect($event->label())->not->toBeEmpty($event->value);
        expect($event->describe())->toBe($event->label(), $event->value);
        expect($event->lines())->not->toBeEmpty($event->value);
        expect($event->isNotifiedByDefault())->toBeTrue($event->value);
        expect($event->isCausedByApplication())->toBeFalse($event->value);
        expect($event->action([], Guardian::getCurrentOrDefaultFortress()))->toBeNull($event->value);
    }
});
