<?php

namespace Datalogix\GuardianAccount\Actions;

use Datalogix\Guardian\Actions\Concerns\HasRateLimiter;
use Datalogix\Guardian\Guardian;
use Datalogix\GuardianAccount\AccountPlugin;
use Datalogix\GuardianAccount\Enums\AccountPageEvent;
use Datalogix\GuardianAccount\Exceptions\AccountPasswordConfirmationException;
use Datalogix\GuardianAccount\Exceptions\DataExportException;
use Datalogix\GuardianAccount\Jobs\ExportUserData as ExportUserDataJob;
use Datalogix\GuardianAccount\Support\Auth\DataExport;
use Illuminate\Database\Eloquent\Model;

/**
 * The data of the user, right away, or null when it is made in the queue and sent by e-mail.
 */
class ExportUserData
{
    use HasRateLimiter;

    public const DECAY_SECONDS = 3600;

    public function __invoke(Model $user): ?array
    {
        if (! Guardian::passwordWasRecentlyConfirmed()) {
            throw AccountPasswordConfirmationException::requiredForExportingData();
        }

        $fortress = Guardian::getCurrentOrDefaultFortress();

        $this->reserveAttempt(
            $this->throttleKey((string) $user->getAuthIdentifier(), includeIp: false),
            AccountPlugin::for($fortress)->getDataExportFeature()->getMaxAttempts(),
            fn (int $seconds) => throw DataExportException::rateLimited($seconds),
            static::DECAY_SECONDS,
        );

        // Recorded when asked for: someone with a stolen session gets the data either way.
        $fortress->recordAccountEvent($user, AccountPageEvent::DataExported);

        if (AccountPlugin::for($fortress)->shouldQueueDataExport()) {
            ExportUserDataJob::dispatch($user, $fortress->getId());

            return null;
        }

        return app(DataExport::class)->collect($fortress, $user);
    }
}
