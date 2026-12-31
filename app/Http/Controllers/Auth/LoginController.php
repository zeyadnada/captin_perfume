<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Services\CheckoutService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class LoginController extends Controller
{
    public function create(): View
    {
        return view('auth.login', [
            'title' => __('admin.auth.title'),
        ]);
    }

    public function store(LoginRequest $request, CheckoutService $checkout): RedirectResponse
    {
        $request->authenticate();
        $request->session()->regenerate();
        $checkout->forgetConfirmationAccess();

        $user = $request->user();

        if (! $user?->isStaff()) {
            Auth::guard('web')->logout();
            // A customer just authenticated on the admin form. Invalidate the
            // session so that login cannot linger after we reject staff access.
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            throw ValidationException::withMessages([
                'email' => __('auth.failed'),
            ]);
        }

        return redirect()->intended(route('admin.dashboard'));
    }

    public function destroy(Request $request, CheckoutService $checkout): RedirectResponse
    {
        Auth::guard('web')->logout();

        $checkout->forgetConfirmationAccess();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return to_route('admin.login');
    }
}
