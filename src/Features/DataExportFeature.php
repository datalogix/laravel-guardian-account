<?php

namespace Datalogix\GuardianAccount\Features;

use Datalogix\Guardian\Features\Feature;
use Datalogix\GuardianAccount\Http\Controllers\DataExportDownloadController;
use Datalogix\GuardianAccount\Http\Responses\DataExportResponse;
use Illuminate\Support\Facades\Route;

class DataExportFeature extends Feature
{
    protected function defaultRouteAction()
    {
        return $this->resolveComponent('data-export');
    }

    protected function defaultRouteSlug(): string
    {
        return 'account/export';
    }

    protected function defaultRouteName(): string
    {
        return 'auth.account.export';
    }

    protected function defaultResponse(): string
    {
        return DataExportResponse::class;
    }

    protected function defaultMaxAttempts(): int|false
    {
        return 3;
    }

    public function usesSignedInLayout(): bool
    {
        return true;
    }

    protected function pageName(): string
    {
        return 'data-export';
    }

    public function registerRoutes(): void
    {
        $middleware = $this->fortress->getAuthenticatedRouteMiddleware();

        $this->registerPageRoute($this->getRouteSlug(), $middleware);

        Route::get($this->getRouteSlug().'/download/{export}', DataExportDownloadController::class)
            ->middleware([...$middleware, 'signed'])
            ->name($this->getEndpointName('download'));
    }
}
