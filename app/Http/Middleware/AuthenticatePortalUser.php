<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Lets only signed-in students and parents into the portal. Staff are sent to their dashboard.
 */
class AuthenticatePortalUser
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user instanceof User) {
            return redirect()->guest(route('tenant.portal.login'));
        }

        if (! $user->isPortalUser()) {
            return redirect()->route('filament.dashboard.pages.dashboard');
        }

        return $next($request);
    }
}
