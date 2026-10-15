<?php

namespace Datalogix\GuardianAccount\Http\Responses;

use Datalogix\Guardian\Response\Notifier;
use Datalogix\Guardian\Response\Redirector;
use Datalogix\GuardianAccount\AccountPlugin;
use Illuminate\Contracts\Support\Responsable;

/**
 * Once the link was sent (`changed` false: the page stays) or opened (`changed` true).
 */
class EmailChangeResponse implements Responsable
{
    public function __construct(
        protected bool $changed = false,
    ) {}

    public function toResponse($request)
    {
        if (! $this->changed) {
            Notifier::notify('We sent a link to your new e-mail address. Open it to finish the change.', 'success');

            return;
        }

        Notifier::notify('Your e-mail address was changed.', 'success');

        return Redirector::redirect(AccountPlugin::get()->emailChangeUrl());
    }
}
