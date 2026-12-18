<?php

namespace App\Http\Controllers\Tenant\Portal;

use App\Actions\Portal\SendLoginCode;
use App\Attributes\CurrentTenant;
use App\Exceptions\LoginCodeNotDelivered;
use App\Http\Controllers\Controller;
use App\Http\Requests\RequestLoginCodeRequest;
use App\Models\Tenant;
use App\Models\User;
use App\Rules\EgyptianPhone;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

/**
 * Step one of the portal sign-in: the visitor types their mobile number and gets a code.
 * The answer does not reveal whether the number is registered.
 */
class LoginController extends Controller
{
    private const int CODES_PER_WINDOW = 3;

    private const int WINDOW_SECONDS = 600;

    public function create(#[CurrentTenant] Tenant $tenant): View
    {
        return view('portal.login', ['tenant' => $tenant]);
    }

    public function store(RequestLoginCodeRequest $request, SendLoginCode $sendLoginCode): RedirectResponse
    {
        $phone = $request->validated('phone');
        $throttleKey = 'portal-login:'.tenancy()->tenant?->getTenantKey().':'.$phone;

        if (RateLimiter::tooManyAttempts($throttleKey, self::CODES_PER_WINDOW)) {
            throw ValidationException::withMessages([
                'phone' => __('Too many codes requested. Try again in :minutes minutes.', ['minutes' => (int) ceil(RateLimiter::availableIn($throttleKey) / 60)]),
            ]);
        }

        RateLimiter::hit($throttleKey, self::WINDOW_SECONDS);

        $user = User::query()->where('phone', $phone)->first();

        if ($user?->isPortalUser()) {
            try {
                $sendLoginCode->handle($user);
            } catch (LoginCodeNotDelivered $exception) {
                throw ValidationException::withMessages(['phone' => $exception->getMessage()]);
            }
        }

        $request->session()->put('portal.phone', $phone);

        return redirect()->route('tenant.portal.verify');
    }

    /**
     * For display only: 010•••••678.
     */
    public static function maskPhone(string $phone): string
    {
        $phone = EgyptianPhone::normalize($phone);

        return substr($phone, 0, 3).str_repeat('•', max(0, strlen($phone) - 6)).substr($phone, -3);
    }
}
