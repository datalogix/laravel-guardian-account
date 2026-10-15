<?php

namespace Datalogix\GuardianAccount\Framework\Inertia\Controllers;

use Datalogix\Guardian\Exceptions\PasswordConfirmationException;
use Datalogix\Guardian\Framework\Inertia\Controllers\PageController;
use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Response\Redirector;
use Datalogix\Guardian\Support\UserAttributes;
use Datalogix\GuardianAccount\AccountPlugin;
use Datalogix\GuardianAccount\Actions\RequestEmailChange;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;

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
            $url = Guardian::passwordConfirmationUrl() ?? throw $exception;

            Session::put('url.intended', AccountPlugin::get()->emailChangeUrl());

            return Redirector::redirect($url);
        }

        return $this->respond(app(AccountPlugin::get()->getEmailChangeFeature()->getResponse()), $request);
    }
}
