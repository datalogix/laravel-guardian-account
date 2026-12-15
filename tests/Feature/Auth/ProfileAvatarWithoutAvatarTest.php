<?php

namespace Datalogix\GuardianAccount\Tests\Feature\Auth;

use Datalogix\Guardian\Fortress;
use Datalogix\GuardianAccount\AccountPlugin;
use Datalogix\GuardianAccount\Actions\UpdateProfile;
use Datalogix\GuardianAccount\Tests\Concerns\MigratesProfileColumns;
use Datalogix\GuardianAccount\Tests\Concerns\UpdatesProfile;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

use function Orchestra\Testbench\Pest\defineEnvironment;

uses(MigratesProfileColumns::class, UpdatesProfile::class);

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [Fortress::make()->basic()->plugin(AccountPlugin::make(profile: true))]);
});

beforeEach(function () {
    Storage::fake('public');
});

test('without the photo nothing is stored', function () {
    $user = $this->loginJane();

    $this->updateProfile(['avatar' => UploadedFile::fake()->image('me.png')]);

    expect($user->fresh()->avatar_path)->toBeNull();
    expect(Storage::disk('public')->allFiles())->toBe([]);
    expect(UpdateProfile::rules())->not->toHaveKey('avatar');
});
