<?php

namespace Datalogix\GuardianAccount\Features;

use Datalogix\Guardian\Features\Feature;
use Datalogix\GuardianAccount\Http\Responses\UpdatePasswordResponse;

class UpdatePasswordFeature extends Feature
{
    protected function defaultRouteSlug(): string
    {
        return 'account/password';
    }

    protected function defaultRouteName(): string
    {
        return 'auth.account.password';
    }

    protected function defaultResponse(): string
    {
        return UpdatePasswordResponse::class;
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
        return 'update-password';
    }

    public function registerRoutes(): void
    {
        $this->registerPageRoute($this->getRouteSlug(), $this->fortress->getAuthenticatedMiddleware());
    }
}
