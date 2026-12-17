<?php

namespace Datalogix\GuardianAccount\Tests;

use Datalogix\Guardian\Contracts\AccountEventType;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Testing\TestCase as GuardianTestCase;
use Datalogix\GuardianAccount\AccountServiceProvider;
use Datalogix\GuardianAccount\Enums\AccountPageEvent;

/**
 * Guardian's own test case, with the plugin installed.
 */
abstract class TestCase extends GuardianTestCase
{
    protected function getPackageProviders($app): array
    {
        return [...parent::getPackageProviders($app), AccountServiceProvider::class];
    }

    /**
     * What tells the old address of an e-mail change, like the notifications plugin: the fortresses changing e-mails
     * need it.
     *
     * @return array<int, Fortress>
     */
    protected function fortressesForCurrentTest(): array
    {
        return array_map($this->notifiesOfEmailChanges(...), parent::fortressesForCurrentTest());
    }

    protected function notifiesOfEmailChanges(Fortress $fortress): Fortress
    {
        return $fortress->notifiesUsersWhen('test', fn (AccountEventType $event): bool => $event === AccountPageEvent::EmailChanged);
    }

    protected function fixtureViewPaths(): array
    {
        return [__DIR__.'/Fixtures/views/guardian'];
    }
}
