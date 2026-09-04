<?php

namespace Database\Factories;

use App\Enums\OrderStatus;
use App\Enums\ReviewStatus;
use App\Models\Admin;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Review;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Review>
 *
 * Batch 3.5-C2 - the 2.5-recorded factory debt. is_verified_purchase and
 * helpful_count are deliberately absent from Review::$fillable (system-
 * computed - see ReviewObserver/Review::booted()'s own saving hook), so
 * this factory never sets them directly: verified() links a real
 * order_item_id on a Delivered order and lets the saving hook compute
 * is_verified_purchase itself, exactly like ReviewSeeder already does -
 * forcing the column directly would create a row the observer's own logic
 * says shouldn't be verified, a silent lie the moment anything re-saves it.
 * helpful_count is left at its schema default (0); a test that needs a
 * non-zero count creates real ReviewHelpfulVote rows instead (its own
 * observer computes the count the same way).
 */
class ReviewFactory extends Factory
{
    protected $model = Review::class;

    public function definition(): array
    {
        return [
            'product_id' => Product::factory(),
            'user_id' => User::factory(),
            'order_item_id' => null,
            'rating' => fake()->numberBetween(1, 5),
            'title' => fake('ar_EG')->sentence(3),
            'comment' => fake('ar_EG')->paragraph(),
            'images' => null,
            'status' => ReviewStatus::Pending,
        ];
    }

    public function pending(): static
    {
        return $this->state(fn (array $attributes) => ['status' => ReviewStatus::Pending]);
    }

    public function approved(): static
    {
        return $this->state(fn (array $attributes) => ['status' => ReviewStatus::Approved]);
    }

    public function rejected(): static
    {
        return $this->state(fn (array $attributes) => ['status' => ReviewStatus::Rejected]);
    }

    /**
     * Links a real order_item_id on a Delivered order for the SAME
     * product_id/user_id this review is about, so Review::booted()'s
     * saving hook computes is_verified_purchase = true on its own - not
     * set here directly (see class docblock).
     */
    public function verified(): static
    {
        return $this->state(function (array $attributes) {
            $productId = $attributes['product_id'] ?? Product::factory();
            $userId = $attributes['user_id'] ?? User::factory();

            $order = Order::factory()->create([
                'user_id' => $userId,
                'status' => OrderStatus::Delivered,
            ]);

            $orderItem = OrderItem::factory()->for($order)->create([
                'product_id' => $productId,
            ]);

            return [
                'product_id' => $orderItem->product_id,
                'user_id' => $order->user_id,
                'order_item_id' => $orderItem->id,
            ];
        });
    }

    public function withReply(): static
    {
        return $this->state(fn (array $attributes) => [
            'admin_reply' => fake('ar_EG')->sentence(),
            'replied_at' => now(),
            'replied_by' => Admin::factory(),
        ]);
    }
}
