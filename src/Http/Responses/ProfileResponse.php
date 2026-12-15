<?php

namespace Datalogix\GuardianAccount\Http\Responses;

use Datalogix\Guardian\Support\Routing\Redirector;
use Datalogix\Guardian\Support\Status;
use Datalogix\GuardianAccount\AccountPlugin;
use Illuminate\Contracts\Support\Responsable;
use Symfony\Component\HttpFoundation\Response;

/**
 * The page stays, unless the language changed (`localeChanged`): then it comes again, in the new one.
 */
class ProfileResponse implements Responsable
{
    public function __construct(
        protected bool $localeChanged = false,
    ) {}

    /**
     * @return Response|null
     */
    public function toResponse($request)
    {
        Status::flash('Your profile was saved.', 'success');

        if ($this->localeChanged) {
            return Redirector::redirect(AccountPlugin::get()->getProfileUrl());
        }

        return null;
    }
}
