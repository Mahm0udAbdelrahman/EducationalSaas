<?php

namespace App\Attributes;

use App\Models\Tenant;
use Attribute;
use Illuminate\Contracts\Container\Container;
use Illuminate\Contracts\Container\ContextualAttribute;
use Stancl\Tenancy\Tenancy;

/**
 * Inject the tenant identified for the current request: `#[CurrentTenant] Tenant $tenant`.
 */
#[Attribute(Attribute::TARGET_PARAMETER)]
class CurrentTenant implements ContextualAttribute
{
    public static function resolve(self $attribute, Container $container): ?Tenant
    {
        return $container->make(Tenancy::class)->tenant;
    }
}
