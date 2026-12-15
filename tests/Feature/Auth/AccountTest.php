<?php

namespace Datalogix\GuardianAccount\Tests\Feature\Auth;

use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Datalogix\GuardianAccount\AccountPlugin;

use function Orchestra\Testbench\Pest\defineEnvironment;

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [
        Fortress::make()->basic()
            ->plugin(AccountPlugin::make(account: true, changeEmail: true)),
    ]);
});

test('the pages are linked in order', function () {
    $links = Guardian::getAuthenticatedPages();

    expect(array_column($links, 'page'))->toBe(['update-password', 'change-email']);
    expect($links[1]['url'])->toBe(url('/account/email'));
    expect(array_column($links, 'isDangerous'))->toBe([false, false]);
});

test('the links are translated', function () {
    app()->setLocale('pt_BR');

    expect(Guardian::getAuthenticatedPages()[1]['label'])->toBe('Alterar e-mail');
});

test('the account page lists them', function () {
    $this->actingAs($this->createUser())->get('/account')->assertOk()
        ->assertSee(url('/account/password'))
        ->assertSee(url('/account/email'));
})->group('livewire');

test('the account page is for logged in users', function () {
    $this->get('/account')->assertRedirect(url('/login'));
});

test('the account page is not listed but uses the authenticated layout', function () {
    $fortress = Guardian::getDefaultFortress();

    expect(AccountPlugin::get()->getAccountUrl())->toBe(url('/account'));
    expect($fortress->isAuthenticatedPage('account'))->toBeFalse();
    expect($fortress->usesAuthenticatedLayout('account'))->toBeTrue();
});

test('they are account pages', function () {
    $fortress = Guardian::getDefaultFortress();

    foreach (['update-password', 'change-email'] as $page) {
        expect($fortress->isAuthenticatedPage($page))->toBeTrue();
        expect($fortress->usesAuthenticatedLayout($page))->toBeTrue();
    }
});

test('a link is removed', function () {
    $fortress = Guardian::getDefaultFortress()->withoutAuthenticatedPage('change-email');

    expect(array_column($fortress->getAuthenticatedPages(), 'page'))->toBe(['update-password']);
    expect($fortress->isAuthenticatedPage('change-email'))->toBeFalse();
    expect($fortress->usesAuthenticatedLayout('change-email'))->toBeTrue();
});

test('a page that is off is not linked', function () {
    AccountPlugin::get()->configure(changeEmail: false);

    expect(array_column(Guardian::getAuthenticatedPages(), 'page'))->not->toContain('change-email');
});

test('the listed pages link back to the account', function () {
    $this->actingAs($this->createUser());
    Guardian::markPasswordConfirmed();

    $this->get('/account/email')->assertOk()->assertSeeInOrder([
        '<a href="'.url('/account').'">back to account</a>',
        'guardian test page: change-email',
    ], false);
})->group('livewire');

test('the account page does not link back to itself', function () {
    $this->actingAs($this->createUser())->get('/account')->assertOk()->assertDontSee('back to account');
});

test('a page that is not listed does not link back', function () {
    $this->actingAs($this->createUser());

    $this->get(Guardian::getConfirmPasswordFeature()->getUrl())->assertOk()->assertDontSee('back to account');
});

test('a removed page does not link back', function () {
    Guardian::getDefaultFortress()->withoutAuthenticatedPage('change-email');
    $this->actingAs($this->createUser());
    Guardian::markPasswordConfirmed();

    $this->get('/account/email')->assertOk()->assertDontSee('back to account');
});

test('the page props give the url only on a listed page to a logged in user', function () {
    $fortress = Guardian::getDefaultFortress();

    expect($fortress->getPageProps('change-email'))->toBe(['accountUrl' => null]);

    $this->actingAs($this->createUser());

    expect($fortress->getPageProps('change-email'))->toBe(['accountUrl' => url('/account')]);
    expect($fortress->getPageProps('account'))->toBe(['accountUrl' => null]);
    expect($fortress->getPageProps('login'))->toBe(['accountUrl' => null]);
});

it('knows its fortress', function () {
    expect(AccountPlugin::get()->getFortress())->toBe(Guardian::getDefaultFortress());
});

test('the account page responds with nothing of its own and is not limited', function () {
    expect(AccountPlugin::get()->getAccountFeature()->getResponse())->toBe('');
    expect(AccountPlugin::get()->getAccountFeature()->getMaxAttempts())->toBeFalse();
});
