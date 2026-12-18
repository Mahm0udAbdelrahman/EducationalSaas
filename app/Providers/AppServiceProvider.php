<?php

namespace App\Providers;

use App\Services\Sms\LogSmsGateway;
use App\Services\Sms\SmsGateway;
use App\Services\Sms\SmsMisrGateway;
use App\Services\WhatsApp\CloudApiGateway;
use App\Services\WhatsApp\LogGateway;
use App\Services\WhatsApp\WhatsAppGateway;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\ParallelTesting;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(WhatsAppGateway::class, fn (): WhatsAppGateway => match (config('services.whatsapp.driver')) {
            'log' => new LogGateway,
            default => new CloudApiGateway,
        });

        $this->app->bind(SmsGateway::class, fn (): SmsGateway => match (config('services.sms.driver')) {
            'log' => new LogSmsGateway,
            default => new SmsMisrGateway,
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->catchLazyLoading();

        /*
         * Parallel test processes share one MySQL server: give each its own tenant databases,
         * as Laravel already does for the central one.
         */
        ParallelTesting::setUpTestCase(function (): void {
            config(['tenancy.database.prefix' => 'testing_'.ParallelTesting::token().'_tenant_']);
        });
    }

    /**
     * Loading a relation inside a loop (an N+1 query) fails loudly in development and tests,
     * and is only logged in production so a missed one never breaks a page for users.
     */
    private function catchLazyLoading(): void
    {
        Model::preventLazyLoading();

        if ($this->app->isProduction()) {
            Model::handleLazyLoadingViolationUsing(function (Model $model, string $relation): void {
                Log::warning('N+1 query: lazy loading '.$model::class."::{$relation}");
            });
        }
    }
}
