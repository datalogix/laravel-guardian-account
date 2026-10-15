<?php

namespace Datalogix\GuardianAccount\Tests\Feature;

use Datalogix\Guardian\Enums\IdentifierKey;
use Datalogix\Guardian\Exceptions\IdentifierColumnConfigurationException;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\FortressRegistry;
use Datalogix\GuardianAccount\AccountPlugin;
use Datalogix\GuardianAccount\Tests\TestCase;
use Datalogix\GuardianPluginKit\Exceptions\PasswordConfirmationConfigurationException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\DataProvider;

class FortressRegistryTest extends TestCase
{
    public static function pagesAskingForTheConfirmedPassword(): array
    {
        return [
            'emailChange' => ['emailChange', AccountPlugin::make(emailChange: true)],
            'accountDeletion' => ['accountDeletion', AccountPlugin::make(accountDeletion: true)],
            'dataExport' => ['dataExport', AccountPlugin::make(dataExport: true)],
        ];
    }

    #[DataProvider('pagesAskingForTheConfirmedPassword')]
    public function test_validate_throws_when_a_page_asks_for_a_confirmed_password_without_the_page(string $name, AccountPlugin $plugin): void
    {
        $registry = new FortressRegistry;
        $registry->register(Fortress::make()->id('default')->default()->login()->plugin($plugin));

        $this->expectException(PasswordConfirmationConfigurationException::class);
        $this->expectExceptionMessage(PasswordConfirmationConfigurationException::missing('default', $name)->getMessage());

        $registry->validate();
    }

    public static function pagesThatSendEmail(): array
    {
        return [
            'e-mail change' => [AccountPlugin::make(emailChange: true)],
            'queued data export' => [AccountPlugin::make(dataExportQueue: true)],
        ];
    }

    #[DataProvider('pagesThatSendEmail')]
    public function test_validate_throws_missing_email_column_for_a_page_that_sends_email(AccountPlugin $plugin): void
    {
        try {
            $this->registryForALoginOnlyTable($plugin)->validate();
            $this->fail('Expected IdentifierColumnConfigurationException to be thrown.');
        } catch (IdentifierColumnConfigurationException $exception) {
            $this->assertStringContainsString('[email]', $exception->getMessage());
        } finally {
            Schema::dropIfExists('account_login_only_users');
        }
    }

    public function test_an_export_made_right_away_does_not_need_an_email_column(): void
    {
        $this->expectNotToPerformAssertions();

        try {
            $this->registryForALoginOnlyTable(AccountPlugin::make(dataExport: true, accountDeletion: true))->validate();
        } finally {
            Schema::dropIfExists('account_login_only_users');
        }
    }

    /**
     * Has the login column but no email column.
     */
    protected function registryForALoginOnlyTable(AccountPlugin $plugin): FortressRegistry
    {
        Schema::create('account_login_only_users', function ($table) {
            $table->id();
            $table->string('login')->unique();
            $table->string('password');
        });

        $this->app['config']->set('auth.providers.account_login_only_users', ['driver' => 'eloquent', 'model' => AccountLoginOnlyUser::class]);
        $this->app['config']->set('auth.guards.login-only', ['driver' => 'session', 'provider' => 'account_login_only_users']);

        $registry = new FortressRegistry;
        $registry->register(
            Fortress::make()->id('default')->default()->guard('login-only')->identifierKey(IdentifierKey::Login)->login()->passwordConfirmation()->plugin($plugin)
        );

        return $registry;
    }
}

class AccountLoginOnlyUser extends Model
{
    protected $table = 'account_login_only_users';

    protected $guarded = [];
}
