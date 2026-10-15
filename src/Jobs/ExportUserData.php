<?php

namespace Datalogix\GuardianAccount\Jobs;

use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Support\UserAttributes;
use Datalogix\GuardianAccount\AccountPlugin;
use Datalogix\GuardianAccount\Notifications\DataExportReadyNotification;
use Datalogix\GuardianAccount\Support\Auth\DataExport;
use Datalogix\GuardianAccount\Support\Auth\DataExportFiles;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Traits\Localizable;

class ExportUserData implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Localizable;
    use Queueable;
    use SerializesModels;

    /**
     * Deleted meanwhile, as accounts often are right after exporting their data: nothing to export.
     * Only for one deleted from the table: a soft deleted user is still found, and handle() skips it.
     */
    public bool $deleteWhenMissingModels = true;

    /**
     * Of the request asking for it: the worker's would write the file and the mail in another language.
     */
    public string $locale;

    /**
     * Of the request too: the worker has no host, and would link to the first domain of the fortress.
     */
    public ?string $domain;

    public function __construct(
        public Model $user,
        public string $fortressId,
    ) {
        $this->locale = app()->getLocale();
        $this->domain = Guardian::getCurrentDomain();
        $this->onConnection(config('guardian.queues.mail.connection'));
        $this->onQueue(config('guardian.queues.mail.queue'));
    }

    public function handle(DataExport $export, DataExportFiles $files): void
    {
        $this->withLocale($this->locale, function () use ($export, $files) {
            // Queued before its fortress was removed: there is nothing to export it from.
            $fortress = rescue(fn () => Guardian::getFortress($this->fortressId), report: false);

            if (! $fortress) {
                return;
            }

            // Soft deleted, or no longer let in, since it was asked for: its data is not to be sent anymore.
            if ((method_exists($this->user, 'trashed') && $this->user->trashed()) || $fortress->cannotAccess($this->user)) {
                return;
            }

            $id = $files->store($this->user, $export->collect($fortress, $this->user));
            $hours = DataExportFiles::expireHours();

            $url = URL::temporarySignedRoute(
                $fortress->generateRouteName(
                    AccountPlugin::for($fortress)->getDataExportFeature()->getEndpointName('download'),
                    in_array($this->domain, $fortress->getDomains(), true) ? $this->domain : null,
                ),
                now()->addHours($hours),
                ['export' => $id],
            );

            // Kept until it expires all the same: the application may tell the user another way.
            if (UserAttributes::canReceiveMail($this->user)) {
                $this->user->notify(app(DataExportReadyNotification::class, ['url' => $url, 'hours' => $hours]));
            }
        });
    }
}
