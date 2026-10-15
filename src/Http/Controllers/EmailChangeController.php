<?php

namespace Datalogix\GuardianAccount\Http\Controllers;

use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Response\Redirector;
use Datalogix\GuardianAccount\AccountPlugin;
use Datalogix\GuardianAccount\Actions\ConfirmEmailChange;
use Datalogix\GuardianAccount\Exceptions\EmailChangeException;
use Illuminate\Http\Request;

class EmailChangeController
{
    public function __invoke(Request $request)
    {
        try {
            app(ConfirmEmailChange::class)(
                Guardian::user(),
                (string) $request->query('id'),
                (string) $request->query('email'),
                (string) $request->query('from'),
            );
        } catch (EmailChangeException $exception) {
            return Redirector::redirect(AccountPlugin::get()->emailChangeUrl())->withErrors($exception->errors());
        }

        return app(AccountPlugin::get()->getEmailChangeFeature()->getResponse(), ['changed' => true]);
    }
}
