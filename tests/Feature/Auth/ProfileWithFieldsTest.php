<?php

namespace Datalogix\GuardianAccount\Tests\Feature\Auth;

use Datalogix\Guardian\Events\CollectingUserData;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Datalogix\GuardianAccount\AccountPlugin;
use Datalogix\GuardianAccount\Actions\UpdateProfile;
use Datalogix\GuardianAccount\Tests\Concerns\MigratesProfileColumns;
use Datalogix\GuardianAccount\Tests\Concerns\UpdatesProfile;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

use function Orchestra\Testbench\Pest\defineEnvironment;

uses(MigratesProfileColumns::class, UpdatesProfile::class);

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [Fortress::make()->basic()->plugin(AccountPlugin::make(profileRules: fn () => ['phone' => ['nullable', 'string', 'max:20']]))]);
});

beforeEach(function () {
    Schema::table('users', fn (Blueprint $table) => $table->string('phone')->nullable());
});

test('the fields of the application are saved as attributes', function () {
    $user = $this->createUser(['phone' => '123']);
    $this->actingAs($user);

    expect(AccountPlugin::get()->getProfileValues($user)['fields'])->toBe(['phone' => '123']);
    expect(UpdateProfile::rules()['fields.phone'])->toBe(['nullable', 'string', 'max:20']);

    $this->updateProfile(['fields' => ['phone' => '456', 'is_admin' => true]]);

    expect($user->fresh()->phone)->toBe('456');
});

test('the data export gets the profile', function () {
    $user = $this->createUser(['phone' => '123']);

    event($collecting = new CollectingUserData(Guardian::getDefaultFortress(), $user));

    expect($collecting->sections()['profile'])->toBe(['phone' => '123']);
});
