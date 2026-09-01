<?php

namespace App\Exceptions;

use App\Models\Page;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Thrown by PageObserver for any of the three ways a protected page (one of
 * the 6 Paymob-required pages - see Page::PROTECTED_TEMPLATES) can be
 * tampered with: deleted outright, deactivated (same practical effect as
 * deletion from Paymob's point of view - the page stops being reachable),
 * or having its `template` changed (the only signal that marks it
 * protected in the first place).
 */
class PageIsProtectedException extends Exception
{
    public function __construct(public readonly Page $page, public readonly string $action)
    {
        parent::__construct("Page #{$page->id} is protected: cannot {$action}.");
    }

    public function render(Request $request): JsonResponse|RedirectResponse
    {
        $key = $this->action === 'template'
            ? 'errors.page_template_locked'
            : 'errors.page_is_protected';

        $message = __($key);

        if ($request->expectsJson()) {
            return response()->json(['message' => $message], 422);
        }

        return back()->with('error', $message);
    }
}
