<?php

namespace Datalogix\GuardianAccount\Tests\Feature\Auth;

use Datalogix\Guardian\Events\AccountEventRecorded;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Support\HumanTime;
use Datalogix\GuardianAccount\AccountPlugin;
use Datalogix\GuardianAccount\Actions\UpdateProfile;
use Datalogix\GuardianAccount\Enums\AccountPageEvent;
use Datalogix\GuardianAccount\Framework\Livewire\Pages\Profile as ProfilePage;
use Datalogix\GuardianAccount\Tests\Concerns\MigratesProfileColumns;
use Datalogix\GuardianAccount\Tests\Concerns\UpdatesProfile;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;

use function Orchestra\Testbench\Pest\defineEnvironment;

uses(MigratesProfileColumns::class, UpdatesProfile::class);

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [Fortress::make()->basic()->plugin(AccountPlugin::make(profileLocales: ['en' => 'English', 'pt_BR' => 'Português'], profileTimezone: true))]);
});

beforeEach(function () {
    Schema::table('users', fn (Blueprint $table) => $table->string('phone')->nullable());
});

function validateProfile(array $data): void
{
    validator($data, UpdateProfile::rules())->validate();
}

test('the migration adds the columns', function () {
    expect(Schema::hasColumns('users', ['locale', 'timezone']))->toBeTrue();
});

it('comes first among the pages of a logged in user', function () {
    expect(array_column(Guardian::getAuthenticatedPages(), 'page'))->toBe(['profile', 'update-password']);
    expect(AccountPlugin::get()->getProfileUrl())->toBe(url('/account/profile'));
});

test('the page is for logged in users', function () {
    $this->get('/account/profile')->assertRedirect(url('/login'));

    $this->actingAs($this->createUser(['name' => 'Jane']))->get('/account/profile')
        ->assertOk()->assertSee('guardian test page: profile Jane')->assertSee('en,pt_BR');
})->group('livewire');

it('saves the name and records what changed', function () {
    Event::fake([AccountEventRecorded::class]);
    $user = $this->createUser(['name' => 'Jane']);
    $this->actingAs($user);

    $this->updateProfile(['name' => 'Jane Doe']);

    expect($user->fresh()->name)->toBe('Jane Doe');
    Event::assertDispatched(AccountEventRecorded::class, fn (AccountEventRecorded $event) => $event->type === AccountPageEvent::ProfileUpdated
        && $event->details === ['fields' => ['name']]);
});

test('nothing is recorded when nothing changed', function () {
    Event::fake([AccountEventRecorded::class]);
    $this->actingAs($this->createUser());

    $this->updateProfile([]);

    Event::assertNotDispatched(AccountEventRecorded::class);
});

test('the update is not a security event', function () {
    expect(AccountPageEvent::ProfileUpdated->isSecurityEvent())->toBeFalse();
    expect(AccountPageEvent::ProfileUpdated->isKeptByDefault())->toBeTrue();
});

test('the name is required', function () {
    $this->actingAs($this->createUser());

    expect($this->validationErrorsOf(fn () => validateProfile(['name' => ''])))->toHaveKey('name');
});

test('the language is one the fortress offers', function () {
    $this->actingAs($this->createUser());

    expect($this->validationErrorsOf(fn () => validateProfile(['name' => 'Jane', 'locale' => 'fr'])))->toHaveKey('locale');
    validateProfile(['name' => 'Jane', 'locale' => 'pt_BR', 'timezone' => null]);
});

test('the time zone must exist', function () {
    $this->actingAs($this->createUser());

    expect($this->validationErrorsOf(fn () => validateProfile(['name' => 'Jane', 'timezone' => 'Mars/Olympus'])))->toHaveKey('timezone');
});

it('saves the language and tells it changed', function () {
    $user = $this->createUser();
    $this->actingAs($user);

    expect($this->updateProfile(['locale' => 'pt_BR']))->toBeTrue();
    expect($user->fresh()->locale)->toBe('pt_BR');
    expect(app()->getLocale())->toBe('pt_BR');
    expect($this->updateProfile(['locale' => 'pt_BR']))->toBeFalse();
});

test('the language of the profile is applied on each request', function () {
    $this->actingAs($this->createUser(['locale' => 'pt_BR']));

    $this->get('/account/profile')->assertOk();

    expect(app()->getLocale())->toBe('pt_BR');
});

test('the routes of the application apply it with the middleware', function () {
    Route::middleware(['web', AccountPlugin::get()->getProfileLocaleMiddleware()])->get('/app', fn () => app()->getLocale());
    $this->actingAs($this->createUser(['locale' => 'pt_BR']));

    $this->get('/app')->assertSee('pt_BR');
});

test('a language no longer offered is left aside', function () {
    $user = $this->createUser(['locale' => 'fr']);

    expect(AccountPlugin::get()->getProfileLocaleOf($user))->toBeNull();
});

test('the times shown follow the time zone of the profile', function () {
    $this->actingAs($this->createUser(['timezone' => 'America/Sao_Paulo']));
    $this->travelTo('2026-10-07 14:03:00');

    expect(app(HumanTime::class)->describe('2026-10-07 13:58:00')['at'])->toBe('October 7, 2026 10:58 AM');

    // The next request of a long-lived worker gets a new one, which follows the profile too.
    app()->forgetScopedInstances();

    expect(app(HumanTime::class)->describe('2026-10-07 13:58:00')['at'])->toBe('October 7, 2026 10:58 AM');
});

test('saving is limited', function () {
    $this->actingAs($this->createUser());

    for ($i = 0; $i < AccountPlugin::get()->getProfileFeature()->getMaxAttempts(); $i++) {
        $this->updateProfile([]);
    }

    expect($this->validationErrorsOf(fn () => $this->updateProfile([]))['name'][0])->toMatch('/\d+ seconds/');
});

test('the livewire page saves the profile', function () {
    $user = $this->createUser(['name' => 'Jane', 'timezone' => 'UTC']);
    $this->actingAs($user);

    Livewire::test(ProfilePage::class)
        ->assertSet('name', 'Jane')
        ->assertSet('timezone', 'UTC')
        ->set('name', 'Jane Doe')
        ->set('timezone', 'America/Sao_Paulo')
        ->call('submit')
        ->assertHasNoErrors()
        ->assertNoRedirect();

    expect($user->fresh()->timezone)->toBe('America/Sao_Paulo');
})->group('livewire');

test('the livewire page comes again in a new language', function () {
    $this->actingAs($this->createUser());

    Livewire::test(ProfilePage::class)->set('locale', 'pt_BR')->call('submit')->assertRedirect(url('/account/profile'));
})->group('livewire');
