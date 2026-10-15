<?php

namespace Datalogix\GuardianAccount\Tests\Feature\Commands;

use Datalogix\Guardian\Fortress;
use Datalogix\GuardianAccount\AccountPlugin;
use Datalogix\GuardianAccount\Tests\TestCase;

class PruneCommandTest extends TestCase
{
    protected function fortresses(): array
    {
        return [Fortress::make()->basic()->plugin(AccountPlugin::make(dataExportQueue: true))];
    }

    public function test_queued_exports_are_pruned_with_the_rest(): void
    {
        $this->artisan('guardian:prune')
            ->expectsOutput('Pruned 0 data export(s).')
            ->assertSuccessful();
    }

    public function test_they_can_be_named(): void
    {
        $this->artisan('guardian:prune', ['--days' => ['events=5']])
            ->expectsOutput('There is nothing named [events] to prune: use one of data-exports.')
            ->assertFailed();
    }
}
