<?php

namespace Datalogix\GuardianAccount\Support\Prunables;

use Datalogix\Guardian\Contracts\Prunable;
use Datalogix\GuardianAccount\Support\Auth\DataExportFiles;

class DataExportsPrunable implements Prunable
{
    public function prune(array $fortresses, ?int $days = null): int
    {
        return app(DataExportFiles::class)->prune();
    }

    public function describe(int $count): string
    {
        return "{$count} data export(s)";
    }
}
