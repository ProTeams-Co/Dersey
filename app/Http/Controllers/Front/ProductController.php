<?php

namespace App\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use App\Models\Attribute;
use App\Models\AttributeValue;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Services\Media\ImageVariants;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cookie;
use Illuminate\View\View;

/**
 * Batch 4.3 - the real product page. Cart/add-to-cart is explicitly out of
 * scope (Batch 4.4 - the button renders permanently disabled below) and
 * writing a review is disabled (reviews.user_id is NOT NULL with no
 * customer accounts - see CLAUDE.md's Phase 5 debt note); viewing already-
 * Approved reviews is not affected by either restriction.
 */
class ProductController extends Controller
{
    /**
     * How long a repeat view (a refresh, a back/forward navigation) is
     * treated as "the same visit" and not counted again - a plain,
     * per-viewer cookie rather than anything server-tracked (session,
     * cache, a views table). Proposed as the simplest mechanism that
     * satisfies "don't double-count a refresh" without introducing new
     * shared state; not meant to defend against a deliberate refresh-spam
     * (clearing cookies, a different browser) - that is a product-analytics
     * accuracy concern, not this batch's scope.
     */
    private const VIEW_COOLDOWN_MINUTES = 30;

    private const MAX_SIMILAR_PRODUCTS = 4;

    public function __construct(private readonly ImageVariants $imageVariants) {}

    public function __invoke(Request $request, string $categorySlug, string $productSlug): View|RedirectResponse
    {
        $locale = app()->getLocale();

        $product = Product::query()
            ->published()
            ->withCurrentTranslation($locale)
            ->whereTranslation('slug', $productSlug, $locale)
            ->with([
                'primaryCategory.translations',
                'brand.translations',
                'images',
                'variants' => fn ($q) => $q->where('is_active', true)->orderBy('sort'),
                'variants.attributeValues.attribute.translations',
                'variants.attributeValues.translations',
                'attributeValues.attribute.translations',
                'attributeValues.translations',
            ])
            ->first();

        abort_if(! $product, 404);

        // ProductVariant::final_price() falls back to $this->product->
        // base_price when a variant has no price override - backfilling
        // the relation with the product already loaded here (same
        // pattern as ProductVariantMatrixService) avoids both a
        // LazyLoadingViolationException and a redundant query re-fetching
        // the exact same product one variant at a time.
        $product->variants->each(fn (ProductVariant $variant) => $variant->setRelation('product', $product));

        $requestedCategory = Category::query()
            ->active()
            ->whereTranslation('slug', $categorySlug, $locale)
            ->withCurrentTranslation($locale)
            ->first();

        abort_if(! $requestedCategory, 404);

        if ($requestedCategory->id !== $product->primary_category_id) {
            $isValidSecondaryCategory = $product->categories()->whereKey($requestedCategory->id)->exists();

            abort_if(! $isValidSecondaryCategory, 404);

            // A product is reachable through more than one real category
            // (primary_category_id vs. category_product pivot - Batch
            // 4.3's routing decision), but only ONE URL is ever canonical.
            // 301 (not just a canonical tag) collapses the ranking signal
            // onto that one URL instead of leaving two indexable copies.
            return redirect(Product::seoPath($product, $product->slug, $locale), 301);
        }

        $this->recordView($request, $product);

        $colorAttribute = Attribute::colorAttribute();

        return view('front.product.show', [
            'title' => $product->name,
            'product' => $product,
            'breadcrumb' => $this->breadcrumbItems($product, $locale),
            'gallery' => $this->galleryPayload($product, $colorAttribute),
            'variants' => $this->variantsPayload($product),
            'nonVariantAttributes' => $this->nonVariantAttributes($product),
            'reviews' => $product->approvedReviewsPage(),
            'similarProducts' => $this->similarProducts($product, $locale, $colorAttribute),
            'seoMeta' => $product->seoMeta($locale),
            'schemaMarkup' => $product->schemaMarkup($locale),
        ]);
    }

    /**
     * Only ever increments (never save()) - the exact same pattern
     * BannerClickController already established for clicks_count. Gated on
     * the product already having resolved as ->published() above, per the
     * task's own requirement ("confirm published before counting").
     */
    private function recordView(Request $request, Product $product): void
    {
        $cookieName = "pv_{$product->id}";

        if ($request->cookie($cookieName)) {
            return;
        }

        $product->increment('views_count');
        Cookie::queue($cookieName, '1', self::VIEW_COOLDOWN_MINUTES);
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function breadcrumbItems(Product $product, string $locale): array
    {
        $items = $product->primaryCategory
            ? $product->primaryCategory->breadcrumb()->map(fn (Category $node) => [
                'label' => $node->translate($locale)?->name,
                'href' => Category::seoPath($node, $node->translate($locale)?->slug ?? '', $locale),
            ])->all()
            : [];

        $items[] = ['label' => $product->name, 'href' => null];

        return $items;
    }

    /**
     * All images, plus the subset tagged for each color value - the client
     * picks which array to show when a shopper selects a color swatch
     * (Task 3's own decision: pre-rendered, not an AJAX round trip - see
     * variantsPayload()'s docblock for the full reasoning, which covers
     * both).
     *
     * @return array{all: list<array<string, mixed>>, byColor: array<int, list<int>>}
     */
    private function galleryPayload(Product $product, ?Attribute $colorAttribute): array
    {
        $disk = config('filesystems.default');

        $images = $product->images->values();

        $all = $images->map(fn ($image, int $index) => [
            'index' => $index,
            'url' => $this->imageVariants->url($disk, $image->path),
            'srcset' => $this->imageVariants->srcset($disk, $image->path),
            'alt' => $image->alt ?: $product->name,
            'width' => $image->width,
            'height' => $image->height,
            'colorValueId' => $image->color_value_id,
        ])->all();

        $byColor = [];
        if ($colorAttribute) {
            foreach ($images as $index => $image) {
                if ($image->color_value_id === null) {
                    continue;
                }

                $byColor[$image->color_value_id] ??= [];
                $byColor[$image->color_value_id][] = $index;
            }
        }

        return ['all' => $all, 'byColor' => $byColor];
    }

    /**
     * Every variant combination, pre-rendered into the page as plain data
     * (not fetched via AJAX per selection) - Task 3's required decision.
     * Chosen because: (1) core/ajax.js is a gated file this batch has no
     * sign-off to add a new endpoint to, (2) a product's variant count is
     * small (a handful of size x color combinations, never hundreds), so
     * shipping all of them costs nothing meaningful, and (3) it makes
     * switching instant (no network round trip) with plain jQuery reading
     * this data client-side - resources/js/modules/product-variant-picker.js.
     *
     * @return list<array<string, mixed>>
     */
    private function variantsPayload(Product $product): array
    {
        // Pre-formatted via money() server-side, not a raw minor int - the
        // client swaps text content only, never reimplements Money's
        // formatting (piaster rounding, locale symbol) in JS.
        return $product->variants->map(fn (ProductVariant $variant) => [
            'id' => $variant->id,
            'valueIds' => $variant->attributeValues->pluck('id')->all(),
            'price' => money($variant->final_price),
            'compareAtPrice' => $variant->compare_at_price ? money($variant->compare_at_price) : null,
            'inStock' => $variant->isInStock(),
            'label' => $variant->optionsLabel(),
        ])->values()->all();
    }

    /**
     * Non-variant filterable/display attributes (material, fit, ...) - the
     * product's own product_attribute_value pivot, not anything on a
     * variant.
     *
     * @return Collection<int, AttributeValue>
     */
    private function nonVariantAttributes(Product $product): Collection
    {
        return $product->attributeValues;
    }

    /**
     * Same primary category only (not the whole descendant subtree that
     * the category page itself shows) - "similar" means "the same shelf",
     * a tighter scope than the category page's own listing.
     *
     * @return Collection<int, array<string, mixed>>
     */
    private function similarProducts(Product $product, string $locale, ?Attribute $colorAttribute): Collection
    {
        if (! $product->primary_category_id) {
            return collect();
        }

        return Product::query()
            ->published()
            ->withCurrentTranslation($locale)
            ->where('id', '!=', $product->id)
            ->where('primary_category_id', $product->primary_category_id)
            ->with(['images', 'primaryCategory.translations', 'variants.attributeValues.attribute', 'variants.attributeValues.translations'])
            ->limit(self::MAX_SIMILAR_PRODUCTS)
            ->get()
            ->map(function (Product $similar) use ($locale, $colorAttribute) {
                $primaryImage = $similar->primaryImage();

                return [
                    'name' => $similar->name,
                    'price' => $similar->base_price,
                    'originalPrice' => $similar->isOnSale() ? $similar->compare_at_price : null,
                    'image' => $primaryImage ? $this->imageVariants->url(config('filesystems.default'), $primaryImage->path) : null,
                    'imageSrcset' => $primaryImage ? $this->imageVariants->srcset(config('filesystems.default'), $primaryImage->path) : null,
                    'imageAlt' => $primaryImage?->alt ?? $similar->name,
                    'imageWidth' => $primaryImage?->width,
                    'imageHeight' => $primaryImage?->height,
                    'discountPercent' => $similar->discount_percentage,
                    'colors' => $colorAttribute ? $similar->variants
                        ->flatMap(fn (ProductVariant $variant) => $variant->attributeValues)
                        ->filter(fn (AttributeValue $value) => $value->attribute_id === $colorAttribute->id && $value->color_hex !== null)
                        ->unique('id')
                        ->map(fn (AttributeValue $value) => ['hex' => $value->color_hex, 'label' => $value->value])
                        ->values()
                        ->all() : [],
                    'href' => Product::seoPath($similar, $similar->slug, $locale) ?? '#',
                    'isNew' => $similar->is_new,
                    'productId' => $similar->id,
                ];
            });
    }
}
