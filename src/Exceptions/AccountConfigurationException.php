<?php

namespace Datalogix\GuardianAccount\Exceptions;

use Datalogix\Guardian\Exceptions\ConfigurationException;

class AccountConfigurationException extends ConfigurationException
{
    public static function emailChangeNotTold(string $fortressId): self
    {
        return new self("The fortress [{$fortressId}] changes e-mails, but nothing listens to `AccountEventRecorded` to tell the old address of the change: add the notifications plugin, or a listener of your own sending the `email_changed` account event to its `mailTo`.");
    }

    public static function undoWithoutPasswordReset(string $fortressId): self
    {
        return new self("The fortress [{$fortressId}] undoes e-mail changes without a password reset: undoing replaces the password, so the user needs one to choose another. Give the fortress `passwordReset()`, or turn undoing off with `changeEmailUndoDays: false`.");
    }
}
