<?php

namespace Datalogix\GuardianAccount\Framework\Livewire\Pages;

use Datalogix\Guardian\Framework\Livewire\Pages\Page;
use Datalogix\GuardianAccount\AccountPlugin;
use Datalogix\GuardianAccount\Actions\UpdatePassword as UpdatePasswordAction;
use Illuminate\Contracts\Support\Responsable;

class UpdatePassword extends Page
{
    public string $current_password = '';

    public string $password = '';

    public string $password_confirmation = '';

    /**
     * @return mixed
     */
    public function submit()
    {
        return $this->forgettingSecrets(function (): Responsable {
            $action = app(UpdatePasswordAction::class);
            $data = $this->validate($action::rules());

            $action($data);

            return AccountPlugin::get()->getUpdatePasswordFeature()->makeResponse();
        }, 'current_password', 'password', 'password_confirmation');
    }

    protected function getViewData(): array
    {
        return [
            'requiresCurrentPassword' => ! UpdatePasswordAction::currentPasswordIsOptional(),
        ];
    }
}
