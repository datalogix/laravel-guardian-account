<?php

namespace Datalogix\GuardianAccount\Framework\Livewire\Pages;

use Datalogix\Guardian\Exceptions\PasswordConfirmationException;
use Datalogix\Guardian\Framework\Livewire\Pages\Page;
use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Response\Redirector;
use Datalogix\GuardianAccount\AccountPlugin;
use Datalogix\GuardianAccount\Actions\ExportUserData;
use Datalogix\GuardianAccount\Exceptions\DataExportException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Session;

class DataExport extends Page
{
    public function submit()
    {
        $user = Guardian::user();

        if (! $user instanceof Model) {
            return;
        }

        try {
            $data = app(ExportUserData::class)($user);
        } catch (PasswordConfirmationException $exception) {
            $url = Guardian::passwordConfirmationUrl() ?? throw $exception;

            Session::put('url.intended', AccountPlugin::get()->dataExportUrl());

            return Redirector::redirect($url);
        } catch (DataExportException $exception) {
            $this->notifyFailure($exception);

            return;
        }

        return app(AccountPlugin::get()->getDataExportFeature()->getResponse(), ['data' => $data]);
    }

    protected function getViewData(): array
    {
        return [
            'queued' => AccountPlugin::get()->shouldQueueDataExport(),
        ];
    }
}
