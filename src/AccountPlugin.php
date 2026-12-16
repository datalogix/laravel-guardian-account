<?php

namespace Datalogix\GuardianAccount;

use BackedEnum;
use Closure;
use Datalogix\Guardian\AbstractPlugin;
use Datalogix\Guardian\Enums\Framework;
use Datalogix\Guardian\Events\AccountEventRecorded;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Support\Database\UserAttributes;
use Datalogix\GuardianAccount\Exceptions\AccountConfigurationException;
use Datalogix\GuardianAccount\Features\AccountFeature;
use Datalogix\GuardianAccount\Features\ChangeEmailFeature;
use Datalogix\GuardianAccount\Features\ProfileFeature;
use Datalogix\GuardianAccount\Features\UndoEmailChangeFeature;
use Datalogix\GuardianAccount\Features\UpdatePasswordFeature;
use Datalogix\GuardianAccount\Framework\Inertia\Controllers\AccountController;
use Datalogix\GuardianAccount\Framework\Inertia\Controllers\ChangeEmailController;
use Datalogix\GuardianAccount\Framework\Inertia\Controllers\ProfileController;
use Datalogix\GuardianAccount\Framework\Inertia\Controllers\UndoEmailChangeController;
use Datalogix\GuardianAccount\Framework\Inertia\Controllers\UpdatePasswordController;
use Datalogix\GuardianAccount\Framework\Livewire\Pages\Account;
use Datalogix\GuardianAccount\Framework\Livewire\Pages\ChangeEmail;
use Datalogix\GuardianAccount\Framework\Livewire\Pages\Profile;
use Datalogix\GuardianAccount\Framework\Livewire\Pages\UndoEmailChange;
use Datalogix\GuardianAccount\Framework\Livewire\Pages\UpdatePassword;
use Datalogix\GuardianAccount\Http\Middleware\ApplyProfileLocale;
use DateTimeZone;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * The pages where logged-in users manage their account, for a fortress: one instance each, made with
 * `AccountPlugin::make(...)`. `account` (the page listing the others) and `changeEmail` turn each page on; the
 * options prefixed by their name configure it, and turn it on too.
 * `updatePassword` is on unless turned off with `updatePassword: false`. `profile` turns on the profile:
 * the name, the language among `profileLocales`, the time zone with `profileTimezone` and the photo with
 * `profileAvatar`.
 */
class AccountPlugin extends AbstractPlugin
{
    /**
     * @var array<string, string>
     */
    protected array $profileLocales = [];

    protected bool $profileTimezone = false;

    protected bool $profileAvatar = false;

    protected ?Closure $profileRules = null;

    protected ?Closure $profileUsing = null;

    protected int|false $changeEmailUndoDays = 3;

    public function getId(): string
    {
        return 'account';
    }

    protected function setUp(Fortress $fortress): void
    {
        Guardian::registerPages(Framework::Livewire, [
            'account' => Account::class,
            'profile' => Profile::class,
            'update-password' => UpdatePassword::class,
            'change-email' => ChangeEmail::class,
            'undo-email-change' => UndoEmailChange::class,
        ]);
        Guardian::registerPages(Framework::Inertia, [
            'account' => AccountController::class,
            'profile' => ProfileController::class,
            'update-password' => UpdatePasswordController::class,
            'change-email' => ChangeEmailController::class,
            'undo-email-change' => UndoEmailChangeController::class,
        ]);

        $fortress->features([AccountFeature::class, ProfileFeature::class, UpdatePasswordFeature::class, ChangeEmailFeature::class, UndoEmailChangeFeature::class]);

        $this->getUpdatePasswordFeature()->configure();
        $this->getUndoEmailChangeFeature()->configure();

        // The pages it lists link back to it.
        $backUrl = fn (string $page): ?string => $this->getAccountFeature()->isEnabled() && $this->fortress->isAuthenticatedPage($page) && Guardian::isAuthenticated()
            ? $this->getAccountUrl()
            : null;

        $fortress
            ->pageProps('*', 'account', fn (string $page): array => ['accountUrl' => $backUrl($page)])
            ->slot('*.top', 'account', livewire: fn (string $page) => ($url = $backUrl($page)) ? view('guardian::back-to-account', ['url' => $url])->render() : '', inertia: 'BackToAccount') // @phpstan-ignore argument.type (a view of the guardian namespace, registered at runtime)
            ->authenticatedPage('profile', 'Profile', order: 5)
            ->authenticatedPage('update-password', 'Update password', order: 10)
            ->authenticatedPage('change-email', 'Change e-mail', order: 20)
            // Persistent: a Livewire page keeps the language on each of its requests.
            ->middleware([ApplyProfileLocale::class], isPersistent: true)
            ->migration(dirname(__DIR__).'/database/migrations/2026_01_01_000100_add_profile_columns_to_users_table.php', fn (): bool => $this->usesUserColumns())
            ->sendsEmailsWhen('email-change', fn (): bool => $this->getChangeEmailFeature()->isEnabled());
    }

    public function validate(Fortress $fortress): void
    {
        if ($this->getChangeEmailFeature()->isEnabled()) {
            $fortress->ensurePasswordConfirmation('changeEmail');

            // The old address is told only through the account event: with nothing listening, the e-mail changes silently.
            if (! Event::hasListeners(AccountEventRecorded::class)) {
                throw AccountConfigurationException::emailChangeNotTold($fortress->getId());
            }
        }

        // Undoing replaces the password, which only a reset gives back.
        if ($this->undoesEmailChanges() && (! $fortress->getForgotPasswordFeature()->isEnabled() || ! $fortress->getResetPasswordFeature()->isEnabled())) {
            throw AccountConfigurationException::undoWithoutPasswordReset($fortress->getId());
        }
    }

    /**
     * Only what is passed changes: calling it again keeps the rest. The e-mail changes when the link sent
     * to the new address is opened, and the old address is told of it, with a link that undoes it for
     * `changeEmailUndoDays` (3, or `false` for none); its page asks for the password to be confirmed first. The password update asks for the current one instead, and the profile for nothing.
     * `profileRules` gives the rules of the fields of the application, by name: fn ($user, $fortress) => ['phone' =>
     * [...]]; they come from the `profile.fields` slot and are saved as attributes of the user, or by
     * `profileUsing`: fn ($user, array $fields, $fortress) => ..., before the user is saved.
     *
     * @param  string|Closure|array<int, string>|false|null  $accountRouteAction
     * @param  list<string>|null  $accountAliases
     * @param  string|Closure|array<int, string>|false|null  $updatePasswordRouteAction
     * @param  list<string>|null  $updatePasswordAliases
     * @param  string|Closure|array<int, string>|false|null  $changeEmailRouteAction
     * @param  list<string>|null  $changeEmailAliases
     * @param  string|Closure|array<int, string>|false|null  $profileRouteAction
     * @param  list<string>|null  $profileAliases
     * @param  array<string, string>|null  $profileLocales
     */
    public function configure(
        ?bool $account = null,
        string|Closure|array|false|null $accountRouteAction = null,
        ?string $accountRouteSlug = null,
        ?string $accountRouteName = null,
        BackedEnum|string|null $accountLayout = null,
        ?array $accountAliases = null,
        ?bool $updatePassword = null,
        string|Closure|array|false|null $updatePasswordRouteAction = null,
        ?string $updatePasswordRouteSlug = null,
        ?string $updatePasswordRouteName = null,
        string|Closure|null $updatePasswordResponse = null,
        int|false|null $updatePasswordMaxAttempts = null,
        BackedEnum|string|null $updatePasswordLayout = null,
        ?array $updatePasswordAliases = null,
        ?bool $changeEmail = null,
        string|Closure|array|false|null $changeEmailRouteAction = null,
        ?string $changeEmailRouteSlug = null,
        ?string $changeEmailRouteName = null,
        string|Closure|null $changeEmailResponse = null,
        int|false|null $changeEmailMaxAttempts = null,
        BackedEnum|string|null $changeEmailLayout = null,
        ?array $changeEmailAliases = null,
        int|false|null $changeEmailUndoDays = null,
        ?bool $profile = null,
        string|Closure|array|false|null $profileRouteAction = null,
        ?string $profileRouteSlug = null,
        ?string $profileRouteName = null,
        string|Closure|null $profileResponse = null,
        int|false|null $profileMaxAttempts = null,
        BackedEnum|string|null $profileLayout = null,
        ?array $profileAliases = null,
        ?array $profileLocales = null,
        ?bool $profileTimezone = null,
        ?bool $profileAvatar = null,
        ?Closure $profileRules = null,
        ?Closure $profileUsing = null,
    ): static {
        $this->configureFeature($this->getAccountFeature(), $account, $accountRouteAction, $accountRouteSlug, $accountRouteName, layout: $accountLayout, aliases: $accountAliases);
        $this->configureFeature($this->getUpdatePasswordFeature(), $updatePassword, $updatePasswordRouteAction, $updatePasswordRouteSlug, $updatePasswordRouteName, $updatePasswordResponse, $updatePasswordMaxAttempts, $updatePasswordLayout, $updatePasswordAliases);
        $this->configureFeature($this->getChangeEmailFeature(), $changeEmail, $changeEmailRouteAction, $changeEmailRouteSlug, $changeEmailRouteName, $changeEmailResponse, $changeEmailMaxAttempts, $changeEmailLayout, $changeEmailAliases);
        $this->configureFeature($this->getProfileFeature(), $profile ?? (($profileLocales ?? $profileTimezone ?? $profileAvatar ?? $profileRules ?? $profileUsing) !== null ? true : null), $profileRouteAction, $profileRouteSlug, $profileRouteName, $profileResponse, $profileMaxAttempts, $profileLayout, $profileAliases);

        $this->profileLocales = $profileLocales ?? $this->profileLocales;
        $this->profileTimezone = $profileTimezone ?? $this->profileTimezone;
        $this->profileAvatar = $profileAvatar ?? $this->profileAvatar;
        $this->profileRules = $profileRules ?? $this->profileRules;
        $this->profileUsing = $profileUsing ?? $this->profileUsing;
        $this->changeEmailUndoDays = $changeEmailUndoDays ?? $this->changeEmailUndoDays;

        return $this;
    }

    public function getAccountFeature(): AccountFeature
    {
        return $this->fortress->getFeature(AccountFeature::class);
    }

    public function getAccountUrl(): ?string
    {
        return $this->getAccountFeature()->getUrl();
    }

    public function getProfileFeature(): ProfileFeature
    {
        return $this->fortress->getFeature(ProfileFeature::class);
    }

    public function getProfileUrl(): ?string
    {
        return $this->getProfileFeature()->getUrl();
    }

    /**
     * The languages users choose from, by code: none leaves the language out of the profile.
     *
     * @return array<string, string>
     */
    public function getProfileLocales(): array
    {
        return $this->getProfileFeature()->isEnabled() ? $this->profileLocales : [];
    }

    public function profileHasTimezone(): bool
    {
        return $this->getProfileFeature()->isEnabled() && $this->profileTimezone;
    }

    /**
     * For the application's own routes: the language of the profile, as the routes of the fortress have it.
     */
    public function getProfileLocaleMiddleware(): string
    {
        return ApplyProfileLocale::class;
    }

    public function profileHasAvatar(): bool
    {
        return $this->getProfileFeature()->isEnabled() && $this->profileAvatar;
    }

    public function usesProfileColumns(): bool
    {
        return $this->getProfileLocales() !== [] || $this->profileHasTimezone() || $this->profileHasAvatar();
    }

    /**
     * Whether the migration of the plugin is needed: the profile keeps its options there, and the e-mail
     * change how long it can still be undone.
     */
    public function usesUserColumns(): bool
    {
        return $this->usesProfileColumns() || $this->undoesEmailChanges();
    }

    public function profileLocaleColumn(): string
    {
        return config('guardian-account.columns.locale') ?? 'locale';
    }

    public function profileTimezoneColumn(): string
    {
        return config('guardian-account.columns.timezone') ?? 'timezone';
    }

    public static function profileAvatarColumn(): string
    {
        return config('guardian-account.columns.avatar_path') ?? 'avatar_path';
    }

    public static function profileAvatarDisk(): string
    {
        return config('guardian-account.profile.avatar_disk') ?? 'public';
    }

    public static function profileAvatarDirectory(): string
    {
        return trim(config('guardian-account.profile.avatar_directory') ?? 'avatars', '/');
    }

    public static function profileAvatarMaxSize(): int
    {
        return (int) (config('guardian-account.profile.avatar_max_size') ?? 1024);
    }

    /**
     * The path of the photo on its disk, only when it is one the profile stored: a value put there another way
     * is not read, nor deleted.
     */
    public static function profileAvatarPathOf(mixed $user): ?string
    {
        $path = $user instanceof Model ? UserAttributes::get($user, static::profileAvatarColumn()) : null;

        return is_string($path) && str_starts_with($path, static::profileAvatarDirectory().'/') && ! str_contains($path, '..') ? $path : null;
    }

    public function getProfileAvatarUrl(mixed $user): ?string
    {
        $path = $this->profileHasAvatar() ? static::profileAvatarPathOf($user) : null;

        return $path === null ? null : Storage::disk(static::profileAvatarDisk())->url($path);
    }

    /**
     * @return array<string, mixed>
     */
    public function getProfileRules(Model $user): array
    {
        return $this->profileRules instanceof Closure ? (array) ($this->profileRules)($user, $this->fortress) : [];
    }

    /**
     * The fields of the application, by name: the rules of what is inside one, like `address.city` or `tags.*`,
     * are of the field itself.
     *
     * @return list<string>
     */
    public function getProfileFields(Model $user): array
    {
        return array_values(array_unique(array_map(fn (string $name): string => Str::before($name, '.'), array_keys($this->getProfileRules($user)))));
    }

    public function getProfileUsing(): ?Closure
    {
        return $this->profileUsing;
    }

    /**
     * What the profile shows: the name, the language and time zone (null when the fortress doesn't offer
     * them), and the fields of the application.
     *
     * @return array{name: mixed, locale: ?string, timezone: ?string, avatar: ?string, fields: array<string, mixed>}
     */
    public function getProfileValues(Model $user): array
    {
        $fields = [];

        foreach ($this->getProfileFields($user) as $field) {
            $fields[$field] = UserAttributes::get($user, $field);
        }

        return [
            'name' => UserAttributes::get($user, 'name'),
            'locale' => $this->getProfileLocaleOf($user),
            'timezone' => $this->getProfileTimezoneOf($user),
            'avatar' => $this->getProfileAvatarUrl($user),
            'fields' => $fields,
        ];
    }

    /**
     * Only one the fortress still offers: a language taken out of `profileLocales` falls back to the default.
     */
    public function getProfileLocaleOf(mixed $user): ?string
    {
        if (! $user instanceof Model || $this->getProfileLocales() === []) {
            return null;
        }

        $locale = UserAttributes::get($user, $this->profileLocaleColumn());

        return is_string($locale) && array_key_exists($locale, $this->profileLocales) ? $locale : null;
    }

    public function getProfileTimezoneOf(mixed $user): ?string
    {
        if (! $user instanceof Model || ! $this->profileHasTimezone()) {
            return null;
        }

        $timezone = UserAttributes::get($user, $this->profileTimezoneColumn());

        return is_string($timezone) && in_array($timezone, DateTimeZone::listIdentifiers(DateTimeZone::ALL_WITH_BC), true) ? $timezone : null;
    }

    /**
     * The time zones, grouped by region: ['America' => ['America/Sao_Paulo' => 'Sao Paulo', ...], ...].
     *
     * @return array<string, array<string, string>>
     */
    public static function profileTimezones(): array
    {
        $groups = [];

        foreach (DateTimeZone::listIdentifiers() as $timezone) {
            $region = Str::before($timezone, '/');
            $groups[$region][$timezone] = str_replace(['/', '_'], [' / ', ' '], Str::after($timezone, '/'));
        }

        return $groups;
    }

    public function getUpdatePasswordFeature(): UpdatePasswordFeature
    {
        return $this->fortress->getFeature(UpdatePasswordFeature::class);
    }

    public function getUpdatePasswordUrl(): ?string
    {
        return $this->getUpdatePasswordFeature()->getUrl();
    }

    public function getChangeEmailFeature(): ChangeEmailFeature
    {
        return $this->fortress->getFeature(ChangeEmailFeature::class);
    }

    public function getChangeEmailUrl(): ?string
    {
        return $this->getChangeEmailFeature()->getUrl();
    }

    public function getUndoEmailChangeFeature(): UndoEmailChangeFeature
    {
        return $this->fortress->getFeature(UndoEmailChangeFeature::class);
    }

    public function undoesEmailChanges(): bool
    {
        return $this->changeEmailUndoDays !== false && $this->getChangeEmailFeature()->isEnabled();
    }

    public static function emailChangeUndoColumn(): string
    {
        return config('guardian-account.columns.email_change_undo_until') ?? 'email_change_undo_until';
    }

    public function getChangeEmailUndoDays(): int
    {
        return max(1, (int) $this->changeEmailUndoDays);
    }
}
