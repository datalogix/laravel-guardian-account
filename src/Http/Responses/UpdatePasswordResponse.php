<?php

namespace Datalogix\GuardianAccount\Http\Responses;

use Datalogix\Guardian\Support\Status;
use Illuminate\Contracts\Support\Responsable;
use Symfony\Component\HttpFoundation\Response;

class UpdatePasswordResponse implements Responsable
{
    /**
     * @return Response|null
     */
    public function toResponse($request)
    {
        Status::flash('Your password has been changed.', 'success');

        return null;
    }
}
