<?php

namespace Datalogix\GuardianAccount\Framework\Livewire\Pages;

use Datalogix\Guardian\Exceptions\PasswordConfirmationException;
use Datalogix\Guardian\Framework\Livewire\Pages\Page;
use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Response\Redirector;
use Datalogix\GuardianAccount\AccountPlugin;
use Datalogix\GuardianAccount\Actions\DeleteAccount as DeleteAccountAction;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Session;

class DeleteAccount extends Page
{
    public string $confirmation = '';

    public function submit()
    {
        $user = Guardian::user();

        if (! $user instanceof Model) {
            return;
        }

        $action = app(DeleteAccountAction::class);
        $data = $this->validate($action::rules());

        try {
            $action($user, $data);
        } catch (PasswordConfirmationException $exception) {
            $url = Guardian::passwordConfirmationUrl() ?? throw $exception;

            Session::put('url.intended', AccountPlugin::get()->accountDeletionUrl());

            return Redirector::redirect($url);
        }

        return app(AccountPlugin::get()->getAccountDeletionFeature()->getResponse());
    }

    protected function getViewData(): array
    {
        $user = Guardian::user();

        return [
            'confirmationValue' => $user instanceof Model ? DeleteAccountAction::confirmationFor($user) : '',
        ];
    }
}
