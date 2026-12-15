<?php

namespace Datalogix\GuardianAccount\Tests\Concerns;

use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Testing\Fixtures\User;
use Datalogix\GuardianAccount\Actions\UpdateProfile;
use Illuminate\Database\Eloquent\Model;

trait UpdatesProfile
{
    protected function loginJane(array $attributes = []): User
    {
        $user = $this->createUser(['name' => 'Jane', ...$attributes]);
        $this->actingAs($user);

        return $user;
    }

    /**
     * Saves the profile of the user, by default the logged-in one, keeping its name unless the data has one.
     */
    protected function updateProfile(array $data, ?Model $user = null): bool
    {
        $user ??= Guardian::user();

        return app(UpdateProfile::class)($user, ['name' => $user->name, ...$data]);
    }
}
