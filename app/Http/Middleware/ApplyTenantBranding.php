<?php

namespace App\Http\Middleware;

use App\Models\Tenant;
use Closure;
use Filament\Support\Colors\Color;
use Filament\Support\Facades\FilamentColor;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Applies the tenant's primary color to the panel.
 *
 * Filament registers panel colors while setting up the panel, before tenancy is initialized,
 * so the tenant's color has to be registered afterwards, from inside the tenant context.
 */
class ApplyTenantBranding
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        /** @var Tenant|null $tenant */
        $tenant = tenancy()->tenant;

        if (filled($tenant?->primary_color)) {
            FilamentColor::register(['primary' => Color::hex($tenant->primary_color)]);
        }

        return $next($request);
    }
}
