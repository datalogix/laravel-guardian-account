<?php

namespace Datalogix\GuardianAccount\Tests\Feature;

use Datalogix\Guardian\Enums\Identifier;
use Datalogix\Guardian\Exceptions\IdentifierConfigurationException;
use Datalogix\Guardian\Exceptions\PasswordConfirmationConfigurationException;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\FortressRegistry;
use Datalogix\GuardianAccount\AccountPlugin;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

test('validate throws when the e-mail change asks for a confirmed password without the page', function () {
    $registry = new FortressRegistry;
    $registry->register(Fortress::make()->id('default')->default()->login()->plugin(AccountPlugin::make(changeEmail: true)));

    expect(fn () => $registry->validate())->toThrow(
        PasswordConfirmationConfigurationException::class,
        PasswordConfirmationConfigurationException::missing('default', 'changeEmail')->getMessage(),
    );
});

test('validate throws missing email column for the e-mail change', function () {
    try {
        registryForALoginOnlyTable(AccountPlugin::make(changeEmail: true))->validate();
        $this->fail('Expected IdentifierConfigurationException to be thrown.');
    } catch (IdentifierConfigurationException $exception) {
        expect($exception->getMessage())->toContain('[email]');
    } finally {
        Schema::dropIfExists('account_login_only_users');
    }
});

/**
 * Has the login column but no email column.
 */
function registryForALoginOnlyTable(AccountPlugin $plugin): FortressRegistry
{
    Schema::create('account_login_only_users', function ($table) {
        $table->id();
        $table->string('login')->unique();
        $table->string('password');
    });

    config()->set('auth.providers.account_login_only_users', ['driver' => 'eloquent', 'model' => AccountLoginOnlyUser::class]);
    config()->set('auth.guards.login-only', ['driver' => 'session', 'provider' => 'account_login_only_users']);

    $registry = new FortressRegistry;
    $registry->register(
        Fortress::make()->id('default')->default()->guard('login-only')->identifierType(Identifier::LoginName)->login()->passwordConfirmation()->plugin($plugin)
    );

    return $registry;
}

class AccountLoginOnlyUser extends Model
{
    protected $table = 'account_login_only_users';

    protected $guarded = [];
}
