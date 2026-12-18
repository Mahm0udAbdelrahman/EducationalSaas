<?php

namespace App\Http\Controllers\Tenant\Portal;

use App\Actions\Wallet\RedeemRechargeCode;
use App\Attributes\CurrentTenant;
use App\Exceptions\WalletOperationFailed;
use App\Http\Controllers\Controller;
use App\Models\Student;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * The student's online wallet: its balance, its history, and a box to type a recharge code into.
 */
class WalletController extends Controller
{
    public function show(Request $request, Student $student, #[CurrentTenant] Tenant $tenant): View
    {
        $this->authorizeFollower($request->user(), $student);

        return view('portal.wallet', [
            'tenant' => $tenant,
            'student' => $student,
            'balance' => $student->walletBalance(),
            'transactions' => $student->walletTransactions()->latest('id')->limit(50)->get(),
        ]);
    }

    public function redeem(Request $request, Student $student, RedeemRechargeCode $redeemRechargeCode): RedirectResponse
    {
        $this->authorizeFollower($request->user(), $student);

        $validated = $request->validate(['code' => ['required', 'string', 'max:32']]);

        try {
            $transaction = $redeemRechargeCode->handle($student, $validated['code']);
        } catch (WalletOperationFailed $exception) {
            throw ValidationException::withMessages(['code' => $exception->getMessage()]);
        }

        return back()->with('status', __(':amount EGP added to the wallet.', ['amount' => (float) $transaction->amount]));
    }

    private function authorizeFollower(?User $user, Student $student): void
    {
        abort_unless($user?->follows($student), 404);
    }
}
