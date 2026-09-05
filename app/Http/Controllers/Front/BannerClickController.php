<?php

namespace App\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use App\Models\Banner;
use Illuminate\Http\RedirectResponse;

/**
 * Batch 4.2 - the only place banners.clicks_count ever gets written.
 * increment() (a single atomic `UPDATE ... SET clicks_count = clicks_count
 * + 1`), not save() - concurrent clicks from different visitors must never
 * lose a count to a stale read-modify-write race the way two overlapping
 * ->save() calls would.
 *
 * Security: banners.link is free text (CLAUDE.md §19), validated at the
 * admin form (BannersController::rules()) to be an absolute http(s) URL
 * or a site-relative path - never anything an anonymous visitor supplies
 * (this route takes no redirect target as input, only a {banner} id, so
 * it is not a classic open-redirect gadget: the destination is fixed
 * server-side per banner, never attacker-controlled via a query string).
 * The regex is re-checked here anyway, defense in depth - if a row ever
 * ends up with a malformed `link` some other way (direct DB edit, a
 * future admin-form regression), this route falls back to the homepage
 * instead of blindly redirecting to whatever the column holds.
 */
class BannerClickController extends Controller
{
    private const LINK_PATTERN = '/^(https?:\/\/\S+|\/\S*)$/i';

    public function __invoke(Banner $banner): RedirectResponse
    {
        if (! $banner->link) {
            abort(404);
        }

        $banner->increment('clicks_count');

        if (! preg_match(self::LINK_PATTERN, $banner->link)) {
            return redirect()->route('front.home');
        }

        return redirect($banner->link);
    }
}
