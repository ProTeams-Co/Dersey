<?php

namespace App\Console\Commands;

use App\Models\Category;
use App\Models\Product;
use App\Models\Redirect;
use Illuminate\Console\Command;

/**
 * Batch 4.3 - one-time (but safely re-runnable) data migration for
 * `redirects` rows generated under the old placeholder seoPath()
 * convention (/{locale}/products/{slug}, /{locale}/categories/{slug})
 * before real category/product routes existed. Nothing on this dataset
 * currently matches (verified: RedirectSeeder's 4 rows are unrelated
 * hand-authored demo data, none in the old product/category shape) - this
 * command exists for whatever other environment does have real rows in
 * that shape, and is data only, never a migration (CLAUDE.md's own scope
 * rule for this batch).
 */
class BackfillSeoRedirectPathsCommand extends Command
{
    protected $signature = 'redirects:backfill-seo-paths {--dry-run : اعرض عدد الصفوف اللي هتتغيّر من غير ما تحفظها}';

    protected $description = 'تحديث صفوف redirects القديمة (/products//categories) لاصطلاح المسار المسطّح الجديد';

    /**
     * Anchored to the WHOLE path (^...$), not a loose substring match - a
     * real path that merely contains the word "products" somewhere (e.g.
     * a static page /ar/about-our-products) never matches this, only the
     * exact old two-segment shape does.
     *
     * Known limitation, not fixed here: if a category is ever given the
     * literal slug "products" or "categories", an already-converted row
     * through that category would coincidentally match this pattern again
     * on a future run. Not a real risk on this project's catalog today
     * (no such category exists) - flagged rather than engineered around,
     * per this batch's own "don't over-engineer" guidance.
     */
    private const OLD_PATTERN = '#^/(?P<locale>[a-z]{2})/(?P<type>products|categories)/(?P<slug>.+)$#u';

    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');

        $candidates = Redirect::query()
            ->where(function ($query) {
                $query->where('from_path', 'like', '/%/products/%')
                    ->orWhere('from_path', 'like', '/%/categories/%')
                    ->orWhere('to_path', 'like', '/%/products/%')
                    ->orWhere('to_path', 'like', '/%/categories/%');
            })
            ->get();

        $updated = 0;
        $skipped = 0;

        foreach ($candidates as $redirect) {
            $result = $this->convertRow($redirect->from_path, $redirect->to_path);

            // Neither side actually matched the old pattern at all (the
            // LIKE filter above is a loose pre-filter) - nothing to do.
            if ($result === null) {
                continue;
            }

            [$newFrom, $newTo] = $result;

            if ($newFrom === null || $newTo === null) {
                $skipped++;
                $this->warn("تم تخطي الصف #{$redirect->id} ({$redirect->from_path}) - مينفعش يتحل لمنتج موجود فعليًا بفئة أساسية.");

                continue;
            }

            if (! $dryRun) {
                $redirect->update(['from_path' => $newFrom, 'to_path' => $newTo]);
            }

            $updated++;
        }

        $label = $dryRun ? 'هيتحدّث' : 'اتحدّث';
        $this->info("{$label} {$updated} صف.".($skipped ? " تم تخطي {$skipped} صف." : ''));

        return self::SUCCESS;
    }

    /**
     * @return array{0: ?string, 1: ?string}|null null when NEITHER path
     *                                            matches the old pattern at all (nothing to do - this is
     *                                            what makes re-running the command a no-op on
     *                                            already-converted rows). Otherwise a [newFrom, newTo] pair;
     *                                            either element being null means that side matched the old
     *                                            pattern but couldn't be safely resolved to a real category,
     *                                            so the caller skips the whole row rather than writing a
     *                                            half-converted path.
     */
    private function convertRow(string $fromPath, string $toPath): ?array
    {
        $fromMatch = $this->matchOldPattern($fromPath);
        $toMatch = $this->matchOldPattern($toPath);

        if ($fromMatch === null && $toMatch === null) {
            return null;
        }

        if (($fromMatch['type'] ?? $toMatch['type']) === 'categories') {
            // Category::seoPath() ignores its $category argument entirely
            // (a category's URL is just its own slug) - no model lookup
            // needed for this side at all, unlike products below.
            return [
                $fromMatch ? Category::seoPath(new Category, $fromMatch['slug'], $fromMatch['locale']) : $fromPath,
                $toMatch ? Category::seoPath(new Category, $toMatch['slug'], $toMatch['locale']) : $toPath,
            ];
        }

        // Products: resolve ONE category slug for the whole row (the
        // rename is the same product either way), trying the TO slug
        // first - by definition of a slug-rename redirect, the FROM slug
        // no longer belongs to any product (that's the entire reason the
        // redirect exists), so it would almost always fail to resolve on
        // its own. The TO slug is the most recently known one and the
        // most likely to still be current.
        $categorySlug = null;

        foreach (array_filter([$toMatch, $fromMatch]) as $match) {
            $product = Product::query()
                ->whereTranslation('slug', $match['slug'], $match['locale'])
                ->with('primaryCategory.translations')
                ->first();

            $resolved = $product?->primaryCategory?->translate($match['locale'])?->slug;

            if ($resolved !== null) {
                $categorySlug = $resolved;
                break;
            }
        }

        if ($categorySlug === null) {
            return [
                $fromMatch ? null : $fromPath,
                $toMatch ? null : $toPath,
            ];
        }

        return [
            $fromMatch ? "/{$fromMatch['locale']}/{$categorySlug}/{$fromMatch['slug']}" : $fromPath,
            $toMatch ? "/{$toMatch['locale']}/{$categorySlug}/{$toMatch['slug']}" : $toPath,
        ];
    }

    /**
     * @return array{locale: string, type: string, slug: string}|null
     */
    private function matchOldPattern(string $path): ?array
    {
        if (! preg_match(self::OLD_PATTERN, $path, $matches)) {
            return null;
        }

        return ['locale' => $matches['locale'], 'type' => $matches['type'], 'slug' => $matches['slug']];
    }
}
