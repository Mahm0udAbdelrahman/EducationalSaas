<?php

namespace App\Http\Controllers\Tenant\Portal;

use App\Actions\Portal\SendLoginCode;
use App\Actions\Portal\VerifyLoginCode;
use App\Attributes\CurrentTenant;
use App\Http\Controllers\Controller;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

/**
 * Step two of the portal sign-in: the code sent to the visitor's phone signs them in and keeps them signed in.
 */
class VerifyLoginCodeController extends Controller
{
    public function create(Request $request, #[CurrentTenant] Tenant $tenant): View|RedirectResponse
    {
        $phone = $request->session()->get('portal.phone');

        if ($phone === null) {
            return redirect()->route('tenant.portal.login');
        }

        return view('portal.verify', [
            'tenant' => $tenant,
            'maskedPhone' => LoginController::maskPhone($phone),
            'digits' => SendLoginCode::DIGITS,
        ]);
    }

    public function store(Request $request, VerifyLoginCode $verifyLoginCode): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'digits:'.SendLoginCode::DIGITS],
        ]);

        $phone = $request->session()->get('portal.phone');
        $user = $phone === null ? null : User::query()->where('phone', $phone)->first();

        if (! $user?->isPortalUser() || ! $verifyLoginCode->handle($user, $validated['code'])) {
            throw ValidationException::withMessages(['code' => __('The code is wrong or has expired.')]);
        }

        Auth::login($user, remember: true);
        $request->session()->forget('portal.phone');
        $request->session()->regenerate();

        return redirect()->intended(route('tenant.portal.home'));
    }
}
