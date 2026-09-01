<?php

namespace App\Observers;

use App\Exceptions\PageIsProtectedException;
use App\Models\Page;

/**
 * Batch 3.5-C1 decision 2 - enforces Page::canBeDeleted() the same way
 * CategoryObserver enforces Category::canBeDeleted(): the admin UI's
 * disabled-button check and this hard enforcement both read the exact same
 * source of truth, so they can never drift apart.
 *
 * saving() additionally blocks the two ways a protected page could be
 * neutralized without an actual delete() call: flipping is_active to false
 * (same practical effect as deletion - the page becomes unreachable) or
 * changing `template` away from the value that marks it protected in the
 * first place.
 */
class PageObserver
{
    public function deleting(Page $page): void
    {
        if (! $page->canBeDeleted()) {
            throw new PageIsProtectedException($page, 'delete');
        }
    }

    public function saving(Page $page): void
    {
        if (! $page->exists) {
            return;
        }

        // The ORIGINAL (pre-fill) template, not $page->isProtected() at
        // this point - fill() has already overwritten $page->template with
        // the submitted value before saving() ever runs, so checking the
        // model's current state here would check what the row is ABOUT to
        // become, not what it actually was - the exact bug this comment
        // replaced (isProtected() checking the new 'default' value let a
        // template change on an 'about' page sail through unblocked).
        $wasProtected = in_array($page->getOriginal('template'), Page::PROTECTED_TEMPLATES, true);

        if (! $wasProtected) {
            return;
        }

        if ($page->isDirty('template')) {
            throw new PageIsProtectedException($page, 'template');
        }

        if ($page->isDirty('is_active') && ! $page->is_active) {
            throw new PageIsProtectedException($page, 'deactivate');
        }
    }
}
