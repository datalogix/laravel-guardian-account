<?php

namespace Datalogix\GuardianAccount\Tests\Feature\Auth;

use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Datalogix\GuardianAccount\Support\Auth\DataExport;
use Datalogix\GuardianAccount\Tests\TestCase;
use Datalogix\GuardianPluginKit\Events\CollectingUserData;
use Datalogix\GuardianPluginKit\Testing\Fixtures\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

class DataExportCollectorTest extends TestCase
{
    protected function fortresses(): array
    {
        return [Fortress::make()->basic()->emailVerification(isRequired: false)];
    }

    protected function user(): User
    {
        return $this->createUser(['name' => 'Jane', 'email' => 'jane@example.com', 'password' => Hash::make('secret123')]);
    }

    protected function collect(User $user): array
    {
        return app(DataExport::class)->collect(Guardian::getCurrentOrDefaultFortress(), $user);
    }

    public function test_it_gives_what_guardian_keeps_and_no_secret(): void
    {
        $user = $this->user();

        $data = $this->collect($user);

        $this->assertSame('Jane', $data['account']['name']);
        $this->assertSame('jane@example.com', $data['account']['email']);
        $this->assertSame(['exported_at', 'account'], array_keys($data));

        $json = json_encode($data);
        $this->assertStringNotContainsString($user->password, $json);
    }

    public function test_listeners_add_the_data_of_the_application(): void
    {
        Event::listen(CollectingUserData::class, fn (CollectingUserData $event) => $event->add('orders', [['id' => 1]]));

        $data = $this->collect($this->user());

        $this->assertSame([['id' => 1]], $data['orders']);
    }

    public function test_it_skips_the_columns_the_table_lacks_in_strict_mode(): void
    {
        $this->user();
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('name'));
        Model::preventAccessingMissingAttributes();

        try {
            $account = $this->collect(User::firstWhere('email', 'jane@example.com'))['account'];
        } finally {
            Model::preventAccessingMissingAttributes(false);
        }

        $this->assertSame('jane@example.com', $account['email']);
        $this->assertArrayNotHasKey('name', $account);
    }
}
