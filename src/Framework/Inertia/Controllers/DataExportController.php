<?php

namespace Datalogix\GuardianAccount\Framework\Inertia\Controllers;

use Datalogix\Guardian\Exceptions\PasswordConfirmationException;
use Datalogix\Guardian\Framework\Inertia\Controllers\PageController;
use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Response\Redirector;
use Datalogix\GuardianAccount\AccountPlugin;
use Datalogix\GuardianAccount\Actions\ExportUserData;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;

class DataExportController extends PageController
{
    protected static function page(): string
    {
        return 'data-export';
    }

    protected function props(Request $request): array
    {
        return [
            'queued' => AccountPlugin::get()->shouldQueueDataExport(),
            // The download is a plain form post, not an Inertia visit, so it carries its own token.
            'csrfToken' => csrf_token(),
        ];
    }

    public function submit(Request $request)
    {
        $user = Guardian::user();

        if (! $user instanceof Model) {
            return back();
        }

        try {
            $data = app(ExportUserData::class)($user);
        } catch (PasswordConfirmationException $exception) {
            $url = Guardian::passwordConfirmationUrl() ?? throw $exception;

            Session::put('url.intended', AccountPlugin::get()->dataExportUrl());

            return Redirector::redirect($url);
        }

        return $this->respond(app(AccountPlugin::get()->getDataExportFeature()->getResponse(), ['data' => $data]), $request);
    }
}
