<?php

namespace Datalogix\GuardianAccount\Tests\Feature\Framework\Inertia;

use Datalogix\Guardian\Fortress;
use Datalogix\GuardianAccount\AccountPlugin;
use Datalogix\GuardianAccount\Tests\TestCase;
use Datalogix\GuardianPluginKit\Testing\Concerns\MakesInertiaRequests;
use PHPUnit\Framework\Attributes\Group;

#[Group('inertia')]
abstract class InertiaTestCase extends TestCase
{
    use MakesInertiaRequests;

    protected function fortresses(): array
    {
        return [Fortress::make()->inertia()->product()->default()->plugin(AccountPlugin::make(emailChange: true, dataExport: true, accountDeletion: true))];
    }
}
