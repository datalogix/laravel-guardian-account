<?php

namespace Datalogix\GuardianAccount\Framework\Inertia\Controllers;

use Datalogix\Guardian\Framework\Inertia\Controllers\PageController;
use Datalogix\GuardianAccount\AccountPlugin;
use Datalogix\GuardianAccount\Actions\UpdatePassword as UpdatePasswordAction;
use Illuminate\Http\Request;

class UpdatePasswordController extends PageController
{
    protected static function page(): string
    {
        return 'update-password';
    }

    protected function props(Request $request): array
    {
        return [
            'requiresCurrentPassword' => ! UpdatePasswordAction::currentPasswordIsOptional(),
        ];
    }

    /**
     * @return mixed
     */
    public function submit(Request $request)
    {
        $action = app(UpdatePasswordAction::class);
        $data = $request->validate($action::rules());

        $action($data);

        return $this->respond(
            AccountPlugin::get()->getUpdatePasswordFeature()->makeResponse(),
            $request,
        );
    }
}
