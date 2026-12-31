<?php

namespace App\Http\Controllers\Storefront\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Storefront\Auth\LoginRequest;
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
        return view('storefront.auth.login', [
            'title' => __('storefront.auth.login_title'),
        ]);
    }

    public function store(LoginRequest $request, CheckoutService $checkout): RedirectResponse
    {
        try {
            $request->authenticate();
        } catch (ValidationException $exception) {
            if ($request->input('login_source') === 'offcanvas') {
                throw $exception->redirectTo(route('login'));
            }

            throw $exception;
        }

        $request->session()->regenerate();
        // Guest confirmation is tied to this browser. Clear it on login so the
        // next person cannot open the previous shopper's order page.
        $checkout->forgetConfirmationAccess();

        $user = $request->user();

        if ($user?->isStaff()) {
            return redirect()->intended(route('admin.dashboard'));
        }

        return redirect()->intended(route('account.show'))
            ->with('success', __('storefront.flash.logged_in'));
    }

    public function destroy(Request $request, CheckoutService $checkout): RedirectResponse
    {
        Auth::guard('web')->logout();

        $checkout->forgetConfirmationAccess();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return to_route('home')
            ->with('success', __('storefront.flash.logged_out'));
    }
}
