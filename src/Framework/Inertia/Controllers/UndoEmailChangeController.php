<?php

namespace Datalogix\GuardianAccount\Framework\Inertia\Controllers;

use Datalogix\Guardian\Framework\Inertia\Controllers\PageController;
use Datalogix\Guardian\Guardian;
use Datalogix\GuardianAccount\AccountPlugin;
use Datalogix\GuardianAccount\Actions\UndoEmailChange as UndoEmailChangeAction;
use Datalogix\GuardianAccount\Exceptions\ChangeEmailException;
use Datalogix\GuardianAccount\Support\Auth\EmailChangeUndo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;

class UndoEmailChangeController extends PageController
{
    protected static function page(): string
    {
        return 'undo-email-change';
    }

    protected function props(Request $request): array
    {
        $undo = app(EmailChangeUndo::class);
        [$state, , $previous, $current] = $undo->linkState($request);

        return [
            'state' => $state,
            'previousEmail' => $previous,
            'currentEmail' => $undo->mask($current),
            'loginUrl' => Guardian::getLoginUrl(),
            // Posted with the query of the link, so its signature still covers it.
            'endpoints' => [
                'submit' => AccountPlugin::get()->getUndoEmailChangeFeature()->getEndpointUrl('submit').'?'.$request->getQueryString(),
            ],
        ];
    }

    /**
     * @return mixed
     */
    public function submit(Request $request)
    {
        if (! URL::hasCorrectSignature($request)) {
            abort(403);
        }

        // Opened before the link expired: back to the page, which tells it.
        if (! URL::signatureHasNotExpired($request)) {
            return redirect()->to(AccountPlugin::get()->getUndoEmailChangeFeature()->getUrl().'?'.$request->getQueryString());
        }

        try {
            app(UndoEmailChangeAction::class)((string) $request->query('user'), (string) $request->query('to'), (string) $request->query('from'));
        } catch (ChangeEmailException $exception) {
            return back()->withErrors($exception->errors());
        }

        return $this->respond(AccountPlugin::get()->getUndoEmailChangeFeature()->makeResponse(), $request);
    }
}
