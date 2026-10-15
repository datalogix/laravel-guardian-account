<?php

namespace Datalogix\GuardianAccount;

use BackedEnum;
use Closure;
use Datalogix\Guardian\Enums\Framework;
use Datalogix\Guardian\Features\Feature;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Datalogix\GuardianAccount\Features\AccountDeletionFeature;
use Datalogix\GuardianAccount\Features\AccountFeature;
use Datalogix\GuardianAccount\Features\DataExportFeature;
use Datalogix\GuardianAccount\Features\EmailChangeFeature;
use Datalogix\GuardianAccount\Framework\Inertia\Controllers\AccountController;
use Datalogix\GuardianAccount\Framework\Inertia\Controllers\ChangeEmailController;
use Datalogix\GuardianAccount\Framework\Inertia\Controllers\DataExportController;
use Datalogix\GuardianAccount\Framework\Inertia\Controllers\DeleteAccountController;
use Datalogix\GuardianAccount\Framework\Livewire\Pages\Account;
use Datalogix\GuardianAccount\Framework\Livewire\Pages\ChangeEmail;
use Datalogix\GuardianAccount\Framework\Livewire\Pages\DataExport;
use Datalogix\GuardianAccount\Framework\Livewire\Pages\DeleteAccount;
use Datalogix\GuardianAccount\Support\Prunables\DataExportsPrunable;
use Datalogix\GuardianPluginKit\AbstractPlugin;
use Datalogix\GuardianPluginKit\Exceptions\PasswordConfirmationConfigurationException;

/**
 * The pages where signed-in users manage their account, for a fortress: one instance each, made with
 * `AccountPlugin::make(...)`. `page` (the page listing the others), `emailChange`, `dataExport` and
 * `accountDeletion` turn each page on; the options prefixed by their name configure it, and turn it on too.
 */
class AccountPlugin extends AbstractPlugin
{
    protected Fortress $fortress;

    /**
     * @var array<string, mixed>
     */
    protected array $options;

    protected ?Closure $dataExportCollector = null;

    protected bool $dataExportQueued = false;

    protected ?Closure $accountDeleter = null;

    /**
     * Takes what `configure()` takes.
     */
    public function __construct(
        ?bool $page = null,
        string|Closure|array|false|null $pageRouteAction = null,
        ?string $pageRouteSlug = null,
        ?string $pageRouteName = null,
        BackedEnum|string|null $pageLayout = null,
        ?bool $emailChange = null,
        string|Closure|array|false|null $emailChangeRouteAction = null,
        ?string $emailChangeRouteSlug = null,
        ?string $emailChangeRouteName = null,
        string|Closure|null $emailChangeResponse = null,
        int|false|null $emailChangeMaxAttempts = null,
        BackedEnum|string|null $emailChangeLayout = null,
        ?bool $dataExport = null,
        string|Closure|array|false|null $dataExportRouteAction = null,
        ?string $dataExportRouteSlug = null,
        ?string $dataExportRouteName = null,
        string|Closure|null $dataExportResponse = null,
        int|false|null $dataExportMaxAttempts = null,
        BackedEnum|string|null $dataExportLayout = null,
        ?Closure $dataExportUsing = null,
        ?bool $dataExportQueue = null,
        ?bool $accountDeletion = null,
        string|Closure|array|false|null $accountDeletionRouteAction = null,
        ?string $accountDeletionRouteSlug = null,
        ?string $accountDeletionRouteName = null,
        string|Closure|null $accountDeletionResponse = null,
        BackedEnum|string|null $accountDeletionLayout = null,
        ?Closure $accountDeletionUsing = null,
    ) {
        $this->options = array_filter(get_defined_vars(), fn ($value) => $value !== null);
    }

    public function getId(): string
    {
        return 'account';
    }

    public static function for(Fortress $fortress): static
    {
        return $fortress->getPlugin(static::class);
    }

    public function register(Fortress $fortress): void
    {
        $this->fortress = $fortress;

        Guardian::registerPages(Framework::Livewire, [
            'account' => Account::class,
            'change-email' => ChangeEmail::class,
            'data-export' => DataExport::class,
            'delete-account' => DeleteAccount::class,
        ]);
        Guardian::registerPages(Framework::Inertia, [
            'account' => AccountController::class,
            'change-email' => ChangeEmailController::class,
            'data-export' => DataExportController::class,
            'delete-account' => DeleteAccountController::class,
        ]);

        $fortress->features([AccountFeature::class, EmailChangeFeature::class, DataExportFeature::class, AccountDeletionFeature::class]);

        $this->configure(...$this->options);

        // The pages it lists link back to it.
        $backUrl = fn (string $page) => $this->getAccountFeature()->hasFeature() && $this->fortress->isSignedInPage($page) && Guardian::isAuthenticated()
            ? $this->accountUrl()
            : null;

        $fortress
            ->pageProps('*', fn (Fortress $fortress, string $page) => ['accountUrl' => $backUrl($page)])
            ->slot('*.top', livewire: fn (string $page) => ($url = $backUrl($page)) ? view('guardian::back-to-account', ['url' => $url])->render() : '', inertia: 'BackToAccount')
            ->signedInPage('change-email', 'Change e-mail', order: 20)
            ->signedInPage('data-export', 'Export your data', order: 70)
            ->signedInPage('delete-account', 'Delete account', order: 80, danger: true)
            ->prunable('data-exports', DataExportsPrunable::class, fn () => $this->shouldQueueDataExport())
            ->sendsEmailsWhen('email-change', fn () => $this->getEmailChangeFeature()->hasFeature())
            ->sendsEmailsWhen('data-export', fn () => $this->shouldQueueDataExport());
    }

    public function validate(Fortress $fortress): void
    {
        if ($fortress->getPasswordConfirmationFeature()->hasFeature()) {
            return;
        }

        foreach (['emailChange' => $this->getEmailChangeFeature(), 'accountDeletion' => $this->getAccountDeletionFeature(), 'dataExport' => $this->getDataExportFeature()] as $name => $feature) {
            if ($feature->hasFeature()) {
                throw PasswordConfirmationConfigurationException::missing($fortress->getId(), $name);
            }
        }
    }

    /**
     * Only what is passed changes: calling it again keeps the rest. The e-mail changes when the link sent
     * to the new address is opened, and the old address is told of it. `dataExportUsing` adds the
     * data of the application: fn ($user, $fortress) => ['orders' => ...]; with `dataExportQueue`, the file
     * is made in the queue and its link sent by e-mail. `accountDeletionUsing` replaces `$user->delete()`,
     * to anonymize the user or delete its data too. Each page asks for the password to be confirmed first.
     */
    public function configure(
        ?bool $page = null,
        string|Closure|array|false|null $pageRouteAction = null,
        ?string $pageRouteSlug = null,
        ?string $pageRouteName = null,
        BackedEnum|string|null $pageLayout = null,
        ?bool $emailChange = null,
        string|Closure|array|false|null $emailChangeRouteAction = null,
        ?string $emailChangeRouteSlug = null,
        ?string $emailChangeRouteName = null,
        string|Closure|null $emailChangeResponse = null,
        int|false|null $emailChangeMaxAttempts = null,
        BackedEnum|string|null $emailChangeLayout = null,
        ?bool $dataExport = null,
        string|Closure|array|false|null $dataExportRouteAction = null,
        ?string $dataExportRouteSlug = null,
        ?string $dataExportRouteName = null,
        string|Closure|null $dataExportResponse = null,
        int|false|null $dataExportMaxAttempts = null,
        BackedEnum|string|null $dataExportLayout = null,
        ?Closure $dataExportUsing = null,
        ?bool $dataExportQueue = null,
        ?bool $accountDeletion = null,
        string|Closure|array|false|null $accountDeletionRouteAction = null,
        ?string $accountDeletionRouteSlug = null,
        ?string $accountDeletionRouteName = null,
        string|Closure|null $accountDeletionResponse = null,
        BackedEnum|string|null $accountDeletionLayout = null,
        ?Closure $accountDeletionUsing = null,
    ): static {
        $this->configurePage($this->getAccountFeature(), $page, [$pageRouteAction, $pageRouteSlug, $pageRouteName, null, null, $pageLayout]);
        $this->configurePage($this->getEmailChangeFeature(), $emailChange, [$emailChangeRouteAction, $emailChangeRouteSlug, $emailChangeRouteName, $emailChangeResponse, $emailChangeMaxAttempts, $emailChangeLayout]);
        $this->configurePage($this->getDataExportFeature(), $dataExport ?? (($dataExportUsing ?? $dataExportQueue) !== null ? true : null), [$dataExportRouteAction, $dataExportRouteSlug, $dataExportRouteName, $dataExportResponse, $dataExportMaxAttempts, $dataExportLayout]);
        $this->configurePage($this->getAccountDeletionFeature(), $accountDeletion ?? ($accountDeletionUsing !== null ? true : null), [$accountDeletionRouteAction, $accountDeletionRouteSlug, $accountDeletionRouteName, $accountDeletionResponse, null, $accountDeletionLayout]);

        $this->dataExportCollector = $dataExportUsing ?? $this->dataExportCollector;
        $this->dataExportQueued = $dataExportQueue ?? $this->dataExportQueued;
        $this->accountDeleter = $accountDeletionUsing ?? $this->accountDeleter;

        return $this;
    }

    /**
     * @param  array<int, mixed>  $options  Those of `Feature::configure()`.
     */
    protected function configurePage(Feature $feature, ?bool $on, array $options): void
    {
        if ($on === false) {
            $options[0] = false;
        }

        if ($on !== null || array_filter($options, fn ($option) => $option !== null) !== []) {
            $feature->configure(...$options);
        }
    }

    public function getFortress(): Fortress
    {
        return $this->fortress;
    }

    public function getAccountFeature(): AccountFeature
    {
        return $this->fortress->getFeature(AccountFeature::class);
    }

    public function accountUrl(): ?string
    {
        return $this->getAccountFeature()->getUrl();
    }

    public function getEmailChangeFeature(): EmailChangeFeature
    {
        return $this->fortress->getFeature(EmailChangeFeature::class);
    }

    public function emailChangeUrl(): ?string
    {
        return $this->getEmailChangeFeature()->getUrl();
    }

    public function getDataExportFeature(): DataExportFeature
    {
        return $this->fortress->getFeature(DataExportFeature::class);
    }

    public function getDataExportCollector(): ?Closure
    {
        return $this->dataExportCollector;
    }

    public function shouldQueueDataExport(): bool
    {
        return $this->getDataExportFeature()->hasFeature() && $this->dataExportQueued;
    }

    public function dataExportUrl(): ?string
    {
        return $this->getDataExportFeature()->getUrl();
    }

    public function getAccountDeletionFeature(): AccountDeletionFeature
    {
        return $this->fortress->getFeature(AccountDeletionFeature::class);
    }

    public function getAccountDeleter(): ?Closure
    {
        return $this->accountDeleter;
    }

    public function accountDeletionUrl(): ?string
    {
        return $this->getAccountDeletionFeature()->getUrl();
    }
}
