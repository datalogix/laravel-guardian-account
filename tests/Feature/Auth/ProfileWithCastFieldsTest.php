<?php

namespace Datalogix\GuardianAccount\Tests\Feature\Auth;

use Datalogix\Guardian\Enums\Identifier;
use Datalogix\Guardian\Events\AccountEventRecorded;
use Datalogix\Guardian\Fortress;
use Datalogix\GuardianAccount\AccountPlugin;
use Datalogix\GuardianAccount\Tests\Concerns\MigratesProfileColumns;
use Datalogix\GuardianAccount\Tests\Concerns\UpdatesProfile;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Schema;

use function Orchestra\Testbench\Pest\defineEnvironment;

uses(MigratesProfileColumns::class, UpdatesProfile::class);

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [Fortress::make()->basic()->plugin(AccountPlugin::make(profileRules: fn () => [
        'contact' => ['required', 'string'],
        'tags' => ['array'],
        'tags.*' => ['string'],
        'address.city' => ['nullable', 'string'],
    ]))]);
});

beforeEach(function () {
    Schema::table('users', function (Blueprint $table) {
        $table->string('contact')->nullable();
        $table->text('tags')->nullable();
        $table->text('address')->nullable();
    });
    $this->user = $this->loginJane()->mergeCasts(['contact' => Identifier::class, 'tags' => 'array', 'address' => 'array']);
    $this->user->forceFill(['contact' => 'email', 'tags' => ['a'], 'address' => ['city' => 'Recife']])->save();
});

test('the fields cast by the model are saved and told when they change', function () {
    Event::fake([AccountEventRecorded::class]);

    $this->updateProfile(['fields' => ['contact' => 'username', 'tags' => ['a'], 'address' => ['city' => 'Olinda']]], $this->user);

    expect($this->user->contact)->toBe(Identifier::Username);
    expect($this->user->address)->toBe(['city' => 'Olinda']);
    Event::assertDispatched(AccountEventRecorded::class, fn (AccountEventRecorded $event) => $event->details === ['fields' => ['contact', 'address']]);
});

test('the rules inside a field are of the field', function () {
    expect(AccountPlugin::get()->getProfileValues($this->user)['fields'])->toBe(['contact' => Identifier::Email, 'tags' => ['a'], 'address' => ['city' => 'Recife']]);
});
