<?php

namespace Datalogix\GuardianAccount\Http\Responses;

use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Response\Notifier;
use Datalogix\Guardian\Response\Redirector;
use Illuminate\Contracts\Support\Responsable;

class AccountDeletionResponse implements Responsable
{
    public function toResponse($request)
    {
        Notifier::notify('Your account was deleted.', 'success');

        return Redirector::redirect(Guardian::getLoginFeature()->getUrl());
    }
}
