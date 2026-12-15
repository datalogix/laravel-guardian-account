<?php

namespace Datalogix\GuardianAccount\Tests\Feature\Auth;

use Datalogix\Guardian\Fortress;
use Datalogix\GuardianAccount\AccountPlugin;
use Datalogix\GuardianAccount\Tests\Concerns\MigratesProfileColumns;
use Datalogix\GuardianAccount\Tests\Concerns\UpdatesProfile;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

use function Orchestra\Testbench\Pest\defineEnvironment;

uses(MigratesProfileColumns::class, UpdatesProfile::class);

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [Fortress::make()->basic()->plugin(AccountPlugin::make(
        profileRules: fn () => ['phone' => ['nullable', 'string']],
        profileUsing: fn (Model $user, array $fields) => $user->forceFill(['phone' => '+55 '.$fields['phone']]),
    ))]);
});

beforeEach(function () {
    Schema::table('users', fn (Blueprint $table) => $table->string('phone')->nullable());
});

test('the application saves its fields itself', function () {
    $user = $this->createUser();
    $this->actingAs($user);

    $this->updateProfile(['fields' => ['phone' => '11 99999-0000']]);

    expect($user->fresh()->phone)->toBe('+55 11 99999-0000');
});
