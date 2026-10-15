<?php

namespace Datalogix\GuardianAccount\Enums;

use Datalogix\Guardian\Contracts\SecurityEventType;
use Datalogix\Guardian\Fortress;

enum AccountPageEvent: string implements SecurityEventType
{
    case EmailChangeRequested = 'email_change_requested';

    case EmailChanged = 'email_changed';

    case DataExported = 'data_exported';

    case AccountDeleted = 'account_deleted';

    /**
     * Asking for an e-mail change says little and happens often, and a deleted account has nobody to show
     * it to: kept only when asked for.
     */
    public function isKeptByDefault(): bool
    {
        return ! in_array($this, [self::EmailChangeRequested, self::AccountDeleted], true);
    }

    public function isFailure(): bool
    {
        return false;
    }

    public function describe(array $details = []): string
    {
        return match ($this) {
            self::EmailChangeRequested => __('An e-mail change was requested'),
            default => $this->label(),
        };
    }

    public function isSecurityEvent(): bool
    {
        return $this !== self::EmailChangeRequested;
    }

    public function label(): string
    {
        return match ($this) {
            self::EmailChanged => __('The e-mail of your account was changed'),
            self::AccountDeleted => __('Your account was deleted'),
            self::DataExported => __('Your account data was exported'),
            default => $this->describe(),
        };
    }

    public function lines(array $details = []): array
    {
        return match ($this) {
            self::EmailChanged => [__('The e-mail address of your account was just changed: this address no longer receives its messages.')],
            self::AccountDeleted => [__('Your account and its data were just deleted.')],
            self::DataExported => [__('A copy of the data of your account was just exported.')],
            default => [],
        };
    }

    public function isSentByDefault(): bool
    {
        return $this->isSecurityEvent();
    }

    public function isCausedByTheApplication(): bool
    {
        return false;
    }

    /**
     * There is no password left to reset, or its link would go to the new address, maybe the attacker's.
     */
    public function isUndoneByResettingThePassword(): bool
    {
        return $this === self::DataExported;
    }

    public function action(array $details, Fortress $fortress): ?array
    {
        return null;
    }
}
