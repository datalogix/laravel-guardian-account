<?php

namespace Datalogix\GuardianAccount\Tests\Feature;

use Datalogix\Guardian\Support\EventTypes;
use Datalogix\GuardianAccount\Enums\AccountPageEvent;
use Datalogix\GuardianAccount\Tests\TestCase;

class EventTypesTest extends TestCase
{
    public function test_the_types_of_the_plugin_are_registered(): void
    {
        $types = app(EventTypes::class);

        $this->assertSame(AccountPageEvent::EmailChangeRequested, $types->accountEvent('email_change_requested'));
        $this->assertSame(AccountPageEvent::EmailChanged, $types->accountEvent('email_changed'));
        $this->assertSame(AccountPageEvent::DataExported, $types->accountEvent('data_exported'));
        $this->assertSame(AccountPageEvent::AccountDeleted, $types->accountEventFrom('account_deleted'));
    }
}
