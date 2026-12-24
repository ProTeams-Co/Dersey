<?php

namespace App\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Mcamara\LaravelLocalization\Facades\LaravelLocalization;

/**
 * Next pages of a product's approved reviews, for the "show more" button
 * (modules/product-reviews.js). The first page is rendered with the
 * product page itself, from the same query and the same partial.
 */
class ProductReviewsController extends Controller
{
    public function __invoke(Request $request, int $product): JsonResponse
    {
        // /ajax has no locale segment; core/ajax.js sends it as a header.
        $locale = $request->header('X-Locale');

        if (in_array($locale, LaravelLocalization::getSupportedLanguagesKeys(), true)) {
            app()->setLocale($locale);
        }

        $reviews = Product::query()
            ->published()
            ->findOrFail($product)
            ->approvedReviewsPage(max(1, $request->integer('page', 1)));

        return response()->json([
            'html' => view('front.product._reviews', ['reviews' => $reviews])->render(),
            'nextPage' => $reviews->hasMorePages() ? $reviews->currentPage() + 1 : null,
        ]);
    }
}
