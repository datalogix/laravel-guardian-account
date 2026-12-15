<?php

namespace Datalogix\GuardianAccount\Http\Middleware;

use Closure;
use Datalogix\Guardian\Guardian;
use Datalogix\GuardianAccount\AccountPlugin;
use Illuminate\Http\Request;

/**
 * The language the logged-in user chose on the profile, while it is one the fortress offers.
 */
class ApplyProfileLocale
{
    /**
     * @return mixed
     */
    public function handle(Request $request, Closure $next)
    {
        $fortress = Guardian::getCurrentOrDefaultFortress();
        $locale = AccountPlugin::tryFor($fortress)?->getProfileLocaleOf(Guardian::user());

        if ($locale !== null) {
            app()->setLocale($locale);
        }

        return $next($request);
    }
}
