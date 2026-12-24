<?php

namespace App\Http\Controllers\Front;

use App\Enums\BannerPosition;
use App\Http\Controllers\Controller;
use App\Models\Attribute;
use App\Models\AttributeValue;
use App\Models\Banner;
use App\Models\Post;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Services\Catalog\NavigationService;
use App\Services\Media\ImageVariants;
use App\Services\SettingsService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;
use Illuminate\View\View;

/**
 * Batch 4.2 - replaces welcome.blade.php as the real /{locale} landing
 * page. Every section is independently optional: an empty section simply
 * isn't included in the data passed to the view, and the view itself
 * never renders a "no products/banners/posts" empty state for any of them
 * (this is the homepage, not an admin list - see the batch's own rule).
 *
 * No caching here at all (own decision, confirmed explicitly this batch):
 * Product does have a real VersionedCache tag ('product', bumped by
 * ProductObserver on every save/delete), but building a new cache key for
 * "featured/new products" on top of it means a new CacheKeys method - a
 * gated file this batch didn't get sign-off to touch. Banner and Post
 * have no observer at all (zero bump() calls anywhere for either), so
 * there is no invalidation mechanism to safely cache them behind at all
 * right now. Categories (NavigationService) and settings (SettingsService)
 * are the only cached pieces this page uses, and both were already built
 * and cache-invalidated before this batch.
 */
class HomeController extends Controller
{
    private const MAX_FEATURED_PRODUCTS = 8;

    private const MAX_NEW_PRODUCTS = 8;

    private const MAX_POSTS = 3;

    public function __construct(private readonly ImageVariants $imageVariants) {}

    public function __invoke(NavigationService $navigation, SettingsService $settings): View
    {
        $locale = app()->getLocale();
        $colorAttribute = Attribute::colorAttribute();

        $storeName = $settings->get('store.name');
        $tagline = $settings->get("store.tagline_{$locale}");

        $data = [
            'categories' => $navigation->tree($locale),
            'title' => $tagline ? "{$storeName} - {$tagline}" : $storeName,
        ];

        // One query for all 3 positions this page shows (not atPosition()
        // x3) - grouped by position in PHP afterward. BannerPosition::
        // Category is deliberately never in this list: nothing on the home
        // page shows a category-position banner.
        $bannersByPosition = $this->banners();

        // A single banner per position, not a carousel - Swiper's use this
        // batch is explicitly scoped to categories/products only (task's
        // own rule), and no other carousel mechanism was requested, so
        // multiple active banners at the same position is a merchandising
        // decision for later (which one "wins") rather than something this
        // batch invents a slideshow for. First by `sort` within the
        // group - the single query below is already ordered by `sort`,
        // and groupBy() preserves that relative order per group, so this
        // matches the exact same "first by sort" behavior the old
        // separate-query version had.
        $heroBanner = $bannersByPosition->get(BannerPosition::Hero->value)?->first();
        if ($heroBanner) {
            $data['heroBanner'] = $heroBanner;
        }

        $featuredProducts = $this->products(fn ($query) => $query->featured(), self::MAX_FEATURED_PRODUCTS, $colorAttribute);
        if ($featuredProducts->isNotEmpty()) {
            $data['featuredProducts'] = $featuredProducts;
        }

        $midBanner = $bannersByPosition->get(BannerPosition::Mid->value)?->first();
        if ($midBanner) {
            $data['midBanner'] = $midBanner;
        }

        $newProducts = $this->products(fn ($query) => $query->new(), self::MAX_NEW_PRODUCTS, $colorAttribute);
        if ($newProducts->isNotEmpty()) {
            $data['newProducts'] = $newProducts;
        }

        $posts = $this->posts();
        if ($posts->isNotEmpty()) {
            $data['posts'] = $posts;
        }

        $footerBanner = $bannersByPosition->get(BannerPosition::Footer->value)?->first();
        if ($footerBanner) {
            $data['footerBanner'] = $footerBanner;
        }

        return view('front.home', $data);
    }

    /**
     * @return Collection<string, EloquentCollection<int, Banner>>
     */
    private function banners(): Collection
    {
        return Banner::query()
            ->active()
            ->whereIn('position', [BannerPosition::Hero, BannerPosition::Mid, BannerPosition::Footer])
            ->withCurrentTranslation()
            ->orderBy('sort')
            ->get()
            ->groupBy(fn (Banner $banner) => $banner->position->value);
    }

    /**
     * @param  \Closure(Builder): void  $scope
     * @return Collection<int, array<string, mixed>>
     */
    private function products(\Closure $scope, int $limit, ?Attribute $colorAttribute): Collection
    {
        $query = Product::query()->published()->withCurrentTranslation()->with([
            'primaryCategory.translations',
            'images',
            'variants.attributeValues.attribute',
            'variants.attributeValues.translations',
        ]);

        $scope($query);

        return $query->limit($limit)->get()->map(
            fn (Product $product) => $this->presentProduct($product, $colorAttribute)
        );
    }

    /**
     * Builds exactly the prop shape x-product-card expects - the view
     * spreads this straight onto the component, no reshaping there.
     *
     * @return array<string, mixed>
     */
    private function presentProduct(Product $product, ?Attribute $colorAttribute): array
    {
        $primaryImage = $product->primaryImage();
        $discountPercent = null;

        if ($product->compare_at_price && $product->compare_at_price->minor() > $product->base_price->minor()) {
            $discountPercent = (int) round(
                (1 - $product->base_price->minor() / $product->compare_at_price->minor()) * 100
            );
        }

        return [
            'name' => $product->name,
            'price' => $product->base_price,
            'originalPrice' => $discountPercent ? $product->compare_at_price : null,
            'image' => $primaryImage ? $this->imageVariants->url(config('filesystems.default'), $primaryImage->path) : null,
            'imageSrcset' => $primaryImage ? $this->imageVariants->srcset(config('filesystems.default'), $primaryImage->path) : null,
            'imageAlt' => $primaryImage?->alt ?? $product->name,
            'imageWidth' => $primaryImage?->width,
            'imageHeight' => $primaryImage?->height,
            'discountPercent' => $discountPercent,
            'colors' => $this->productColors($product, $colorAttribute),
            // Batch 4.3 - real route now that Product::seoPath()/the
            // category+product routes exist. Falls back to '#' only for a
            // product with no primary category at all - shouldn't happen
            // for anything ->published() actually returns (see
            // Product::canBePublished()), but a raw seed/factory row could
            // still violate that outside the real admin publish flow.
            'href' => Product::seoPath($product, $product->slug, app()->getLocale()) ?? '#',
            'isNew' => $product->is_new,
            'productId' => $product->id,
        ];
    }

    /**
     * @return list<array{hex: string, label: string}>
     */
    private function productColors(Product $product, ?Attribute $colorAttribute): array
    {
        if (! $colorAttribute) {
            return [];
        }

        return $product->variants
            ->flatMap(fn (ProductVariant $variant) => $variant->attributeValues)
            ->filter(fn (AttributeValue $value) => $value->attribute_id === $colorAttribute->id && $value->color_hex !== null)
            ->unique('id')
            ->map(fn (AttributeValue $value) => ['hex' => $value->color_hex, 'label' => $value->value])
            ->values()
            ->all();
    }

    private function posts(): EloquentCollection
    {
        return Post::query()->published()
            ->withCurrentTranslation()
            ->latest('published_at')
            ->limit(self::MAX_POSTS)
            ->get();
    }
}
