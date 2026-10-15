<?php

namespace Datalogix\GuardianAccount\Tests\Feature\Auth;

use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Datalogix\GuardianAccount\AccountPlugin;
use Datalogix\GuardianAccount\Tests\TestCase;
use Datalogix\GuardianPluginKit\Testing\Attributes\WithFortresses;

class AccountTest extends TestCase
{
    protected function fortresses(): array
    {
        return [
            Fortress::make()->basic()->passwordUpdate()
                ->plugin(AccountPlugin::make(page: true, emailChange: true, dataExport: true, accountDeletion: true)),
        ];
    }

    protected function withoutAccountPage(): array
    {
        return [Fortress::make()->basic()->passwordUpdate()->plugin(AccountPlugin::make())];
    }

    public function test_the_pages_are_linked_among_the_core_ones(): void
    {
        $links = Guardian::getSignedInPages();

        $this->assertSame(['update-password', 'change-email', 'data-export', 'delete-account'], array_column($links, 'page'));
        $this->assertSame(url('/account/delete'), $links[3]['url']);
        $this->assertSame([false, false, false, true], array_column($links, 'danger'));
    }

    public function test_the_links_are_translated(): void
    {
        app()->setLocale('pt_BR');

        $this->assertSame('Excluir conta', Guardian::getSignedInPages()[3]['label']);
    }

    public function test_the_account_page_lists_them(): void
    {
        $this->actingAs($this->createUser())->get('/account')->assertOk()
            ->assertSee(url('/account/password'))
            ->assertSee(url('/account/email'))
            ->assertSee(url('/account/export'))
            ->assertSee(url('/account/delete'));
    }

    public function test_the_account_page_is_for_signed_in_users(): void
    {
        $this->get('/account')->assertRedirect(url('/login'));
    }

    public function test_the_account_page_is_not_listed_but_uses_the_signed_in_layout(): void
    {
        $fortress = Guardian::getDefaultFortress();

        $this->assertSame(url('/account'), AccountPlugin::get()->accountUrl());
        $this->assertFalse($fortress->isSignedInPage('account'));
        $this->assertTrue($fortress->usesSignedInLayout('account'));
    }

    #[WithFortresses('withoutAccountPage')]
    public function test_the_account_page_is_off_by_default(): void
    {
        $this->assertNull(AccountPlugin::get()->accountUrl());
        $this->assertFalse(AccountPlugin::for(Guardian::getDefaultFortress())->getAccountFeature()->hasFeature());
    }

    public function test_they_are_account_pages(): void
    {
        $fortress = Guardian::getDefaultFortress();

        foreach (['change-email', 'data-export', 'delete-account'] as $page) {
            $this->assertTrue($fortress->isSignedInPage($page));
            $this->assertTrue($fortress->usesSignedInLayout($page));
        }
    }

    public function test_a_link_is_removed(): void
    {
        $fortress = Guardian::getDefaultFortress()->withoutSignedInPage('data-export');

        $this->assertSame(['update-password', 'change-email', 'delete-account'], array_column($fortress->getSignedInPages(), 'page'));
        $this->assertFalse($fortress->isSignedInPage('data-export'));
        $this->assertTrue($fortress->usesSignedInLayout('data-export'));
    }

    public function test_a_page_that_is_off_is_not_linked(): void
    {
        AccountPlugin::get()->configure(dataExport: false);

        $this->assertNotContains('data-export', array_column(Guardian::getSignedInPages(), 'page'));
    }

    public function test_the_listed_pages_link_back_to_the_account(): void
    {
        $this->actingAs($this->createUser());

        $this->get('/account/email')->assertOk()->assertSeeInOrder([
            '<a href="'.url('/account').'">back to account</a>',
            'guardian test page: change-email',
        ], false);
    }

    public function test_the_account_page_does_not_link_back_to_itself(): void
    {
        $this->actingAs($this->createUser())->get('/account')->assertOk()->assertDontSee('back to account');
    }

    public function test_a_page_that_is_not_listed_does_not_link_back(): void
    {
        $this->actingAs($this->createUser());

        $this->get(Guardian::getPasswordConfirmationFeature()->getUrl())->assertOk()->assertDontSee('back to account');
    }

    public function test_a_removed_page_does_not_link_back(): void
    {
        Guardian::getDefaultFortress()->withoutSignedInPage('change-email');
        $this->actingAs($this->createUser());

        $this->get('/account/email')->assertOk()->assertDontSee('back to account');
    }

    #[WithFortresses('withoutAccountPage')]
    public function test_without_the_account_page_there_is_nowhere_to_go_back(): void
    {
        $this->actingAs($this->createUser());

        $this->get('/account/password')->assertOk()->assertDontSee('back to account');
    }

    public function test_the_page_props_give_the_url_only_on_a_listed_page_to_a_signed_in_user(): void
    {
        $fortress = Guardian::getDefaultFortress();

        $this->assertSame(['accountUrl' => null], $fortress->getPageProps('change-email'));

        $this->actingAs($this->createUser());

        $this->assertSame(['accountUrl' => url('/account')], $fortress->getPageProps('change-email'));
        $this->assertSame(['accountUrl' => null], $fortress->getPageProps('account'));
        $this->assertSame(['accountUrl' => null], $fortress->getPageProps('login'));
    }
}
