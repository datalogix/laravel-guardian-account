<?php

namespace Datalogix\GuardianAccount\Framework\Livewire\Pages;

use Datalogix\Guardian\Framework\Livewire\Pages\Page;
use Datalogix\Guardian\Guardian;
use Datalogix\GuardianAccount\AccountPlugin;
use Datalogix\GuardianAccount\Actions\UpdateProfile;
use Illuminate\Database\Eloquent\Model;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

/**
 * The fields of the application, from the `profile.fields` slot, bind to `fields.{name}`. `avatar` holds the
 * path of the photo kept, an uploaded file to replace it, or null once removed.
 */
class Profile extends Page
{
    use WithFileUploads;

    public mixed $avatar = null;

    public string $name = '';

    public ?string $locale = null;

    public ?string $timezone = null;

    /**
     * @var array<string, mixed>
     */
    public array $fields = [];

    public function mount(): void
    {
        $user = Guardian::user();

        if (! $user instanceof Model) {
            return;
        }

        $values = AccountPlugin::get()->getProfileValues($user);

        $this->name = (string) $values['name'];
        $this->locale = $values['locale'];
        $this->timezone = $values['timezone'];
        $this->fields = $values['fields'];
        $this->avatar = AccountPlugin::get()->profileHasAvatar() ? AccountPlugin::profileAvatarPathOf($user) : null;
    }

    /**
     * @return mixed
     */
    public function submit()
    {
        $user = Guardian::user();

        if (! $user instanceof Model) {
            return null;
        }

        $action = app(UpdateProfile::class);
        $uploaded = $this->avatar instanceof TemporaryUploadedFile;
        // Only a new photo is checked: the one kept is a path, and removing it is setting it to null.
        $data = $this->validate(array_diff_key($action::rules(), $uploaded ? ['remove_avatar' => true] : ['avatar' => true, 'remove_avatar' => true]));

        $data['avatar'] = $uploaded ? $this->avatar : null;
        $data['remove_avatar'] = $this->avatar === null;

        $localeChanged = $action($user, $data);

        $this->avatar = AccountPlugin::get()->profileHasAvatar() ? AccountPlugin::profileAvatarPathOf($user->fresh() ?? $user) : null;

        return AccountPlugin::get()->getProfileFeature()->makeResponse(['localeChanged' => $localeChanged]);
    }

    protected function getViewData(): array
    {
        return [
            'locales' => AccountPlugin::get()->getProfileLocales(),
            'timezones' => AccountPlugin::get()->profileHasTimezone() ? AccountPlugin::profileTimezones() : [],
            'hasAvatar' => AccountPlugin::get()->profileHasAvatar(),
            'avatarDisk' => AccountPlugin::profileAvatarDisk(),
            'avatarDirectory' => AccountPlugin::profileAvatarDirectory(),
            'avatarMaxSize' => AccountPlugin::profileAvatarMaxSize(),
        ];
    }
}
