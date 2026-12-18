<?php

namespace App\Http\Controllers\Tenant;

use App\Attributes\CurrentTenant;
use App\Http\Controllers\Controller;
use App\Models\RechargeCode;
use App\Models\Tenant;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Unused recharge codes laid out as cards to print, cut and sell.
 */
class PrintRechargeCodesController extends Controller
{
    private const int MAX_CODES = 500;

    public function __invoke(Request $request, #[CurrentTenant] Tenant $tenant): View
    {
        Gate::authorize('viewAny', RechargeCode::class);

        $codes = RechargeCode::query()
            ->whereNull('redeemed_at')
            ->when($request->string('batch')->toString(), fn ($query, string $batch) => $query->where('batch', $batch))
            ->orderBy('id')
            ->limit(self::MAX_CODES)
            ->get();

        return view('tenant.recharge-codes', ['tenant' => $tenant, 'codes' => $codes, 'portalUrl' => route('tenant.portal.login')]);
    }
}
