<?php

use App\Http\Controllers\Front\BannerClickController;
use App\Http\Controllers\Front\CategoryController;
use App\Http\Controllers\Front\HomeController;
use App\Http\Controllers\Front\LocaleRedirectController;
use App\Http\Controllers\Front\ProductController;
use App\Http\Middleware\SetLocale;
use Illuminate\Support\Facades\Route;
use Mcamara\LaravelLocalization\Facades\LaravelLocalization;

// Bare root only — custom 302 to /ar or /en. Not handled by the package's
// own hideDefaultLocaleInURL redirect (disabled — see config/laravellocalization.php).
Route::get('/', LocaleRedirectController::class)->name('root');

// Batch 4.2 - not inside the {locale} group below: the click itself isn't
// locale-specific content (it just increments a counter and 302s), and
// keeping it outside means a banner link survives a locale switch without
// needing its own {locale} segment.
Route::get('/banner/{banner}/click', BannerClickController::class)->name('front.banner.click');

// Permanent component library preview — outside the locale system entirely
// (like /admin: no {locale} prefix, no SetLocale), and gated to the local
// environment only so it never ships to production.
if (app()->environment('local')) {
    Route::get('/design-system', function () {
        // dir=rtl/ltr also picks the matching locale, so the RTL/LTR toggle
        // shows real Arabic/English content, not just a flipped direction
        // with the wrong-language text sitting inside it.
        app()->setLocale(request('dir', 'rtl') === 'ltr' ? 'en' : 'ar');

        return view('design-system');
    })->name('design-system');
}

/**
 * One group per supported locale, with a static prefix ('ar'/'en') — NOT
 * LaravelLocalization::setLocale() called bare as the prefix value. That
 * method has a real quirk: called with no argument, it correctly sets the
 * package's internal locale but returns an EMPTY string as its return value
 * whenever the current request has no locale URL segment yet (exactly the
 * bare "/" case) — which silently registered "home" under an empty prefix
 * and collided with the root route above. Looping over known-valid locale
 * strings sidesteps that entirely, and as a side effect gives us the
 * "/xx/anything -> 404" requirement for free: only /ar/* and /en/* are ever
 * registered, so anything else is simply unmatched by any route.
 *
 * SetLocale (app/Http/Middleware/SetLocale.php) is what actually calls
 * LaravelLocalization::setLocale($locale) — WITH an explicit, already-valid
 * argument this time, which avoids the same quirk (see that file).
 */
foreach (array_keys(LaravelLocalization::getSupportedLocales()) as $locale) {
    Route::group([
        'prefix' => $locale,
        'middleware' => ['localizationRedirect', 'localizationViewPath', SetLocale::class],
    ], function () {
        Route::get('/', HomeController::class)->name('front.home');

        // Batch 4.3 routing decision - flat, single-segment category URL
        // (/{locale}/{category-slug}) and a 2-segment product URL scoped
        // to the PRIMARY category (/{locale}/{category-slug}/{product-slug}).
        // category_translations.slug is unique per locale GLOBALLY (not
        // scoped to a parent - verified against the migration), so a bare
        // slug is enough to resolve any category regardless of its depth
        // in the tree.
        //
        // 🔴 Route-order hazard, documented in CLAUDE.md §14: this single-
        // segment route matches ANY one-segment path under a locale,
        // including a future static Page (e.g. /ar/about). No Page route
        // exists yet (confirmed - no Front\PagesController), so there is
        // no active collision today. Whoever adds static page routes MUST
        // register them BEFORE this line, not after - Laravel matches the
        // first route whose pattern fits, and both are the same shape
        // (one segment) so only registration order decides which wins.
        Route::get('/{categorySlug}/{productSlug}', ProductController::class)->name('front.product.show');
        Route::get('/{categorySlug}', CategoryController::class)->name('front.category.show');
    });
}
