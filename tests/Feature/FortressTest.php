<?php

namespace Datalogix\GuardianAccount\Tests\Feature;

use Datalogix\Guardian\Fortress;
use Datalogix\GuardianAccount\AccountPlugin;
use Datalogix\GuardianAccount\Tests\TestCase;

class FortressTest extends TestCase
{
    public function test_the_data_export_is_not_queued_while_it_is_off(): void
    {
        $this->assertTrue(AccountPlugin::for(Fortress::make()->basic()->plugin(AccountPlugin::make(dataExportQueue: true)))->shouldQueueDataExport());
        $this->assertFalse(AccountPlugin::for(Fortress::make()->basic()->plugin(AccountPlugin::make(dataExportRouteAction: false, dataExportQueue: true)))->shouldQueueDataExport());
        $this->assertFalse(AccountPlugin::for(Fortress::make()->basic()->plugin(AccountPlugin::make(dataExport: false, dataExportQueue: true)))->shouldQueueDataExport());
    }
}
