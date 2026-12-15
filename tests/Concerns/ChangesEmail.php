<?php

namespace Datalogix\GuardianAccount\Tests\Concerns;

use Datalogix\Guardian\Events\AccountEventRecorded;
use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Testing\Fixtures\User;
use Datalogix\GuardianAccount\Actions\RequestEmailChange;
use Datalogix\GuardianAccount\Enums\AccountPageEvent;
use Datalogix\GuardianAccount\Notifications\EmailChangeNotification;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;

/**
 * Needs `Notification::fake()` first.
 */
trait ChangesEmail
{
    /**
     * Changes the e-mail of a user, as the attacker would, and returns the link the old address got.
     */
    protected function changed(?User &$user = null, bool $isVerified = true): ?string
    {
        Event::fake([AccountEventRecorded::class]);
        $user = $this->createUser(['email' => 'old@example.com', 'email_verified_at' => $isVerified ? now() : null]);
        $this->actingAs($user);
        Guardian::markPasswordConfirmed();
        app(RequestEmailChange::class)($user, ['email' => 'attacker@example.com']);

        $url = null;
        Notification::assertSentTo(new AnonymousNotifiable, EmailChangeNotification::class, function (EmailChangeNotification $notification) use (&$url): true {
            $url = $notification->url;

            return true;
        });
        $this->get($url);

        $undo = null;
        Event::assertDispatched(AccountEventRecorded::class, function (AccountEventRecorded $event) use (&$undo): true {
            if ($event->type === AccountPageEvent::EmailChanged) {
                $undo = $event->details['undo_url'] ?? null;
            }

            return true;
        });

        $this->app['auth']->guard()->logout();

        return $undo;
    }
}
