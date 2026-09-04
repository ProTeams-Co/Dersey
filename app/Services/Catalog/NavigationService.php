<?php

namespace App\Services\Catalog;

use App\Models\Category;
use App\Support\Cache\CacheKeys;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

/**
 * Batch 4.1 - the real category tree behind the header/mega-menu/footer/
 * mobile-nav, replacing the __('layout.categories') placeholder from
 * Batch 1.5. Cached under CacheKeys::categoryTree() (not navigation() -
 * see the batch's own decision: CategoryObserver only bumps the "category"
 * VersionedCache tag, which categoryTree()/facets() are already keyed
 * under; navigation() is keyed under a separate "navigation" tag nothing
 * bumps, so using it here would silently never invalidate on a category
 * save/delete). Reusing the tag CategoryObserver already maintains means
 * this needed zero changes to that observer.
 */
class NavigationService
{
    /**
     * Root categories shown in the nav - a defensive cap, not a fix for a
     * current problem (the seeder only has 3 roots). An overflow is
     * truncated silently, never an error.
     */
    private const MAX_ROOTS = 8;

    /**
     * Direct children shown per root - same defensive-cap reasoning.
     */
    private const MAX_CHILDREN_PER_ROOT = 10;

    /**
     * @return Collection<int, Category>
     */
    public function tree(string $locale): Collection
    {
        return Cache::flexible(CacheKeys::categoryTree($locale), [3600, 86400], function () use ($locale) {
            $roots = Category::inMenu()
                ->active()
                ->withDepth()
                ->defaultOrder()
                ->withCurrentTranslation($locale)
                ->get()
                ->toTree();

            return $roots->take(self::MAX_ROOTS)->values()->map(function (Category $root) {
                $root->setRelation('children', $root->children->take(self::MAX_CHILDREN_PER_ROOT)->values());

                return $root;
            });
        });
    }
}
