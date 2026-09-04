<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ReviewStatus;
use App\Models\Review;
use App\Support\Admin\AdminTable;
use App\Support\Admin\Tables\ReviewsTable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Batch 3.5-C2 - same shape OrdersController's own docblock describes:
 * index (list) is the only AdminController base action this screen uses.
 * create()/store()/edit()/update()/destroy() are never routed at all (see
 * routes/admin.php) - a review is never created, edited (customer content -
 * decision 1), or deleted (decision 2, no SoftDeletes) from this screen.
 * show() replaces edit() entirely; status()/reply()/destroyReply() are the
 * only writes this screen makes, each narrow and named for what it does
 * rather than a generic update().
 */
class ReviewsController extends AdminController
{
    protected function newModel(): Model
    {
        return new Review;
    }

    protected function newTable(Request $request): AdminTable
    {
        return new ReviewsTable($request);
    }

    public function show(int|string $id): View
    {
        $review = $this->findReviewOrFail($id);
        $this->authorize('view', $review);

        return view('admin.reviews.show', ['review' => $review]);
    }

    /**
     * Every relation the show view touches, eager-loaded once - product's
     * own images relation is loaded too (Product::primaryImage() reads the
     * already-loaded collection, never queries on its own - see its own
     * docblock), and orderItem.order for the "reviewed after order #x"
     * link without a second query per row (there's only one row here, but
     * the same with() shape is reused by index()'s table).
     */
    private function findReviewOrFail(int|string $id): Review
    {
        return Review::query()
            ->with(['product.translations', 'product.images', 'user', 'orderItem.order', 'repliedBy'])
            ->findOrFail($id);
    }

    /**
     * Approve/reject - the only path that ever changes review.status.
     * ReviewObserver::saved() recalculates Product.avg_rating/reviews_count
     * automatically on every save (untouched, unmodified - see its own
     * docblock), so this method does nothing beyond the plain status write;
     * the recalculation is not something this controller has to trigger
     * itself.
     */
    public function status(Request $request, int|string $id): JsonResponse|RedirectResponse
    {
        $review = $this->findReviewOrFail($id);
        $this->authorize('update', $review);

        $data = $request->validate([
            'status' => ['required', Rule::in([ReviewStatus::Approved->value, ReviewStatus::Rejected->value])],
        ]);

        $review->update(['status' => $data['status']]);

        return $this->respond($request, redirect()->route('admin.reviews.show', $review->id), __('admin.crud.updated'));
    }

    /**
     * Decision 3 - replied_at/replied_by are never taken from the request,
     * always server-set (now()/the acting admin), on both the initial
     * reply and any later edit - a customer-facing "store manager replied
     * on {date}" must reflect who actually saved the current text, not
     * what a form field happened to submit.
     */
    public function reply(Request $request, int|string $id): JsonResponse|RedirectResponse
    {
        $review = $this->findReviewOrFail($id);
        $this->authorize('update', $review);

        $data = $request->validate([
            'admin_reply' => ['required', 'string'],
        ]);

        $review->update([
            'admin_reply' => $data['admin_reply'],
            'replied_at' => now(),
            'replied_by' => Auth::guard('admin')->id(),
        ]);

        return $this->respond($request, redirect()->route('admin.reviews.show', $review->id), __('admin.crud.updated'));
    }

    public function destroyReply(Request $request, int|string $id): JsonResponse|RedirectResponse
    {
        $review = $this->findReviewOrFail($id);
        $this->authorize('update', $review);

        $review->update([
            'admin_reply' => null,
            'replied_at' => null,
            'replied_by' => null,
        ]);

        return $this->respond($request, redirect()->route('admin.reviews.show', $review->id), __('admin.crud.deleted'));
    }

    /**
     * approve/reject only - no 'delete' key at all (decision 2: no delete
     * route/button/policy method exists for this resource, bulk or
     * otherwise).
     *
     * @return array<string, callable(Model): void>
     */
    protected function bulkActionHandlers(): array
    {
        return [
            'approve' => fn (Review $review) => $review->update(['status' => ReviewStatus::Approved]),
            'reject' => fn (Review $review) => $review->update(['status' => ReviewStatus::Rejected]),
        ];
    }
}
