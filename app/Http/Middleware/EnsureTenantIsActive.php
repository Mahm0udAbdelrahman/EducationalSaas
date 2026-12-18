<?php

namespace App\Http\Middleware;

use App\Models\Tenant;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureTenantIsActive
{
    /**
     * Block every request to a tenant whose subscription is suspended.
     *
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        /** @var Tenant|null $tenant */
        $tenant = tenancy()->tenant;

        abort_unless($tenant?->isActive(), Response::HTTP_FORBIDDEN, __('This platform is currently suspended.'));

        return $next($request);
    }
}
