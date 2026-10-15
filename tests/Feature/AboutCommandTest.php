<?php

namespace Datalogix\GuardianAccount\Tests\Feature;

use Datalogix\Guardian\Fortress;
use Datalogix\GuardianAccount\AccountPlugin;
use Datalogix\GuardianAccount\Tests\TestCase;
use Illuminate\Support\Facades\Artisan;

class AboutCommandTest extends TestCase
{
    protected function fortresses(): array
    {
        return [
            Fortress::make()->basic()->default(),
            Fortress::make()->admin()->plugin(AccountPlugin::make(emailChange: true)),
        ];
    }

    public function test_about_lists_the_pages_that_are_on(): void
    {
        Artisan::call('about', ['--only' => 'guardian', '--json' => true]);
        $about = json_decode(Artisan::output(), true)['guardian'];

        $this->assertStringContainsString('email-change', $about['fortress_admin_features']);
        $this->assertStringNotContainsString('data-export', $about['fortress_admin_features']);
        $this->assertStringNotContainsString('email-change', $about['fortress_default_features']);
    }
}
