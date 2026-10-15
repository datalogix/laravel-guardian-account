<?php

namespace Datalogix\GuardianAccount\Http\Responses;

use Datalogix\Guardian\Response\Notifier;
use Illuminate\Contracts\Support\Responsable;

/**
 * The file, or, when it is made in the queue (`data` null), a word that the link is on its way.
 */
class DataExportResponse implements Responsable
{
    public function __construct(
        protected ?array $data,
    ) {}

    public function toResponse($request)
    {
        if ($this->data === null) {
            Notifier::notify('We are preparing your data. You will get an e-mail with a link to download it.', 'success');

            return null;
        }

        return response()->streamDownload(
            fn () => print (json_encode($this->data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)),
            'account-data-'.now()->format('Y-m-d').'.json',
            ['Content-Type' => 'application/json'],
        );
    }
}
