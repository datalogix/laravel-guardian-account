<?php

namespace Datalogix\GuardianAccount\Features;

use Datalogix\Guardian\Features\Feature;

class AccountFeature extends Feature
{
    protected function defaultRouteSlug(): string
    {
        return 'account';
    }

    protected function defaultRouteName(): string
    {
        return 'auth.account';
    }

    protected function defaultResponse(): string
    {
        return '';
    }

    protected function defaultMaxAttempts(): int|false
    {
        return false;
    }

    public function usesAuthenticatedLayout(): bool
    {
        return true;
    }

    protected function page(): string
    {
        return 'account';
    }

    public function registerRoutes(): void
    {
        $this->registerPageRoute($this->getRouteSlug(), $this->fortress->getAuthenticatedMiddleware());
    }
}
