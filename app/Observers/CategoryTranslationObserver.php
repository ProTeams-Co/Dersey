<?php

namespace App\Observers;

use App\Models\Category;
use App\Models\CategoryTranslation;
use App\Observers\Concerns\GeneratesSlugRedirect;

class CategoryTranslationObserver
{
    use GeneratesSlugRedirect;

    /**
     * Batch 4.3 - fetched fresh (not $translation->category) for the same
     * reason as ProductTranslationObserver: keeps both observers on the
     * same handleSlugChange(Model $translation, Model $owner, Closure
     * $pathBuilder) signature, even though Category::seoPath() itself
     * doesn't need anything off the category beyond its own slug.
     */
    public function updated(CategoryTranslation $translation): void
    {
        $category = Category::query()->find($translation->category_id);

        if (! $category) {
            return;
        }

        $this->handleSlugChange($translation, $category, Category::seoPath(...));
    }
}
