<?php

namespace App\Providers;

use Illuminate\Contracts\Http\Kernel;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Stancl\JobPipeline\JobPipeline;
use Stancl\Tenancy\Events;
use Stancl\Tenancy\Jobs;
use Stancl\Tenancy\Listeners;
use Stancl\Tenancy\Middleware;

class TenancyServiceProvider extends ServiceProvider
{
    /**
     * Tenancy middleware must run before any other middleware touches the database.
     *
     * @var list<class-string>
     */
    private const array IDENTIFICATION_MIDDLEWARE = [
        Middleware\PreventAccessFromCentralDomains::class,
        Middleware\InitializeTenancyByDomain::class,
    ];

    public function boot(): void
    {
        $this->registerEventListeners();
        $this->mapTenantRoutes();
        $this->prioritizeIdentificationMiddleware();

        Middleware\InitializeTenancyByDomain::$onFail = fn () => abort(404);
    }

    /**
     * @return array<class-string, list<class-string|JobPipeline>>
     */
    private function listeners(): array
    {
        return [
            Events\TenantCreated::class => [
                JobPipeline::make([
                    Jobs\CreateDatabase::class,
                    Jobs\MigrateDatabase::class,
                ])->send(fn (Events\TenantCreated $event) => $event->tenant),
            ],
            Events\TenantDeleted::class => [
                JobPipeline::make([
                    Jobs\DeleteDatabase::class,
                ])->send(fn (Events\TenantDeleted $event) => $event->tenant),
            ],
            Events\TenancyInitialized::class => [
                Listeners\BootstrapTenancy::class,
            ],
            Events\TenancyEnded::class => [
                Listeners\RevertToCentralContext::class,
            ],
        ];
    }

    private function registerEventListeners(): void
    {
        foreach ($this->listeners() as $event => $listeners) {
            foreach ($listeners as $listener) {
                Event::listen($event, $listener instanceof JobPipeline ? $listener->toListener() : $listener);
            }
        }
    }

    private function mapTenantRoutes(): void
    {
        $this->app->booted(function (): void {
            Route::group([], base_path('routes/tenant.php'));
        });
    }

    private function prioritizeIdentificationMiddleware(): void
    {
        $kernel = $this->app->make(Kernel::class);

        foreach (array_reverse(self::IDENTIFICATION_MIDDLEWARE) as $middleware) {
            $kernel->prependToMiddlewarePriority($middleware);
        }
    }
}
