<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Http\Requests\Storefront\StoreAddressRequest;
use App\Http\Requests\Storefront\UpdateAddressRequest;
use App\Models\Address;
use App\Services\AddressService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Customer address book for logged-in shoppers.
 *
 * Guests type a delivery address at checkout and do not use these routes.
 * Default-flag changes go through AddressService because they update more
 * than one row.
 */
class AddressController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Address::class);

        // Default first, then newest, so the address checkout will prefill
        // is the first card on the page.
        $addresses = $request->user()
            ->addresses()
            ->orderByDesc('is_default')
            ->latest()
            ->get();

        return view('storefront.account.addresses.index', [
            'title' => __('storefront.addresses.title'),
            'addresses' => $addresses,
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Address::class);

        return view('storefront.account.addresses.create', [
            'title' => __('storefront.addresses.create_title'),
        ]);
    }

    public function store(StoreAddressRequest $request, AddressService $addresses): RedirectResponse
    {
        // The Form Request already authorized and validated the payload.
        $addresses->create($request->user(), $request->validated());

        return to_route('account.addresses.index')
            ->with('success', __('storefront.addresses.created'));
    }

    public function edit(Address $address): View
    {
        // Binding finds the row by id. The policy checks that it belongs to
        // this customer, otherwise any logged-in user could open the form.
        $this->authorize('update', $address);

        return view('storefront.account.addresses.edit', [
            'title' => __('storefront.addresses.edit_title'),
            'address' => $address,
        ]);
    }

    public function update(UpdateAddressRequest $request, Address $address, AddressService $addresses): RedirectResponse
    {
        $addresses->update($address, $request->validated());

        return to_route('account.addresses.index')
            ->with('success', __('storefront.addresses.updated'));
    }

    public function destroy(Address $address, AddressService $addresses): RedirectResponse
    {
        $this->authorize('delete', $address);

        $addresses->delete($address);

        return to_route('account.addresses.index')
            ->with('success', __('storefront.addresses.deleted'));
    }

    public function makeDefault(Address $address, AddressService $addresses): RedirectResponse
    {
        $this->authorize('update', $address);

        // Setting default is a separate action from editing the address fields.
        $addresses->setDefault($address);

        return to_route('account.addresses.index')
            ->with('success', __('storefront.addresses.default_updated'));
    }
}
