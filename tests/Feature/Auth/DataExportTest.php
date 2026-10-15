<?php

namespace Datalogix\GuardianAccount\Tests\Feature\Auth;

use Datalogix\Guardian\Events\AccountEventRecorded;
use Datalogix\Guardian\Exceptions\PasswordConfirmationException;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Datalogix\GuardianAccount\AccountPlugin;
use Datalogix\GuardianAccount\Actions\ExportUserData;
use Datalogix\GuardianAccount\Enums\AccountPageEvent;
use Datalogix\GuardianAccount\Exceptions\DataExportException;
use Datalogix\GuardianAccount\Framework\Livewire\Pages\DataExport as DataExportPage;
use Datalogix\GuardianAccount\Jobs\ExportUserData as ExportUserDataJob;
use Datalogix\GuardianAccount\Notifications\DataExportReadyNotification;
use Datalogix\GuardianAccount\Tests\TestCase;
use Datalogix\GuardianPluginKit\Testing\Attributes\WithFortresses;
use Datalogix\GuardianPluginKit\Testing\Fixtures\User;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

class DataExportTest extends TestCase
{
    protected function fortresses(): array
    {
        return [Fortress::make()->basic()->emailVerification(isRequired: false)
            ->plugin(AccountPlugin::make(dataExportUsing: fn (User $user) => ['preferences' => ['theme' => 'dark']]))];
    }

    protected function queued(): array
    {
        return [Fortress::make()->basic()->plugin(AccountPlugin::make(dataExportQueue: true))];
    }

    protected function queuedOnTwoDomains(): array
    {
        return [Fortress::make()->basic()->domains(['one.test', 'two.test'])->plugin(AccountPlugin::make(dataExportQueue: true))];
    }

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
    }

    protected function signedInAndConfirmed(): User
    {
        $user = $this->createUser(['name' => 'Jane', 'email' => 'jane@example.com', 'password' => Hash::make('secret123')]);
        $this->actingAs($user);
        Guardian::markPasswordConfirmed();

        return $user;
    }

    public function test_it_gives_the_collected_data_with_the_sections_of_the_fortress(): void
    {
        $data = app(ExportUserData::class)($this->signedInAndConfirmed());

        $this->assertSame('jane@example.com', $data['account']['email']);
        $this->assertSame(['theme' => 'dark'], $data['preferences']);
    }

    public function test_it_is_recorded_once(): void
    {
        $user = $this->signedInAndConfirmed();
        Event::fake([AccountEventRecorded::class]);

        app(ExportUserData::class)($user);

        Event::assertDispatchedTimes(AccountEventRecorded::class, 1);
        Event::assertDispatched(AccountEventRecorded::class, fn (AccountEventRecorded $event) => $event->event === AccountPageEvent::DataExported && $event->user->is($user) && $event->mailTo === null);
    }

    public function test_it_needs_the_password_confirmed_first(): void
    {
        $user = $this->createUser();
        $this->actingAs($user);

        $this->expectException(PasswordConfirmationException::class);

        app(ExportUserData::class)($user);
    }

    public function test_it_is_rate_limited(): void
    {
        $user = $this->signedInAndConfirmed();

        for ($i = 0; $i < AccountPlugin::get()->getDataExportFeature()->getMaxAttempts(); $i++) {
            app(ExportUserData::class)($user);
        }

        $this->expectRateLimitedBy(DataExportException::class);

        app(ExportUserData::class)($user);
    }

    public function test_the_livewire_page_tells_the_limit_reached(): void
    {
        // The page stays: Livewire keeps no flash without a redirect, tallkit shows it at once.
        $alerts = new class
        {
            public array $sent = [];

            public function alert(string $message, ?string $type = null): void
            {
                $this->sent[] = [$message, $type];
            }
        };
        $this->app->instance('tallkit', $alerts);
        $this->signedInAndConfirmed();
        $page = Livewire::test(DataExportPage::class);

        for ($i = 0; $i <= AccountPlugin::get()->getDataExportFeature()->getMaxAttempts(); $i++) {
            $page->call('submit');
        }

        $this->assertStringStartsWith('Too many', $alerts->sent[0][0]);
        $this->assertSame('danger', $alerts->sent[0][1]);
    }

    public function test_the_livewire_page_downloads_the_file(): void
    {
        $this->signedInAndConfirmed();

        Livewire::test(DataExportPage::class)
            ->call('submit')
            ->assertFileDownloaded('account-data-'.now()->format('Y-m-d').'.json');
    }

    public function test_the_livewire_page_sends_to_the_password_confirmation(): void
    {
        $this->actingAs($this->createUser());

        Livewire::test(DataExportPage::class)->call('submit')->assertRedirect(url('/confirm-password'));
    }

    #[WithFortresses('queued')]
    public function test_queued_it_e_mails_a_link_only_its_owner_opens(): void
    {
        Storage::fake();
        $user = $this->signedInAndConfirmed();

        $this->assertNull(app(ExportUserData::class)($user));

        $url = null;
        Notification::assertSentTo($user, DataExportReadyNotification::class, function (DataExportReadyNotification $notification) use (&$url) {
            $url = $notification->url;

            return true;
        });

        $this->get($url)->assertOk()->assertDownload('account-data-'.now()->format('Y-m-d').'.json');

        $this->flushSession();
        $this->actingAs($this->createUser());
        $this->get($url)->assertNotFound();
    }

    #[WithFortresses('queued')]
    public function test_queued_it_keeps_the_language_and_the_queue_of_who_asked(): void
    {
        Storage::fake();
        config(['guardian.queues.mail.queue' => 'mail']);
        $user = $this->signedInAndConfirmed();
        app()->setLocale('pt_BR');
        $job = new ExportUserDataJob($user, 'default');

        app()->setLocale('en');
        app()->call([$job, 'handle']);

        $this->assertSame('mail', $job->queue);
        Notification::assertSentTo($user, DataExportReadyNotification::class, fn (DataExportReadyNotification $notification) => $notification->locale === 'pt_BR');
    }

    #[WithFortresses('queuedOnTwoDomains')]
    public function test_queued_the_link_is_on_the_domain_of_who_asked(): void
    {
        Storage::fake();
        $user = $this->createUser();
        Guardian::setCurrentDomain('two.test');
        $job = new ExportUserDataJob($user, 'default');

        Guardian::setCurrentDomain(null);
        app()->call([$job, 'handle']);

        Notification::assertSentTo($user, DataExportReadyNotification::class, fn (DataExportReadyNotification $notification) => parse_url($notification->url, PHP_URL_HOST) === 'two.test');
    }

    #[WithFortresses('queued')]
    public function test_the_job_of_a_fortress_removed_meanwhile_does_nothing(): void
    {
        Storage::fake();
        $user = $this->createUser();

        app()->call([new ExportUserDataJob($user, 'removed'), 'handle']);

        Notification::assertNothingSent();
        $this->assertCount(0, Storage::allFiles('guardian/exports'));
    }

    #[WithFortresses('queued')]
    public function test_queued_files_go_with_the_account(): void
    {
        Storage::fake();
        $user = $this->signedInAndConfirmed();
        app(ExportUserData::class)($user);
        $other = $this->createUser();
        app()->call([new ExportUserDataJob($other, 'default'), 'handle']);

        $user->delete();

        $this->assertCount(1, Storage::allFiles('guardian/exports'));
    }

    public function test_the_job_of_an_account_deleted_meanwhile_is_dropped(): void
    {
        $this->assertTrue((new ExportUserDataJob($this->createUser(), 'default'))->deleteWhenMissingModels);
    }

    #[WithFortresses('queued')]
    public function test_queued_files_are_pruned_once_their_link_expires(): void
    {
        Storage::fake();
        app(ExportUserData::class)($this->signedInAndConfirmed());
        $this->assertCount(1, Storage::allFiles('guardian/exports'));

        $this->travel(25)->hours();
        $this->artisan('guardian:prune')->assertSuccessful();

        $this->assertCount(0, Storage::allFiles('guardian/exports'));
        $this->assertCount(0, Storage::directories('guardian/exports'));
    }

    #[WithFortresses('queued')]
    public function test_the_job_of_an_account_no_longer_let_in_does_nothing(): void
    {
        Storage::fake();
        $user = $this->createUser(['can_access' => false]);

        app()->call([new ExportUserDataJob($user, 'default'), 'handle']);

        Notification::assertNothingSent();
        $this->assertCount(0, Storage::allFiles('guardian/exports'));
    }

    #[WithFortresses('queued')]
    public function test_the_application_can_bind_its_own_ready_notification(): void
    {
        Storage::fake();
        $custom = new class('', 0) extends DataExportReadyNotification {};
        $this->app->bind(DataExportReadyNotification::class, fn ($app, array $parameters) => new ($custom::class)(...$parameters));
        $user = $this->createUser();

        app()->call([new ExportUserDataJob($user, 'default'), 'handle']);

        Notification::assertSentTo($user, $custom::class);
    }
}
