<?php

namespace Datalogix\GuardianAccount\Tests;

use Datalogix\Guardian\Events\AccountEventRecorded;
use Datalogix\Guardian\Testing\TestCase as GuardianTestCase;
use Datalogix\GuardianAccount\AccountServiceProvider;

/**
 * Guardian's own test case, with the plugin installed.
 */
abstract class TestCase extends GuardianTestCase
{
    protected function getPackageProviders($app): array
    {
        return [...parent::getPackageProviders($app), AccountServiceProvider::class];
    }

    protected function getEnvironmentSetUp($app): void
    {
        parent::getEnvironmentSetUp($app);

        // What tells the old address of an e-mail change, like the notifications plugin: the fortresses changing e-mails need it.
        $app['events']->listen(AccountEventRecorded::class, fn (): null => null);
    }

    protected function fixtureViewPaths(): array
    {
        return [__DIR__.'/Fixtures/views/guardian'];
    }
}
