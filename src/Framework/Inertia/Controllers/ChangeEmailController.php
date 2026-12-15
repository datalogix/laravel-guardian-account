<?php

namespace Datalogix\GuardianAccount\Framework\Inertia\Controllers;

use Datalogix\Guardian\Exceptions\PasswordConfirmationException;
use Datalogix\Guardian\Framework\Inertia\Controllers\PageController;
use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Support\Database\UserAttributes;
use Datalogix\GuardianAccount\AccountPlugin;
use Datalogix\GuardianAccount\Actions\RequestEmailChange;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class ChangeEmailController extends PageController
{
    protected static function page(): string
    {
        return 'change-email';
    }

    protected function props(Request $request): array
    {
        $user = Guardian::user();

        return [
            'currentEmail' => $user instanceof Model ? UserAttributes::get($user, 'email') : null,
        ];
    }

    /**
     * @return mixed
     */
    public function submit(Request $request)
    {
        $user = Guardian::user();

        if (! $user instanceof Model) {
            return back();
        }

        $action = app(RequestEmailChange::class);
        $data = $request->validate($action::rules());

        try {
            $action($user, $data);
        } catch (PasswordConfirmationException $exception) {
            return Guardian::redirectToPasswordConfirmation($exception, AccountPlugin::get()->getChangeEmailUrl());
        }

        return $this->respond(AccountPlugin::get()->getChangeEmailFeature()->makeResponse(), $request);
    }
}
