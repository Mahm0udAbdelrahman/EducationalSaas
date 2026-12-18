<?php

namespace App\Http\Controllers\Tenant;

use App\Attributes\CurrentTenant;
use App\Http\Controllers\Controller;
use App\Models\Tenant;
use Illuminate\Contracts\View\View;

class HomeController extends Controller
{
    public function __invoke(#[CurrentTenant] Tenant $tenant): View
    {
        return view('tenant.home', ['tenant' => $tenant]);
    }
}
