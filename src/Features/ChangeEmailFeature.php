<?php

namespace Datalogix\GuardianAccount\Features;

use Datalogix\Guardian\Features\Feature;
use Datalogix\GuardianAccount\Http\Controllers\EmailChangeController;
use Datalogix\GuardianAccount\Http\Responses\ChangeEmailResponse;
use Illuminate\Support\Facades\Route;

class ChangeEmailFeature extends Feature
{
    protected function defaultRouteSlug(): string
    {
        return 'account/email';
    }

    protected function defaultRouteName(): string
    {
        return 'auth.account.email';
    }

    protected function defaultResponse(): string
    {
        return ChangeEmailResponse::class;
    }

    protected function defaultMaxAttempts(): int|false
    {
        return 5;
    }

    public function usesAuthenticatedLayout(): bool
    {
        return true;
    }

    protected function page(): string
    {
        return 'change-email';
    }

    public function registerRoutes(): void
    {
        // Not behind the verified middleware: an address typed wrong on registering can never be verified. The
        // password is confirmed before the page, not on submit, which would lose the address typed.
        $this->registerPageRoute($this->getRouteSlug(), array_filter([
            ...$this->fortress->getAuthenticatedMiddleware(allowing: ['email-verification']),
            $this->fortress->getPasswordConfirmationMiddleware(),
        ]));

        Route::get($this->getRouteSlug().'/verify', EmailChangeController::class)
            ->middleware([...$this->fortress->getAuthenticatedMiddlewareBeforeRequirements(), 'signed', $this->throttleMiddleware(6)])
            ->name($this->getEndpointName('verify'));
    }
}
