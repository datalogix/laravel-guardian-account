<?php

namespace Datalogix\GuardianAccount\Http\Controllers;

use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Support\Routing\Redirector;
use Datalogix\GuardianAccount\AccountPlugin;
use Datalogix\GuardianAccount\Actions\ConfirmEmailChange;
use Datalogix\GuardianAccount\Exceptions\ChangeEmailException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class EmailChangeController
{
    /**
     * @return mixed
     */
    public function __invoke(Request $request)
    {
        $user = Guardian::user();

        try {
            throw_unless($user instanceof Model, ChangeEmailException::invalidLink());

            app(ConfirmEmailChange::class)(
                $user,
                (string) $request->query('id'),
                (string) $request->query('email'),
                (string) $request->query('from'),
            );
        } catch (ChangeEmailException $exception) {
            return Redirector::redirect(AccountPlugin::get()->getChangeEmailUrl())->withErrors($exception->errors());
        }

        return AccountPlugin::get()->getChangeEmailFeature()->makeResponse(['changed' => true]);
    }
}
