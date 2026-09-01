<?php

namespace App\Exceptions;

use App\Models\PostCategory;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Thrown by PostCategoryObserver::deleting() - same pattern as
 * CategoryHasDependentsException/CouponHasUsagesException. Deleting a
 * category with posts still assigned to it is refused outright, not
 * silently nulled via posts.post_category_id's own nullOnDelete() (that FK
 * exists for the case a category IS deleted through some other path, not as
 * license to let the admin panel do it silently here).
 */
class PostCategoryHasPostsException extends Exception
{
    public function __construct(public readonly PostCategory $category)
    {
        parent::__construct("PostCategory #{$category->id} cannot be deleted: has posts.");
    }

    public function render(Request $request): JsonResponse|RedirectResponse
    {
        $message = __('errors.post_category_has_posts');

        if ($request->expectsJson()) {
            return response()->json(['message' => $message], 422);
        }

        return back()->with('error', $message);
    }
}
