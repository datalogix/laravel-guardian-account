<?php

namespace Datalogix\GuardianAccount\Framework\Inertia\Controllers;

use Datalogix\Guardian\Framework\Inertia\Controllers\PageController;
use Datalogix\Guardian\Guardian;
use Illuminate\Http\Request;

class AccountController extends PageController
{
    protected static function page(): string
    {
        return 'account';
    }

    public static function endpoints(): array
    {
        return [];
    }

    protected function props(Request $request): array
    {
        return [
            'links' => Guardian::getAuthenticatedPages(),
        ];
    }
}
