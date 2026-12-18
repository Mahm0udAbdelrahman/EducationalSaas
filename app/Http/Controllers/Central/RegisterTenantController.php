<?php

namespace App\Http\Controllers\Central;

use App\Actions\Tenants\CreateTenant;
use App\Enums\TenantType;
use App\Http\Controllers\Controller;
use App\Http\Requests\RegisterTenantRequest;
use App\Models\Plan;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Lets a teacher or center create their own platform from the central site, on a free trial,
 * without the platform owner's help.
 */
class RegisterTenantController extends Controller
{
    public function create(): View
    {
        abort_unless(config('signup.enabled'), 404);

        return view('central.register', [
            'plans' => Plan::query()->active()->get(),
            'types' => TenantType::cases(),
            'baseDomain' => config('signup.base_domain'),
            'trialDays' => config('subscriptions.trial_days'),
        ]);
    }

    public function store(RegisterTenantRequest $request, CreateTenant $createTenant): RedirectResponse
    {
        abort_unless(config('signup.enabled'), 404);

        $tenant = $createTenant->handle($request->toNewTenant());

        return redirect()->route('central.registered')->with('registered', [
            'name' => $tenant->name,
            'login_url' => $this->dashboardLoginUrl($request, $request->domain()),
            'portal_url' => $this->tenantUrl($request, $request->domain()).'/portal',
        ]);
    }

    public function registered(Request $request): View|RedirectResponse
    {
        $registered = $request->session()->get('registered');

        return $registered === null
            ? redirect()->route('central.register')
            : view('central.registered', ['registered' => $registered, 'trialDays' => config('subscriptions.trial_days')]);
    }

    private function dashboardLoginUrl(Request $request, string $domain): string
    {
        return $this->tenantUrl($request, $domain).'/dashboard/login';
    }

    /**
     * The new platform's address, with the same scheme and port the visitor used (e.g. :8010 locally).
     */
    private function tenantUrl(Request $request, string $domain): string
    {
        $port = $request->getPort();
        $isDefaultPort = ($request->isSecure() && $port === 443) || (! $request->isSecure() && $port === 80);

        return $request->getScheme().'://'.$domain.($isDefaultPort ? '' : ':'.$port);
    }
}
