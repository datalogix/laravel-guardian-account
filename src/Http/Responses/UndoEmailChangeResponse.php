<?php

namespace Datalogix\GuardianAccount\Http\Responses;

use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Support\Routing\Redirector;
use Datalogix\Guardian\Support\Status;
use Illuminate\Contracts\Support\Responsable;

/**
 * To choose a new password: whoever changed the e-mail may know the current one.
 */
class UndoEmailChangeResponse implements Responsable
{
    public function toResponse($request)
    {
        Status::flash('Your e-mail address is back, and every session was logged out. Choose a new password now.', 'success');

        return Redirector::redirect(Guardian::getForgotPasswordFeature()->getUrl() ?? Guardian::getLoginFeature()->getUrl(), navigate: false);
    }
}
