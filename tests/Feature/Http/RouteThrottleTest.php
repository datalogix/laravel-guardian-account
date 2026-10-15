<?php

namespace Datalogix\GuardianAccount\Tests\Feature\Http;

use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Http\Middleware\SetUpFortress;
use Datalogix\GuardianAccount\AccountPlugin;
use Datalogix\GuardianAccount\Tests\TestCase;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

class RouteThrottleTest extends TestCase
{
    protected function fortresses(): array
    {
        return [
            Fortress::make()->basic()->plugin(AccountPlugin::make(emailChange: true)),
            Fortress::make()->admin()->plugin(AccountPlugin::make(emailChange: true)),
        ];
    }

    public function test_the_e_mail_change_of_each_fortress_counts_its_own_requests(): void
    {
        $prefixes = collect(Route::getRoutes()->getRoutes())
            ->map(fn ($route) => $route->gatherMiddleware())
            ->filter(fn (array $middleware) => collect($middleware)->contains(fn ($name) => is_string($name) && Str::startsWith($name, SetUpFortress::class)))
            ->flatten()
            ->filter(fn ($middleware) => is_string($middleware) && Str::startsWith($middleware, 'throttle:'))
            ->map(fn (string $middleware) => explode(',', $middleware)[2] ?? null)
            ->unique()
            ->values();

        $this->assertNotContains(null, $prefixes->all());
        $this->assertContains('guardian:default:change-email:', $prefixes->all());
        $this->assertContains('guardian:admin:change-email:', $prefixes->all());
    }
}
