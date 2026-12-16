<?php

namespace Datalogix\GuardianAccount\Enums;

use Datalogix\Guardian\Contracts\SecurityEventType;
use Datalogix\Guardian\Enums\Concerns\HasSecurityEventDefaults;
use Datalogix\Guardian\Fortress;

enum AccountPageEvent: string implements SecurityEventType
{
    use HasSecurityEventDefaults;

    case EmailChangeRequested = 'email_change_requested';

    case EmailChanged = 'email_changed';

    case ProfileUpdated = 'profile_updated';

    case EmailChangeUndone = 'email_change_undone';

    /**
     * Asking for an e-mail change says little and happens often: kept only when asked for.
     */
    public function isKeptByDefault(): bool
    {
        return $this !== self::EmailChangeRequested;
    }

    public function isSecurityEvent(): bool
    {
        return ! in_array($this, [self::EmailChangeRequested, self::ProfileUpdated], true);
    }

    public function label(): string
    {
        return match ($this) {
            self::EmailChanged => __('The e-mail of your account was changed'),
            self::EmailChangeUndone => __('The change of your e-mail was undone'),
            self::EmailChangeRequested => __('An e-mail change was requested'),
            self::ProfileUpdated => __('Your profile was updated'),
        };
    }

    public function lines(array $details = []): array
    {
        return match ($this) {
            self::EmailChanged => [__('The e-mail address of your account was just changed: this address no longer receives its messages.')],
            self::EmailChangeUndone => [__('Your account has this e-mail address again, every session was logged out and its password was replaced: choose a new one with "Forgot your password?".')],
            default => [],
        };
    }

    /**
     * The link of a reset would go to the new address, maybe the attacker's: until the change is undone.
     */
    public function isRecoverableByPasswordReset(): bool
    {
        return $this === self::EmailChangeUndone;
    }

    /**
     * The link to undo the change, which the old address gets.
     */
    public function action(array $details, Fortress $fortress): ?array
    {
        return $this === self::EmailChanged && is_string($details['undo_url'] ?? null)
            ? ['label' => __('Undo this change'), 'url' => $details['undo_url']]
            : null;
    }
}
