<?php

namespace Datalogix\GuardianAccount\Tests\Feature\Framework\Inertia;

use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Datalogix\GuardianAccount\AccountPlugin;
use Illuminate\Support\Facades\Notification;
use PHPUnit\Framework\Attributes\Group;

#[Group('inertia')]
class DataExportControllerTest extends InertiaTestCase
{
    protected function fortresses(): array
    {
        return [Fortress::make()->inertia()->basic()->plugin(AccountPlugin::make(dataExport: true))->default()];
    }

    public function test_it_renders_the_page(): void
    {
        $this->actingAs($this->createUser());

        $this->assertPage($this->inertiaGet('/account/export'), 'Guardian/DataExport', [
            'queued' => false,
            'endpoints.submit' => url('/account/export'),
        ]);
    }

    public function test_a_plain_form_post_downloads_the_file(): void
    {
        Notification::fake();
        $this->actingAs($this->createUser());
        Guardian::markPasswordConfirmed();

        $this->post('/account/export')->assertOk()->assertDownload('account-data-'.now()->format('Y-m-d').'.json');
    }
}
