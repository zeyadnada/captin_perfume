<?php

namespace App\Http\Controllers\Storefront\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ForgotPasswordRequest;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Password;

class ForgotPasswordController extends Controller
{
    public function create(): View
    {
        return view('storefront.auth.forgot-password', [
            'title' => __('storefront.auth.forgot_title'),
        ]);
    }

    public function store(ForgotPasswordRequest $request): RedirectResponse
    {
        // Laravel stores a hashed token, expires it, and throttles repeat
        // requests for the same email. We ignore the broker status here.
        Password::sendResetLink($request->only('email'));

        // Always show the same message so this form cannot reveal whether
        // an email is registered.
        return back()->with('status', __('passwords.sent'));
    }
}
