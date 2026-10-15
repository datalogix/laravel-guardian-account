<?php

namespace Datalogix\GuardianAccount\Framework\Livewire\Pages;

use Datalogix\Guardian\Exceptions\PasswordConfirmationException;
use Datalogix\Guardian\Framework\Livewire\Pages\Page;
use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Response\Redirector;
use Datalogix\Guardian\Support\UserAttributes;
use Datalogix\GuardianAccount\AccountPlugin;
use Datalogix\GuardianAccount\Actions\RequestEmailChange;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Session;

class ChangeEmail extends Page
{
    public string $email = '';

    public function submit()
    {
        $user = Guardian::user();

        if (! $user instanceof Model) {
            return;
        }

        $action = app(RequestEmailChange::class);
        $data = $this->validate($action::rules());

        try {
            $action($user, $data);
        } catch (PasswordConfirmationException $exception) {
            $url = Guardian::passwordConfirmationUrl() ?? throw $exception;

            Session::put('url.intended', AccountPlugin::get()->emailChangeUrl());

            return Redirector::redirect($url);
        }

        $this->reset('email');

        return app(AccountPlugin::get()->getEmailChangeFeature()->getResponse());
    }

    protected function getViewData(): array
    {
        $user = Guardian::user();

        return [
            'currentEmail' => $user instanceof Model ? UserAttributes::get($user, 'email') : null,
        ];
    }
}
