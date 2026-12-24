<?php

namespace App\Http\Controllers\Front;

use App\Enums\ProductStatus;
use App\Http\Controllers\Controller;
use App\Models\Attribute;
use App\Models\AttributeValue;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Services\Media\ImageVariants;
use App\Support\Money;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Batch 4.3 - the real category page, replacing the previous 404 (no route
 * existed at all before this batch). Deliberately uncached, like
 * HomeController: filters/sort/pagination all read the live query string,
 * and any per-filter-combination cache key would need a new CacheKeys
 * method (a gated file this batch didn't get sign-off to touch) - see
 * CLAUDE.md's routing decision for the full reasoning. Availability
 * (in_stock) reads stock_quantity/reserved_quantity directly for the same
 * reason CLAUDE.md forbids caching stock_quantity at all.
 */
class CategoryController extends Controller
{
    private const DEFAULT_PER_PAGE = 12;

    /**
     * @var list<int>
     */
    private const ALLOWED_PER_PAGE = [12, 48];

    public function __construct(private readonly ImageVariants $imageVariants) {}

    public function __invoke(Request $request, string $categorySlug): View
    {
        $locale = app()->getLocale();

        $category = Category::query()
            ->active()
            ->whereTranslation('slug', $categorySlug, $locale)
            ->withCurrentTranslation($locale)
            ->first();

        abort_if(! $category, 404);

        // Nested-set descendants + self, in ONE query - a category page
        // shows its own direct products plus every live descendant's
        // (CLAUDE.md's descendantProductsCount() precedent, same idea).
        $categoryIds = $category->descendants()->pluck('id')->push($category->id);

        $colorAttribute = Attribute::colorAttribute();

        $query = Product::query()
            ->published()
            ->withCurrentTranslation($locale)
            ->whereHas('categories', fn (Builder $q) => $q->whereIn('categories.id', $categoryIds))
            ->with([
                'primaryCategory.translations',
                'images',
                'variants.attributeValues.attribute',
                'variants.attributeValues.translations',
            ]);

        $this->applyFilters($query, $request);
        $this->applySort($query, $request);

        $perPage = (int) $request->query('per_page', self::DEFAULT_PER_PAGE);
        if (! in_array($perPage, self::ALLOWED_PER_PAGE, true)) {
            $perPage = self::DEFAULT_PER_PAGE;
        }

        $products = $query->paginate($perPage)->withQueryString();

        $products->setCollection(
            $products->getCollection()->map(fn (Product $product) => $this->presentProduct($product, $locale, $colorAttribute))
        );

        return view('front.category.show', [
            'title' => $category->translate($locale)?->name,
            'category' => $category,
            'breadcrumb' => $this->breadcrumbItems($category, $locale),
            'products' => $products,
            'brands' => $this->brandFacet($categoryIds, $locale),
            'priceRange' => $this->priceRangeFacet($categoryIds),
            'attributeFacets' => $this->attributeFacets($categoryIds),
            'seoMeta' => $category->seoMeta($locale),
            'schemaMarkup' => $category->schemaMarkup($locale),
        ]);
    }

    private function applyFilters(Builder $query, Request $request): void
    {
        $priceMin = $request->query('price_min');
        $priceMax = $request->query('price_max');

        if ($priceMin !== null && $priceMin !== '') {
            $query->where('base_price', '>=', Money::fromMajor((string) $priceMin)->minor());
        }

        if ($priceMax !== null && $priceMax !== '') {
            $query->where('base_price', '<=', Money::fromMajor((string) $priceMax)->minor());
        }

        $brandIds = array_filter((array) $request->query('brand', []), fn ($id) => is_numeric($id));
        if ($brandIds !== []) {
            $query->whereIn('brand_id', $brandIds);
        }

        // attr[{attributeId}][] = valueId, ... - AND across different
        // attribute groups, OR within the same group's values (standard
        // faceted-filter semantics: "(Red OR Blue) AND (M OR L)"). A value
        // can live on either the non-variant pivot (product_attribute_value)
        // or a variant's own attribute values - checked via both relations
        // since is_filterable doesn't imply is_variant either way.
        $attributeFilters = (array) $request->query('attr', []);
        foreach ($attributeFilters as $valueIds) {
            $valueIds = array_filter((array) $valueIds, fn ($id) => is_numeric($id));
            if ($valueIds === []) {
                continue;
            }

            $query->where(function (Builder $q) use ($valueIds) {
                $q->whereHas('attributeValues', fn (Builder $qq) => $qq->whereIn('attribute_values.id', $valueIds))
                    ->orWhereHas('variants.attributeValues', fn (Builder $qq) => $qq->whereIn('attribute_values.id', $valueIds));
            });
        }

        if ($request->boolean('in_stock')) {
            // available_quantity is a computed accessor, not a column -
            // CLAUDE.md forbids using it directly in WHERE/ORDER BY, hence
            // the raw expression (also why this can never be cached: it
            // must always reflect the database, never a stale count).
            $query->whereHas('variants', function (Builder $q) {
                $q->where('is_active', true)->whereRaw('stock_quantity - reserved_quantity > 0');
            });
        }
    }

    /**
     * A fixed orderBy('products.id', 'asc') tiebreaker after every branch -
     * not flipped to match each branch's own direction (asc for
     * price_asc, desc for the rest). The tiebreaker's only job is to make
     * ties resolve the same way on every request for the same query, so
     * paginating between two pages never repeats or skips a row; which
     * direction it itself sorts in is irrelevant to that guarantee. Same
     * lesson as ProductsTable's own id-tiebreaker fix (CLAUDE.md §19) -
     * MySQL gives no ordering guarantee among rows tied on the primary
     * ORDER BY column alone.
     */
    private function applySort(Builder $query, Request $request): void
    {
        match ($request->query('sort', 'newest')) {
            'price_asc' => $query->orderBy('base_price'),
            'price_desc' => $query->orderByDesc('base_price'),
            'best_selling' => $query->orderByDesc('sold_count'),
            default => $query->orderByDesc('published_at'),
        };

        $query->orderBy('products.id', 'asc');
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function breadcrumbItems(Category $category, string $locale): array
    {
        return $category->breadcrumb()->map(fn (Category $node) => [
            'label' => $node->translate($locale)?->name,
            'href' => Category::seoPath($node, $node->translate($locale)?->slug ?? '', $locale),
        ])->all();
    }

    /**
     * Same prop shape HomeController::presentProduct() builds for
     * x-product-card - duplicated rather than extracted into a shared
     * service, matching that controller's own precedent (no premature
     * abstraction across two call sites - see CLAUDE.md's project rules).
     *
     * @return array<string, mixed>
     */
    private function presentProduct(Product $product, string $locale, ?Attribute $colorAttribute): array
    {
        $primaryImage = $product->primaryImage();
        $discountPercent = null;

        if ($product->compare_at_price && $product->compare_at_price->minor() > $product->base_price->minor()) {
            $discountPercent = (int) round(
                (1 - $product->base_price->minor() / $product->compare_at_price->minor()) * 100
            );
        }

        $categorySlug = $product->primaryCategory?->translate($locale)?->slug;
        $href = $categorySlug ? Product::seoPath($product, $product->slug, $locale) : '#';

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
            'href' => $href ?? '#',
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

    /**
     * @param  Collection<int, int>  $categoryIds
     * @return EloquentCollection<int, Brand>
     */
    private function brandFacet(Collection $categoryIds, string $locale): EloquentCollection
    {
        return Brand::query()
            ->active()
            ->whereHas('products', function (Builder $q) use ($categoryIds) {
                $q->published()->whereHas('categories', fn (Builder $qq) => $qq->whereIn('categories.id', $categoryIds));
            })
            ->withCurrentTranslation($locale)
            ->get();
    }

    /**
     * @param  Collection<int, int>  $categoryIds
     * @return array{min: int, max: int}|null
     */
    private function priceRangeFacet(Collection $categoryIds): ?array
    {
        $row = Product::query()
            ->published()
            ->whereHas('categories', fn (Builder $q) => $q->whereIn('categories.id', $categoryIds))
            ->selectRaw('MIN(base_price) as min_price, MAX(base_price) as max_price')
            ->first();

        if (! $row || $row->min_price === null) {
            return null;
        }

        return ['min' => (int) $row->min_price, 'max' => (int) $row->max_price];
    }

    /**
     * Every is_filterable attribute value actually used by a published
     * product in this category subtree (via either the non-variant pivot
     * or a variant's own values) - two plain aggregate queries, not one
     * per product, so this stays a fixed cost regardless of catalog size.
     *
     * @param  Collection<int, int>  $categoryIds
     * @return EloquentCollection<int, AttributeValue>
     */
    private function attributeFacets(Collection $categoryIds): EloquentCollection
    {
        $nonVariantValueIds = DB::table('product_attribute_value')
            ->join('products', 'products.id', '=', 'product_attribute_value.product_id')
            ->join('category_product', 'category_product.product_id', '=', 'products.id')
            ->whereIn('category_product.category_id', $categoryIds)
            ->where('products.status', ProductStatus::Published->value)
            ->whereNotNull('products.published_at')
            ->where('products.published_at', '<=', now())
            ->pluck('product_attribute_value.attribute_value_id');

        $variantValueIds = DB::table('product_variant_values')
            ->join('product_variants', 'product_variants.id', '=', 'product_variant_values.variant_id')
            ->join('products', 'products.id', '=', 'product_variants.product_id')
            ->join('category_product', 'category_product.product_id', '=', 'products.id')
            ->whereIn('category_product.category_id', $categoryIds)
            ->where('products.status', ProductStatus::Published->value)
            ->whereNotNull('products.published_at')
            ->where('products.published_at', '<=', now())
            ->pluck('product_variant_values.attribute_value_id');

        $valueIds = $nonVariantValueIds->merge($variantValueIds)->unique()->values();

        if ($valueIds->isEmpty()) {
            return new EloquentCollection;
        }

        return AttributeValue::query()
            ->whereIn('id', $valueIds)
            ->whereHas('attribute', fn (Builder $q) => $q->filterable())
            ->with(['attribute.translations', 'translations'])
            ->get();
    }
}
