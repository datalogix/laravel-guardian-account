<?php

namespace Datalogix\GuardianAccount\Features;

use Datalogix\Guardian\Features\Feature;
use Datalogix\GuardianAccount\Http\Controllers\EmailChangeController;
use Datalogix\GuardianAccount\Http\Responses\EmailChangeResponse;
use Illuminate\Support\Facades\Route;

class EmailChangeFeature extends Feature
{
    protected function defaultRouteAction()
    {
        return $this->resolveComponent('change-email');
    }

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
        return EmailChangeResponse::class;
    }

    protected function defaultMaxAttempts(): int|false
    {
        return 5;
    }

    public function usesSignedInLayout(): bool
    {
        return true;
    }

    protected function pageName(): string
    {
        return 'change-email';
    }

    public function registerRoutes(): void
    {
        // Not behind the verified middleware: an address typed wrong at sign-up can never be verified.
        $this->registerPageRoute($this->getRouteSlug(), $this->fortress->getAuthenticatedRouteMiddleware(emailVerified: false));

        Route::get($this->getRouteSlug().'/verify', EmailChangeController::class)
            ->middleware([...$this->fortress->getAuthMiddleware(), 'signed', $this->throttleMiddleware(6)])
            ->name($this->getEndpointName('verify'));
    }
}
