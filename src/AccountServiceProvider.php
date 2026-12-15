<?php

namespace Datalogix\GuardianAccount;

use Datalogix\Guardian\Events\CollectingUserData;
use Datalogix\Guardian\Events\ForgettingUserData;
use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Support\HumanTime;
use Datalogix\Guardian\Support\Plugins\RegistersPluginFiles;
use Datalogix\GuardianAccount\Enums\AccountPageEvent;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\ServiceProvider;

class AccountServiceProvider extends ServiceProvider
{
    use RegistersPluginFiles;

    public function register(): void
    {
        $this->registerPluginFiles('guardian-account', dirname(__DIR__));

        Guardian::registerAccountEvents(AccountPageEvent::class);
    }

    public function boot(): void
    {
        // The times Guardian and the plugins show, in the time zone of the profile.
        // On each resolution: the service is scoped, made again for each request.
        $this->callAfterResolving(HumanTime::class, fn (HumanTime $humanTime): HumanTime => $humanTime->timezoneUsing(
            fn (): ?string => AccountPlugin::tryFor(Guardian::getCurrentOrDefaultFortress())?->getProfileTimezoneOf(Guardian::user()),
        ));

        Event::listen(CollectingUserData::class, function (CollectingUserData $event): void {
            $plugin = AccountPlugin::tryFor($event->fortress);

            if (! $plugin instanceof AccountPlugin || ! $plugin->getProfileFeature()->isEnabled()) {
                return;
            }

            $values = $plugin->getProfileValues($event->user);
            $profile = array_filter(['locale' => $values['locale'], 'timezone' => $values['timezone'], 'avatar' => $values['avatar'], ...$values['fields']], fn ($value): bool => $value !== null);

            if ($profile !== []) {
                $event->addSection('profile', $profile);
            }
        });

        Event::listen(ForgettingUserData::class, function (ForgettingUserData $event): void {
            if (! $event->secretsOnly && ($avatar = AccountPlugin::profileAvatarPathOf($event->user)) !== null) {
                Storage::disk(AccountPlugin::profileAvatarDisk())->delete($avatar);
            }
        });
    }
}
