<?php

namespace Datalogix\GuardianAccount\Tests\Feature\Framework\Inertia;

use Datalogix\Guardian\Fortress;
use Datalogix\GuardianAccount\AccountPlugin;
use Datalogix\GuardianAccount\Tests\Concerns\MigratesProfileColumns;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

use function Orchestra\Testbench\Pest\defineEnvironment;

uses(MigratesProfileColumns::class);

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [Fortress::make()->inertia()->basic()->plugin(AccountPlugin::make(profileLocales: ['en' => 'English', 'pt_BR' => 'Português'], profileTimezone: true, profileAvatar: true))->default()]);
});

it('renders the page', function () {
    $this->actingAs($this->createUser(['name' => 'Jane', 'timezone' => 'UTC']));

    $response = $this->inertiaGet('/account/profile');

    $this->assertInertiaPage($response, 'Guardian/Profile', [
        'profile.name' => 'Jane',
        'profile.locale' => null,
        'profile.timezone' => 'UTC',
        'locales.pt_BR' => 'Português',
        'timezones.America.America/Sao_Paulo' => 'Sao Paulo',
        'profile.avatar' => null,
        'avatar.maxSize' => 1024,
        'endpoints.submit' => url('/account/profile'),
    ]);
});

test('submit saves the profile', function () {
    $user = $this->createUser();
    $this->actingAs($user);

    $this->from('/account/profile')->inertiaPost('/account/profile', ['name' => 'Jane Doe', 'locale' => null, 'timezone' => 'America/Sao_Paulo'])
        ->assertRedirect(url('/account/profile'))
        ->assertSessionHas('status');

    expect($user->fresh()->name)->toBe('Jane Doe');
    expect($user->fresh()->timezone)->toBe('America/Sao_Paulo');
});

test('a new language comes back to the page', function () {
    $this->actingAs($this->createUser());

    $this->inertiaPost('/account/profile', ['name' => 'Jane', 'locale' => 'pt_BR'])->assertRedirect(url('/account/profile'));
});

test('errors go back to the form', function () {
    $this->actingAs($this->createUser());

    $this->from('/account/profile')->inertiaPost('/account/profile', ['name' => '', 'timezone' => 'Mars/Olympus'])
        ->assertSessionHasErrors(['name', 'timezone']);
});

test('submit uploads and removes the photo', function () {
    Storage::fake('public');
    $user = $this->createUser(['name' => 'Jane']);
    $this->actingAs($user);

    $this->from('/account/profile')->inertiaPost('/account/profile', ['name' => 'Jane', 'avatar' => UploadedFile::fake()->image('me.webp')])
        ->assertSessionHasNoErrors();

    $path = $user->fresh()->avatar_path;
    Storage::disk('public')->assertExists($path);
    $this->assertInertiaPage($this->inertiaGet('/account/profile'), 'Guardian/Profile', ['profile.avatar' => Storage::disk('public')->url($path)]);

    $this->from('/account/profile')->inertiaPost('/account/profile', ['name' => 'Jane', 'remove_avatar' => '1'])->assertSessionHasNoErrors();

    expect($user->fresh()->avatar_path)->toBeNull();
    Storage::disk('public')->assertMissing($path);
});
