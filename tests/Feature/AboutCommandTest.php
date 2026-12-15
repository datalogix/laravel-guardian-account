<?php

namespace Datalogix\GuardianAccount\Tests\Feature;

use Datalogix\Guardian\Fortress;
use Datalogix\GuardianAccount\AccountPlugin;
use Illuminate\Support\Facades\Artisan;

use function Orchestra\Testbench\Pest\defineEnvironment;

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [
        Fortress::make()->basic()->default(),
        Fortress::make()->admin()->plugin(AccountPlugin::make(changeEmail: true)),
    ]);
});

test('about lists the pages that are on', function () {
    Artisan::call('about', ['--only' => 'guardian', '--json' => true]);
    $about = json_decode(Artisan::output(), true)['guardian'];

    expect($about['fortress_admin_features'])->toContain('email-change')
        ->not->toContain('account-page');
    expect($about['fortress_default_features'])->not->toContain('email-change');
});
