<?php

namespace App\Exceptions;

use App\Models\Coupon;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Thrown by CouponObserver::deleting() - coupon_usages.coupon_id is
 * cascadeOnDelete (Batch 3.4/3.5-A inventory), so deleting a coupon that
 * was actually redeemed would silently erase its usage audit trail along
 * with it. Same pattern as CategoryHasDependentsException: render()
 * delegates to Coupon::deletionBlockers() so the admin UI's disabled-button
 * check and this hard enforcement can never drift apart.
 */
class CouponHasUsagesException extends Exception
{
    public function __construct(public readonly Coupon $coupon)
    {
        parent::__construct(
            "Coupon #{$coupon->id} cannot be deleted: ".implode(', ', $coupon->deletionBlockers())
        );
    }

    public function render(Request $request): JsonResponse|RedirectResponse
    {
        $message = implode(' ', array_map(
            fn (string $key) => __($key),
            $this->coupon->deletionBlockers()
        ));

        if ($request->expectsJson()) {
            return response()->json(['message' => $message], 422);
        }

        return back()->with('error', $message);
    }
}
