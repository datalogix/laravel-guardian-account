<?php

namespace Datalogix\GuardianAccount\Tests\Feature\Notifications;

use Datalogix\Guardian\Guardian;
use Datalogix\GuardianAccount\Enums\AccountPageEvent;
use Datalogix\GuardianAccount\Tests\TestCase;

class SecurityEventsTest extends TestCase
{
    public function test_an_email_change_or_a_deletion_is_not_undone_by_resetting_the_password(): void
    {
        $this->assertFalse(AccountPageEvent::EmailChanged->isUndoneByResettingThePassword());
        $this->assertFalse(AccountPageEvent::AccountDeleted->isUndoneByResettingThePassword());
    }

    public function test_a_data_export_is_undone_by_resetting_the_password(): void
    {
        $this->assertTrue(AccountPageEvent::DataExported->isUndoneByResettingThePassword());
    }

    public function test_an_email_change_request_is_not_a_security_event(): void
    {
        $event = AccountPageEvent::EmailChangeRequested;

        $this->assertFalse($event->isSecurityEvent());
        $this->assertFalse($event->isSentByDefault());
        $this->assertSame($event->describe(), $event->label());
        $this->assertSame([], $event->lines());
    }

    public function test_every_security_event_explains_itself_without_an_action_of_its_own(): void
    {
        foreach ([AccountPageEvent::EmailChanged, AccountPageEvent::DataExported, AccountPageEvent::AccountDeleted] as $event) {
            $this->assertTrue($event->isSecurityEvent(), $event->value);
            $this->assertNotEmpty($event->label(), $event->value);
            $this->assertSame($event->label(), $event->describe(), $event->value);
            $this->assertNotEmpty($event->lines(), $event->value);
            $this->assertTrue($event->isSentByDefault(), $event->value);
            $this->assertFalse($event->isCausedByTheApplication(), $event->value);
            $this->assertNull($event->action([], Guardian::getCurrentOrDefaultFortress()), $event->value);
        }
    }
}
