<?php

namespace Datalogix\GuardianAccount\Features;

use Datalogix\Guardian\Features\Feature;
use Datalogix\GuardianAccount\AccountPlugin;
use Datalogix\GuardianAccount\Http\Responses\UndoEmailChangeResponse;

/**
 * The page the old address opens to undo an e-mail change: on with the e-mail change, unless
 * `changeEmailUndoDays: false`.
 */
class UndoEmailChangeFeature extends Feature
{
    protected function defaultRouteSlug(): string
    {
        return 'account/email/undo';
    }

    protected function defaultRouteName(): string
    {
        return 'auth.account.email.undo';
    }

    protected function defaultResponse(): string
    {
        return UndoEmailChangeResponse::class;
    }

    protected function defaultMaxAttempts(): int|false
    {
        return 10;
    }

    protected function page(): string
    {
        return 'undo-email-change';
    }

    public function isEnabled(): bool
    {
        return parent::isEnabled() && AccountPlugin::for($this->fortress)->undoesEmailChanges();
    }

    public function registerRoutes(): void
    {
        // Open to whoever has the link, logged in or not: the old address may no longer log in.
        $this->registerPageRoute($this->getRouteSlug(), [$this->throttleMiddleware()]);
    }
}
