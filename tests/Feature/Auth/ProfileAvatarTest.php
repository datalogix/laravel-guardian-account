<?php

namespace Datalogix\GuardianAccount\Tests\Feature\Auth;

use Datalogix\Guardian\Events\AccountEventRecorded;
use Datalogix\Guardian\Events\CollectingUserData;
use Datalogix\Guardian\Events\ForgettingUserData;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Testing\Fixtures\User;
use Datalogix\GuardianAccount\AccountPlugin;
use Datalogix\GuardianAccount\Actions\UpdateProfile;
use Datalogix\GuardianAccount\Enums\AccountPageEvent;
use Datalogix\GuardianAccount\Framework\Livewire\Pages\Profile as ProfilePage;
use Datalogix\GuardianAccount\Tests\Concerns\MigratesProfileColumns;
use Datalogix\GuardianAccount\Tests\Concerns\UpdatesProfile;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use RuntimeException;

use function Orchestra\Testbench\Pest\defineEnvironment;

uses(MigratesProfileColumns::class, UpdatesProfile::class);

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [Fortress::make()->basic()->plugin(AccountPlugin::make(profileAvatar: true))]);
});

beforeEach(function () {
    Storage::fake('public');
});

function avatarErrorsOf(array $data): array
{
    return test()->validationErrorsOf(fn () => validator(['name' => 'Jane', ...$data], UpdateProfile::rules())->validate());
}

test('the migration adds the column', function () {
    expect(Schema::hasColumn('users', 'avatar_path'))->toBeTrue();
});

it('stores the photo and gives its url', function () {
    Event::fake([AccountEventRecorded::class]);
    $user = $this->loginJane();

    $this->updateProfile(['avatar' => UploadedFile::fake()->image('me.png')]);

    $path = $user->fresh()->avatar_path;
    expect($path)->toStartWith('avatars/');
    Storage::disk('public')->assertExists($path);
    expect(AccountPlugin::get()->getProfileValues($user->fresh())['avatar'])->toBe(Storage::disk('public')->url($path));
    Event::assertDispatched(AccountEventRecorded::class, fn (AccountEventRecorded $event) => $event->type === AccountPageEvent::ProfileUpdated
        && $event->details === ['fields' => ['avatar_path']]);
});

test('a new photo replaces the previous one', function () {
    $user = $this->loginJane();
    $this->updateProfile(['avatar' => UploadedFile::fake()->image('first.png')]);
    $first = $user->fresh()->avatar_path;

    $this->updateProfile(['avatar' => UploadedFile::fake()->image('second.png')]);

    Storage::disk('public')->assertMissing($first);
    Storage::disk('public')->assertExists($user->fresh()->avatar_path);
});

test('the photo is removed', function () {
    $user = $this->loginJane();
    $this->updateProfile(['avatar' => UploadedFile::fake()->image('me.png')]);
    $path = $user->fresh()->avatar_path;

    $this->updateProfile(['remove_avatar' => true]);

    expect($user->fresh()->avatar_path)->toBeNull();
    Storage::disk('public')->assertMissing($path);
});

test('saving the rest keeps the photo', function () {
    $user = $this->loginJane();
    $this->updateProfile(['avatar' => UploadedFile::fake()->image('me.png')]);
    $path = $user->fresh()->avatar_path;

    $this->updateProfile(['name' => 'Jane Doe']);

    expect($user->fresh()->avatar_path)->toBe($path);
    Storage::disk('public')->assertExists($path);
});

test('only images of some types and size are taken', function () {
    $this->loginJane();

    expect(avatarErrorsOf(['avatar' => UploadedFile::fake()->create('me.svg', 10, 'image/svg+xml')]))->toHaveKey('avatar');
    expect(avatarErrorsOf(['avatar' => UploadedFile::fake()->create('me.pdf', 10, 'application/pdf')]))->toHaveKey('avatar');
    expect(avatarErrorsOf(['avatar' => UploadedFile::fake()->image('big.png')->size(2048)]))->toHaveKey('avatar');
});

test('a path put there another way is neither shown nor deleted', function () {
    Storage::disk('public')->put('secrets/file.png', 'x');
    $user = $this->loginJane(['avatar_path' => 'secrets/file.png']);

    expect(AccountPlugin::get()->getProfileValues($user)['avatar'])->toBeNull();

    $this->updateProfile(['remove_avatar' => true]);

    Storage::disk('public')->assertExists('secrets/file.png');
});

test('a deleted user takes the photo away', function () {
    $user = $this->loginJane();
    $this->updateProfile(['avatar' => UploadedFile::fake()->image('me.png')]);
    $path = $user->fresh()->avatar_path;

    event(new ForgettingUserData($user->fresh(), secretsOnly: true));
    Storage::disk('public')->assertExists($path);

    event(new ForgettingUserData($user->fresh()));
    Storage::disk('public')->assertMissing($path);
});

test('the data export gets its url', function () {
    $user = $this->loginJane();
    $this->updateProfile(['avatar' => UploadedFile::fake()->image('me.png')]);

    event($collecting = new CollectingUserData(Guardian::getDefaultFortress(), $user->fresh()));

    expect($collecting->sections()['profile']['avatar'])->toBe(Storage::disk('public')->url($user->fresh()->avatar_path));
});

test('the livewire page uploads and removes the photo', function () {
    $user = $this->loginJane();

    Livewire::test(ProfilePage::class)
        ->assertSet('avatar', null)
        ->set('avatar', UploadedFile::fake()->image('me.png'))
        ->call('submit')
        ->assertHasNoErrors();

    $path = $user->fresh()->avatar_path;
    Storage::disk('public')->assertExists($path);

    // Kept as it is: the path comes back.
    Livewire::test(ProfilePage::class)->assertSet('avatar', $path)->set('name', 'Jane Doe')->call('submit')->assertHasNoErrors();
    expect($user->fresh()->avatar_path)->toBe($path);

    Livewire::test(ProfilePage::class)->set('avatar')->call('submit');
    expect($user->fresh()->avatar_path)->toBeNull();
    Storage::disk('public')->assertMissing($path);
})->group('livewire');

test('the livewire page refuses a file that is not an image', function () {
    $this->loginJane();

    Livewire::test(ProfilePage::class)
        ->set('avatar', UploadedFile::fake()->create('me.pdf', 10, 'application/pdf'))
        ->call('submit')
        ->assertHasErrors('avatar');
})->group('livewire');

test('a photo the disk could not store is refused', function () {
    $user = $this->loginJane();
    Storage::set('public', new class(Storage::disk('public')->getDriver(), Storage::disk('public')->getAdapter()) extends FilesystemAdapter
    {
        public function putFileAs($path, $file, $name = null, $options = [])
        {
            return false;
        }
    });

    expect($this->validationErrorsOf(fn () => $this->updateProfile(['avatar' => UploadedFile::fake()->image('me.png')]))['avatar'])
        ->toBe([__('The photo could not be saved. Please try again.')]);
    expect($user->fresh()->avatar_path)->toBeNull();
});

test('a photo stored for a profile that could not be saved is deleted', function () {
    $this->loginJane();
    User::saving(fn () => throw new RuntimeException('The database is down.'));

    try {
        $this->updateProfile(['avatar' => UploadedFile::fake()->image('me.png')]);
        $this->fail('The profile was saved.');
    } catch (RuntimeException $exception) {
        expect($exception->getMessage())->toBe('The database is down.');
    }

    expect(Storage::disk('public')->allFiles())->toBe([]);
});
