<?php

namespace App\Http\Controllers\Tenant\Portal;

use App\Attributes\CurrentTenant;
use App\Http\Controllers\Controller;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * The portal's front page: a parent picks one of their children; a student goes straight to their own page.
 */
class HomeController extends Controller
{
    public function __invoke(Request $request, #[CurrentTenant] Tenant $tenant): View|RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $students = $user->portalStudents()->with('profile.stage')->orderBy('name')->get();

        if ($students->count() === 1) {
            return redirect()->route('tenant.portal.students.show', $students->first());
        }

        return view('portal.home', ['tenant' => $tenant, 'user' => $user, 'students' => $students]);
    }
}
