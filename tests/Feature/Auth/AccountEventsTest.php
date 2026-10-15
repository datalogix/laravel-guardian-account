<?php

namespace Datalogix\GuardianAccount\Tests\Feature\Auth;

use Datalogix\Guardian\Events\AccountEventRecorded;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Datalogix\GuardianAccount\AccountPlugin;
use Datalogix\GuardianAccount\Enums\AccountPageEvent;
use Datalogix\GuardianAccount\Tests\TestCase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;

class AccountEventsTest extends TestCase
{
    protected function fortresses(): array
    {
        return [Fortress::make()->basic()->plugin(AccountPlugin::make(dataExport: true))];
    }

    public function test_the_events_of_the_plugin_are_recorded_for_their_user(): void
    {
        Notification::fake();
        Event::fake([AccountEventRecorded::class]);
        $user = $this->createUser();
        $other = $this->createUser();
        $fortress = Guardian::getCurrentOrDefaultFortress();

        $fortress->recordAccountEvent($user, AccountPageEvent::DataExported);
        $fortress->recordAccountEvent($other, AccountPageEvent::DataExported);

        Event::assertDispatchedTimes(AccountEventRecorded::class, 2);
        Event::assertDispatched(AccountEventRecorded::class, fn (AccountEventRecorded $event) => $event->event === AccountPageEvent::DataExported
            && $event->user->is($user)
            && $event->fortress === $fortress);
        $this->assertSame(AccountPageEvent::DataExported->label(), AccountPageEvent::DataExported->describe());
    }

    public function test_email_change_requests_and_deletions_are_not_recommended(): void
    {
        $this->assertFalse(AccountPageEvent::EmailChangeRequested->isKeptByDefault());
        $this->assertTrue(AccountPageEvent::EmailChanged->isKeptByDefault());
        $this->assertTrue(AccountPageEvent::DataExported->isKeptByDefault());
        $this->assertFalse(AccountPageEvent::AccountDeleted->isKeptByDefault());
    }
}
