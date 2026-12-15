<?php

namespace Datalogix\GuardianAccount\Tests\Feature\Http;

use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Http\Middleware\SetUpFortress;
use Datalogix\Guardian\Http\Middleware\ThrottleRequests;
use Datalogix\GuardianAccount\AccountPlugin;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

use function Orchestra\Testbench\Pest\defineEnvironment;

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [
        Fortress::make()->basic()->plugin(AccountPlugin::make(changeEmail: true)),
        Fortress::make()->admin()->plugin(AccountPlugin::make(changeEmail: true)),
    ]);
});

test('the e-mail change of each fortress counts its own requests', function () {
    $prefixes = collect(Route::getRoutes()->getRoutes())
        ->map(fn ($route) => $route->gatherMiddleware())
        ->filter(fn (array $middleware) => collect($middleware)->contains(fn ($name) => is_string($name) && Str::startsWith($name, SetUpFortress::class)))
        ->flatten()
        ->filter(fn ($middleware) => is_string($middleware) && Str::startsWith($middleware, ['throttle:', ThrottleRequests::class.':']))
        ->map(fn (string $middleware) => explode(',', $middleware)[2] ?? null)
        ->unique()
        ->values();

    expect($prefixes->all())->not->toContain(null)
        ->toContain('guardian:default:change-email:')
        ->toContain('guardian:admin:change-email:');
});
