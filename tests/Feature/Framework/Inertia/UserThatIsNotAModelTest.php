<?php

namespace Datalogix\GuardianAccount\Tests\Feature\Framework\Inertia;

use Datalogix\GuardianAccount\Framework\Inertia\Controllers\ChangeEmailController;
use Datalogix\GuardianAccount\Framework\Inertia\Controllers\ProfileController;
use Illuminate\Auth\GenericUser;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;

// A user from a provider other than Eloquent: the pages have no model to save.
beforeEach(function () {
    $this->actingAs(new GenericUser(['id' => 1, 'name' => 'Jane', 'email' => 'jane@example.com']));
});

test('the profile saves nothing', function () {
    $response = app(ProfileController::class)->submit(Request::create('/account/profile', 'POST', ['name' => 'Another name']));

    expect($response->isRedirect())->toBeTrue();
});

test('the e-mail change sends nothing', function () {
    Notification::fake();

    $response = app(ChangeEmailController::class)->submit(Request::create('/account/email', 'POST', ['email' => 'new@example.com']));

    expect($response->isRedirect())->toBeTrue();
    Notification::assertNothingSent();
});
