<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ProductReview;
use App\Services\ReviewService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ProductReviewController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', ProductReview::class);

        $reviews = ProductReview::query()
            ->with(['product:id,name,slug', 'user:id,name,email'])
            ->when($request->string('search')->trim()->value(), function ($query, string $search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('author_name', 'like', "%{$search}%")
                        ->orWhere('title', 'like', "%{$search}%")
                        ->orWhere('body', 'like', "%{$search}%")
                        ->orWhereHas('product', fn ($productQuery) => $productQuery->where('name', 'like', "%{$search}%"));
                });
            })
            ->when($request->filled('status'), function ($query) use ($request): void {
                $query->where('is_approved', $request->string('status')->value() === 'approved');
            })
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('admin.reviews.index', [
            'reviews' => $reviews,
        ]);
    }

    public function show(ProductReview $review): View
    {
        $this->authorize('view', $review);

        $review->load(['product:id,name,slug', 'user:id,name,email']);

        return view('admin.reviews.show', [
            'review' => $review,
        ]);
    }

    public function approve(ProductReview $review, ReviewService $reviews): RedirectResponse
    {
        $this->authorize('update', $review);

        $reviews->approve($review);

        return back()->with('success', __('admin.flash.review_approved'));
    }

    public function hide(ProductReview $review, ReviewService $reviews): RedirectResponse
    {
        $this->authorize('update', $review);

        $reviews->hide($review);

        return back()->with('success', __('admin.flash.review_hidden'));
    }

    public function destroy(ProductReview $review): RedirectResponse
    {
        $this->authorize('delete', $review);

        $review->delete();

        return to_route('admin.reviews.index')->with('success', __('admin.flash.review_deleted'));
    }
}
