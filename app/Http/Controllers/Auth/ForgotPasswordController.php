<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ForgotPasswordRequest;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Password;

class ForgotPasswordController extends Controller
{
    public function create(): View
    {
        return view('auth.forgot-password', [
            'title' => __('admin.auth.forgot_title'),
        ]);
    }

    public function store(ForgotPasswordRequest $request): RedirectResponse
    {
        // Same broker as the storefront: staff and customers share users.
        // The reset email later picks the admin or storefront URL from isStaff().
        Password::sendResetLink($request->only('email'));

        // Do not reveal whether the email exists.
        return back()->with('status', __('passwords.sent'));
    }
}
