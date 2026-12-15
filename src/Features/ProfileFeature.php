<?php

namespace Datalogix\GuardianAccount\Features;

use Datalogix\Guardian\Features\Feature;
use Datalogix\GuardianAccount\Http\Responses\ProfileResponse;

class ProfileFeature extends Feature
{
    protected function defaultRouteSlug(): string
    {
        return 'account/profile';
    }

    protected function defaultRouteName(): string
    {
        return 'auth.account.profile';
    }

    protected function defaultResponse(): string
    {
        return ProfileResponse::class;
    }

    protected function defaultMaxAttempts(): int|false
    {
        return 10;
    }

    public function usesAuthenticatedLayout(): bool
    {
        return true;
    }

    protected function page(): string
    {
        return 'profile';
    }

    public function registerRoutes(): void
    {
        $this->registerPageRoute($this->getRouteSlug(), $this->fortress->getAuthenticatedMiddleware());
    }
}
