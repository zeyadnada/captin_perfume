<?php

namespace App\Http\Controllers\Admin;

use App\Enums\CouponType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Coupon\StoreCouponRequest;
use App\Http\Requests\Coupon\UpdateCouponRequest;
use App\Models\Coupon;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CouponController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Coupon::class);

        $coupons = Coupon::query()
            ->when($request->string('search')->trim()->value(), function ($query, string $search): void {
                $query->where('code', 'like', '%'.Coupon::normalizeCode($search).'%');
            })
            ->when($request->filled('status'), fn ($query) => $query->where('is_active', $request->boolean('status')))
            ->when(
                $request->filled('type') && CouponType::tryFrom($request->string('type')->value()),
                fn ($query) => $query->where('type', $request->string('type')->value()),
            )
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('admin.coupons.index', [
            'coupons' => $coupons,
            'types' => CouponType::cases(),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Coupon::class);

        return view('admin.coupons.create', [
            'types' => CouponType::cases(),
        ]);
    }

    public function store(StoreCouponRequest $request): RedirectResponse
    {
        Coupon::create($request->validated());

        return to_route('admin.coupons.index')->with('success', __('admin.flash.coupon_created'));
    }

    public function edit(Coupon $coupon): View
    {
        $this->authorize('update', $coupon);

        return view('admin.coupons.edit', [
            'coupon' => $coupon,
            'types' => CouponType::cases(),
        ]);
    }

    public function update(UpdateCouponRequest $request, Coupon $coupon): RedirectResponse
    {
        $coupon->update($request->validated());

        return to_route('admin.coupons.index')->with('success', __('admin.flash.coupon_updated'));
    }

    public function destroy(Coupon $coupon): RedirectResponse
    {
        $this->authorize('delete', $coupon);

        $coupon->delete();

        return to_route('admin.coupons.index')->with('success', __('admin.flash.coupon_deleted'));
    }
}
