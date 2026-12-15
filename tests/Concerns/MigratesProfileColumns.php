<?php

namespace Datalogix\GuardianAccount\Tests\Concerns;

/**
 * The profile columns of the users table, added before the fortresses are registered, whatever features they use.
 */
trait MigratesProfileColumns
{
    protected function packageMigrationPaths(): array
    {
        return [dirname(__DIR__, 2).'/database/migrations/2026_01_01_000100_add_profile_columns_to_users_table.php'];
    }
}
