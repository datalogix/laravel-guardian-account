<?php

namespace Datalogix\GuardianAccount\Tests\Feature;

use Closure;
use Datalogix\Guardian\Enums\Identifier;
use Datalogix\Guardian\Events\AccountEventRecorded;
use Datalogix\Guardian\Exceptions\IdentifierConfigurationException;
use Datalogix\Guardian\Exceptions\PasswordConfirmationConfigurationException;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\FortressRegistry;
use Datalogix\GuardianAccount\AccountPlugin;
use Datalogix\GuardianAccount\Exceptions\AccountConfigurationException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Schema;

test('validate throws when the e-mail change asks for a confirmed password without the page', function () {
    $registry = new FortressRegistry;
    $registry->register(Fortress::make()->id('default')->default()->login()->plugin(AccountPlugin::make(changeEmail: true)));

    expect(fn () => $registry->validate())->toThrow(
        PasswordConfirmationConfigurationException::class,
        PasswordConfirmationConfigurationException::missing('default', 'changeEmail')->getMessage(),
    );
});

test('validate throws when nothing tells the old address of an e-mail change', function () {
    Event::forget(AccountEventRecorded::class);
    $registry = new FortressRegistry;
    $registry->register(Fortress::make()->basic()->default()->plugin(AccountPlugin::make(changeEmail: true)));

    expect(fn () => $registry->validate(checksSchema: false))->toThrow(
        AccountConfigurationException::class,
        AccountConfigurationException::emailChangeNotTold('default')->getMessage(),
    );
});

test('validate lets a fortress without the e-mail change have nothing telling it', function () {
    Event::forget(AccountEventRecorded::class);
    $registry = new FortressRegistry;
    $registry->register(Fortress::make()->basic()->default()->plugin(AccountPlugin::make(account: true)));

    $registry->validate(checksSchema: false);

    expect(AccountPlugin::for($registry->get('default'))->getChangeEmailFeature()->isEnabled())->toBeFalse();
});

test('validate throws when undoing the e-mail change has no password reset to choose a new password', function (Closure $withoutReset) {
    $registry = new FortressRegistry;
    $registry->register($withoutReset(Fortress::make()->basic()->default()->plugin(AccountPlugin::make(changeEmail: true))));

    expect(fn () => $registry->validate(checksSchema: false))->toThrow(
        AccountConfigurationException::class,
        AccountConfigurationException::undoWithoutPasswordReset('default')->getMessage(),
    );
})->with([
    'no forgot-password page' => [fn (Fortress $fortress): Fortress => $fortress->passwordReset(forgotPasswordRouteAction: false)],
    'no reset page' => [fn (Fortress $fortress): Fortress => $fortress->passwordReset(resetPasswordRouteAction: false)],
]);

test('validate lets the e-mail change without undoing go without a password reset', function () {
    $registry = new FortressRegistry;
    $registry->register(Fortress::make()->basic()->default()->passwordReset(forgotPasswordRouteAction: false, resetPasswordRouteAction: false)
        ->plugin(AccountPlugin::make(changeEmail: true, changeEmailUndoDays: false)));

    $registry->validate(checksSchema: false);

    expect(AccountPlugin::for($registry->get('default'))->undoesEmailChanges())->toBeFalse();
});

test('validate throws missing email column for the e-mail change', function () {
    try {
        // Without undoing, which needs a password reset this guard has no broker for.
        registryForALoginOnlyTable(AccountPlugin::make(changeEmail: true, changeEmailUndoDays: false))->validate();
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
