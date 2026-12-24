<?php

namespace App\Observers;

use App\Models\Product;
use App\Models\ProductTranslation;
use App\Observers\Concerns\GeneratesSlugRedirect;

class ProductTranslationObserver
{
    use GeneratesSlugRedirect;

    /**
     * Batch 4.3 - fetched fresh with primaryCategory (+ its translations)
     * eager-loaded, rather than $translation->product: preventLazyLoading
     * is on outside production, and Product::seoPath() needs
     * primaryCategory->translate($locale)->slug, which would otherwise be
     * a lazy load on both relations.
     */
    public function updated(ProductTranslation $translation): void
    {
        $product = Product::query()->with('primaryCategory.translations')->find($translation->product_id);

        if (! $product) {
            return;
        }

        $this->handleSlugChange($translation, $product, Product::seoPath(...));
    }
}
