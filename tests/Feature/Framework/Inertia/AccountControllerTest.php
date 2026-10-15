<?php

namespace Datalogix\GuardianAccount\Tests\Feature\Framework\Inertia;

use Datalogix\Guardian\Fortress;
use Datalogix\GuardianAccount\AccountPlugin;
use Datalogix\GuardianPluginKit\Testing\Attributes\WithFortresses;
use PHPUnit\Framework\Attributes\Group;

#[Group('inertia')]
class AccountControllerTest extends InertiaTestCase
{
    protected function fortresses(): array
    {
        return [Fortress::make()->inertia()->basic()->passwordUpdate()->plugin(AccountPlugin::make(page: true))->default()];
    }

    protected function withoutAccountPage(): array
    {
        return [Fortress::make()->inertia()->basic()->passwordUpdate()->plugin(AccountPlugin::make())->default()];
    }

    public function test_it_renders_the_links(): void
    {
        $this->actingAs($this->createUser());

        $this->assertPage($this->inertiaGet('/account'), 'Guardian/Account', [
            'links.0.page' => 'update-password',
            'links.0.url' => url('/account/password'),
        ]);
    }

    public function test_a_listed_page_links_back_to_the_account(): void
    {
        $this->actingAs($this->createUser());

        $response = $this->inertiaGet('/account/password');

        $this->assertPage($response, 'Guardian/UpdatePassword', ['accountUrl' => url('/account')]);
        $this->assertSame(['BackToAccount'], $response->json('props.slots')['update-password.top']);
    }

    public function test_the_account_page_does_not_link_back_to_itself(): void
    {
        $this->actingAs($this->createUser());

        $this->assertPage($this->inertiaGet('/account'), 'Guardian/Account', ['accountUrl' => null]);
    }

    public function test_a_page_that_is_not_listed_does_not_link_back(): void
    {
        $this->actingAs($this->createUser());

        $this->assertPage($this->inertiaGet('/confirm-password'), 'Guardian/ConfirmPassword', ['accountUrl' => null]);
    }

    #[WithFortresses('withoutAccountPage')]
    public function test_without_the_account_page_there_is_nowhere_to_go_back(): void
    {
        $this->actingAs($this->createUser());

        $this->assertPage($this->inertiaGet('/account/password'), 'Guardian/UpdatePassword', ['accountUrl' => null]);
    }
}
