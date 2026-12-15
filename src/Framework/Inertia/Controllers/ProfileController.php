<?php

namespace Datalogix\GuardianAccount\Framework\Inertia\Controllers;

use Datalogix\Guardian\Framework\Inertia\Controllers\PageController;
use Datalogix\Guardian\Guardian;
use Datalogix\GuardianAccount\AccountPlugin;
use Datalogix\GuardianAccount\Actions\UpdateProfile;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class ProfileController extends PageController
{
    protected static function page(): string
    {
        return 'profile';
    }

    protected function props(Request $request): array
    {
        $user = Guardian::user();
        $plugin = AccountPlugin::get();

        return [
            'profile' => $user instanceof Model ? $plugin->getProfileValues($user) : null,
            'locales' => $plugin->getProfileLocales(),
            'timezones' => $plugin->profileHasTimezone() ? AccountPlugin::profileTimezones() : [],
            'avatar' => $plugin->profileHasAvatar() ? ['maxSize' => AccountPlugin::profileAvatarMaxSize()] : null,
        ];
    }

    /**
     * @return mixed
     */
    public function submit(Request $request)
    {
        $user = Guardian::user();

        if (! $user instanceof Model) {
            return back();
        }

        $action = app(UpdateProfile::class);
        $data = $request->validate($action::rules());

        $localeChanged = $action($user, $data);

        return $this->respond(AccountPlugin::get()->getProfileFeature()->makeResponse(['localeChanged' => $localeChanged]), $request);
    }
}
