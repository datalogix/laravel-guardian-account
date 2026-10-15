<?php

namespace Datalogix\GuardianAccount\Tests\Tallkit;

use Datalogix\Guardian\Fortress;
use Datalogix\GuardianAccount\AccountPlugin;
use Datalogix\GuardianPluginKit\Testing\Fixtures\User;
use Illuminate\Support\Facades\Notification;
use PHPUnit\Framework\Attributes\Group;

#[Group('tallkit')]
class AccountPagesTest extends TallkitTestCase
{
    protected function fortresses(): array
    {
        return [
            Fortress::make()->product()->default()
                ->emailVerification(isRequired: false)
                ->passwordUpdate()
                ->plugin(AccountPlugin::make(page: true, emailChange: true, accountDeletion: true, dataExport: true)),
        ];
    }

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
    }

    protected function signIn(array $attributes = []): User
    {
        $user = $this->createUser(['email' => 'me@example.com', 'email_verified_at' => now(), ...$attributes]);
        $this->actingAs($user);

        return $user;
    }

    public function test_account(): void
    {
        $this->signIn();

        $this->assertRendersInBothLanguages(fn () => $this->get('/account'), [
            'Account',
            'Update password',
            'Change e-mail',
            'Export your data',
            'Delete account',
        ]);
    }

    public function test_a_listed_page_links_back_to_the_account(): void
    {
        $this->signIn();

        $this->assertRendersInBothLanguages(fn () => $this->get('/account/password'), [
            'Back to account',
            'Current password',
        ]);
    }

    public function test_change_email(): void
    {
        $this->signIn();

        $this->assertRendersInBothLanguages(fn () => $this->get('/account/email'), [
            'Change e-mail',
            ['Current e-mail: :email', ['email' => 'me@example.com']],
            'New e-mail',
            'Send link',
        ]);
    }

    public function test_delete_account(): void
    {
        $this->signIn();

        $this->assertRendersInBothLanguages(fn () => $this->get('/account/delete'), [
            'Delete account',
            ['Type :value to confirm', ['value' => 'me@example.com']],
        ]);
    }

    public function test_data_export(): void
    {
        $this->signIn();

        $this->assertRendersInBothLanguages(fn () => $this->get('/account/export'), [
            'Export your data',
            'Download my data',
        ]);
    }
}
