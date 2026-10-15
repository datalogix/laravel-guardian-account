<?php

namespace Datalogix\GuardianAccount;

use Datalogix\Guardian\Events\ForgettingUserData;
use Datalogix\Guardian\Framework\Inertia\InertiaAdapter;
use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Support\EventTypes;
use Datalogix\GuardianAccount\Enums\AccountPageEvent;
use Datalogix\GuardianAccount\Support\Auth\DataExportFiles;
use Datalogix\GuardianPluginKit\Events\CollectingUserData;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

class AccountServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/guardian-account.php', 'guardian-account');

        $this->callAfterResolving(EventTypes::class, fn (EventTypes $types) => $types->addAccountEvents(AccountPageEvent::class));
    }

    public function boot(): void
    {
        $this->publishes([
            __DIR__.'/../config/guardian-account.php' => config_path('guardian-account.php'),
        ], 'guardian-account-config');

        // The tags of Guardian: publishing its views or pages publishes those of the plugin too.
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'guardian');
        $this->publishes([
            __DIR__.'/../resources/views' => $this->app->resourcePath('views/vendor/guardian'),
        ], 'guardian-views');

        $pages = $this->app->resourcePath('js/pages/'.InertiaAdapter::DEFAULT_PREFIX);
        $this->publishes([__DIR__.'/../resources/js/vue' => $pages], 'guardian-inertia-vue');
        $this->publishes([__DIR__.'/../resources/js/react' => $pages], 'guardian-inertia-react');

        // Like Guardian's: its own folder, as the files of both would have the same names.
        $this->loadJsonTranslationsFrom(__DIR__.'/../resources/lang');
        $this->loadJsonTranslationsFrom($this->app->langPath('vendor/guardian-account'));
        $this->publishes([
            __DIR__.'/../resources/lang' => $this->app->langPath('vendor/guardian-account'),
        ], 'guardian-account-lang');
        Guardian::registerPageLines(__DIR__.'/../resources/lines.json');

        // The data of the application, after what Guardian and the other plugins keep.
        Event::listen(CollectingUserData::class, function (CollectingUserData $event) {
            $using = $event->fortress->hasPlugin(AccountPlugin::class) ? AccountPlugin::for($event->fortress)->getDataExportCollector() : null;

            foreach ($using ? (array) $using($event->user, $event->fortress) : [] as $section => $data) {
                $event->add($section, $data);
            }
        });

        Event::listen(ForgettingUserData::class, function (ForgettingUserData $event) {
            if (! $event->secretsOnly) {
                app(DataExportFiles::class)->forget($event->user);
            }
        });
    }
}
