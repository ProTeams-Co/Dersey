<?php

namespace App\Observers\Concerns;

use App\Enums\RedirectStatusCode;
use App\Models\Redirect;
use Closure;
use Illuminate\Database\Eloquent\Model;

/**
 * Shared by CategoryTranslationObserver/ProductTranslationObserver: when a
 * translated slug changes, auto-create a redirect old path -> new path so a
 * rename doesn't silently break an already-indexed/shared link.
 *
 * Deliberately does not build the path itself - $pathBuilder is always the
 * owning model's own seoPath(Model $owner, string $slug, string $locale)
 * static method (Product::seoPath()/Category::seoPath()), so the URL
 * convention lives in exactly one place per model.
 *
 * Batch 4.3 - $owner was added (the trait used to call
 * $pathBuilder($slug, $locale) only) because the adopted route convention
 * (/{locale}/{category-slug}/{product-slug}) means Product::seoPath() needs
 * the product's primaryCategory, which a bare slug string can never supply -
 * see CLAUDE.md §14's updated seoPath() note. $pathBuilder may now return
 * null (a product with no primary_category_id - a draft, never reachable
 * through the real publish flow but still possible in raw seed/factory
 * data): both directions are computed before either write happens, and the
 * whole redirect is skipped, not partially written, if either comes back
 * null. This is deliberately not an exception - a slug rename on a
 * not-yet-publishable product is a normal editing action, not an error.
 */
trait GeneratesSlugRedirect
{
    protected function handleSlugChange(Model $translation, Model $owner, Closure $pathBuilder): void
    {
        if ($translation->wasRecentlyCreated || ! $translation->wasChanged('slug')) {
            return;
        }

        $oldSlug = $translation->getOriginal('slug');
        $newSlug = $translation->slug;

        if (! $oldSlug || $oldSlug === $newSlug) {
            return;
        }

        $locale = $translation->locale;

        // Both built from $owner's CURRENT state (including its CURRENT
        // category) - the old slug's own historical category context no
        // longer exists to look up by the time this fires (the translation
        // row already holds the new slug in the database). The most
        // accurate reconstruction available, not a guess - see the
        // routing decision's analysis of this exact limitation.
        $fromPath = $pathBuilder($owner, $oldSlug, $locale);
        $toPath = $pathBuilder($owner, $newSlug, $locale);

        if ($fromPath === null || $toPath === null) {
            return;
        }

        Redirect::query()->updateOrCreate(
            ['from_path' => $fromPath],
            [
                'to_path' => $toPath,
                'status_code' => RedirectStatusCode::Permanent,
                'is_active' => true,
            ]
        );
    }
}
