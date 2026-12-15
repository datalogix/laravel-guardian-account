<?php

namespace Datalogix\GuardianAccount\Tests\Concerns;

use Datalogix\Guardian\Testing\Fixtures\User;

trait LogsInVerifiedUser
{
    protected function loginVerifiedUser(array $attributes = []): User
    {
        $user = $this->createUser(['email' => 'me@example.com', 'email_verified_at' => now(), ...$attributes]);
        $this->actingAs($user);

        return $user;
    }
}
