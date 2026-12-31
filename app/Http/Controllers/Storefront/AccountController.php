<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Http\Requests\Storefront\UpdateAccountRequest;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class AccountController extends Controller
{
    public function show(Request $request): View
    {
        return $this->profile($request);
    }

    public function profile(Request $request): View
    {
        return view('storefront.account.profile', [
            'title' => __('storefront.account.profile_title'),
            'user' => $request->user(),
        ]);
    }

    public function update(UpdateAccountRequest $request): RedirectResponse
    {
        $user = $request->user();
        $data = $request->safe()->except(['password', 'password_confirmation', 'current_password']);

        if ($request->filled('password')) {
            $data['password'] = $request->validated('password');
        }

        $user->update($data);

        if ($request->filled('password')) {
            // Old session ids should not keep working after the password changes.
            $request->session()->regenerate();
        }

        return to_route('account.profile')
            ->with('success', __('storefront.account.updated'));
    }
}
