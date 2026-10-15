<?php

namespace Datalogix\GuardianAccount\Framework\Inertia\Controllers;

use Datalogix\Guardian\Exceptions\PasswordConfirmationException;
use Datalogix\Guardian\Framework\Inertia\Controllers\PageController;
use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Response\Redirector;
use Datalogix\GuardianAccount\AccountPlugin;
use Datalogix\GuardianAccount\Actions\DeleteAccount as DeleteAccountAction;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;

class DeleteAccountController extends PageController
{
    protected static function page(): string
    {
        return 'delete-account';
    }

    protected function props(Request $request): array
    {
        $user = Guardian::user();

        return [
            'confirmationValue' => $user instanceof Model ? DeleteAccountAction::confirmationFor($user) : '',
        ];
    }

    public function submit(Request $request)
    {
        $user = Guardian::user();

        if (! $user instanceof Model) {
            return back();
        }

        $action = app(DeleteAccountAction::class);
        $data = $request->validate($action::rules());

        try {
            $action($user, $data);
        } catch (PasswordConfirmationException $exception) {
            $url = Guardian::passwordConfirmationUrl() ?? throw $exception;

            Session::put('url.intended', AccountPlugin::get()->accountDeletionUrl());

            return Redirector::redirect($url);
        }

        return $this->respond(app(AccountPlugin::get()->getAccountDeletionFeature()->getResponse()), $request);
    }
}
