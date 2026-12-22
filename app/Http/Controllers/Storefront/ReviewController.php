<?php

namespace App\Http\Controllers\Storefront;

use App\Exceptions\ReviewException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Storefront\StoreReviewRequest;
use App\Http\Requests\Storefront\UpdateReviewRequest;
use App\Models\Product;
use App\Models\ProductReview;
use App\Services\ReviewService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    public function store(StoreReviewRequest $request, Product $product, ReviewService $reviews): RedirectResponse
    {
        $this->abortUnlessCatalogProduct($product);

        try {
            $reviews->submit($request->user(), $product, $request->validated());
        } catch (ReviewException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return to_route('shop.show', $product->slug)
            ->with('success', __('storefront.flash.review_submitted'));
    }

    public function index(Request $request): View
    {
        abort_if($request->user()?->isStaff() ?? false, 403);

        $this->authorize('viewAny', ProductReview::class);

        $reviews = $request->user()
            ->reviews()
            ->with('product:id,name,slug')
            ->latest()
            ->paginate(10);

        return view('storefront.account.reviews.index', [
            'title' => __('storefront.reviews.title'),
            'reviews' => $reviews,
        ]);
    }

    public function update(UpdateReviewRequest $request, ProductReview $review, ReviewService $reviews): RedirectResponse
    {
        try {
            $reviews->update($request->user(), $review, $request->validated());
        } catch (ReviewException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('success', __('storefront.flash.review_updated'));
    }

    public function destroy(Request $request, ProductReview $review, ReviewService $reviews): RedirectResponse
    {
        $this->authorize('delete', $review);

        try {
            $reviews->delete($request->user(), $review);
        } catch (ReviewException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('success', __('storefront.flash.review_deleted'));
    }

    private function abortUnlessCatalogProduct(Product $product): void
    {
        $isVisible = Product::query()
            ->forCatalog()
            ->whereKey($product->getKey())
            ->exists();

        abort_unless($isVisible, 404);
    }
}
