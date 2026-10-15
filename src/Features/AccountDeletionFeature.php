<?php

namespace Datalogix\GuardianAccount\Features;

use Datalogix\Guardian\Features\Feature;
use Datalogix\GuardianAccount\Http\Responses\AccountDeletionResponse;

class AccountDeletionFeature extends Feature
{
    protected function defaultRouteAction()
    {
        return $this->resolveComponent('delete-account');
    }

    protected function defaultRouteSlug(): string
    {
        return 'account/delete';
    }

    protected function defaultRouteName(): string
    {
        return 'auth.account.delete';
    }

    protected function defaultResponse(): string
    {
        return AccountDeletionResponse::class;
    }

    protected function defaultMaxAttempts(): int|false
    {
        return false;
    }

    public function usesSignedInLayout(): bool
    {
        return true;
    }

    protected function pageName(): string
    {
        return 'delete-account';
    }

    public function registerRoutes(): void
    {
        $this->registerPageRoute($this->getRouteSlug(), $this->fortress->getAuthenticatedRouteMiddleware());
    }
}
