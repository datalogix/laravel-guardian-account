<?php

namespace Datalogix\GuardianAccount\Framework\Livewire\Pages;

use Datalogix\Guardian\Exceptions\PasswordConfirmationException;
use Datalogix\Guardian\Framework\Livewire\Pages\Page;
use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Support\Database\UserAttributes;
use Datalogix\GuardianAccount\AccountPlugin;
use Datalogix\GuardianAccount\Actions\RequestEmailChange;
use Illuminate\Database\Eloquent\Model;

class ChangeEmail extends Page
{
    public string $email = '';

    /**
     * @return mixed
     */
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
            return Guardian::redirectToPasswordConfirmation($exception, AccountPlugin::get()->getChangeEmailUrl());
        }

        $this->reset('email');

        return AccountPlugin::get()->getChangeEmailFeature()->makeResponse();
    }

    protected function getViewData(): array
    {
        $user = Guardian::user();

        return [
            'currentEmail' => $user instanceof Model ? UserAttributes::get($user, 'email') : null,
        ];
    }
}
