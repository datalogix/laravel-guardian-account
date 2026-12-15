<?php

namespace Datalogix\GuardianAccount\Http\Responses;

use Datalogix\Guardian\Support\Routing\Redirector;
use Datalogix\Guardian\Support\Status;
use Datalogix\GuardianAccount\AccountPlugin;
use Illuminate\Contracts\Support\Responsable;
use Symfony\Component\HttpFoundation\Response;

/**
 * Once the link was sent (`changed` false: the page stays) or opened (`changed` true).
 */
class ChangeEmailResponse implements Responsable
{
    public function __construct(
        protected bool $changed = false,
    ) {}

    /**
     * @return Response|null
     */
    public function toResponse($request)
    {
        if (! $this->changed) {
            Status::flash('We sent a link to your new e-mail address. Open it to finish the change.', 'success');

            return null;
        }

        Status::flash('Your e-mail address was changed.', 'success');

        return Redirector::redirect(AccountPlugin::get()->getChangeEmailUrl());
    }
}
