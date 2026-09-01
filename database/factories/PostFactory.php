<?php

namespace Database\Factories;

use App\Enums\PostStatus;
use App\Models\Post;
use App\Models\PostCategory;
use App\Models\PostTranslation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Post>
 */
class PostFactory extends Factory
{
    protected $model = Post::class;

    public function definition(): array
    {
        return [
            'post_category_id' => PostCategory::factory(),
            'author_id' => null,
            'featured_image' => null,
            'status' => PostStatus::Published,
            'published_at' => now()->subDay(),
            'views_count' => 0,
            'reading_time' => fake()->numberBetween(1, 10),
            'is_featured' => false,
        ];
    }

    public function configure(): static
    {
        return $this->afterCreating(function (Post $post) {
            PostTranslation::factory()->create([
                'post_id' => $post->id,
                'locale' => 'ar',
                'title' => fake('ar_EG')->sentence(4),
                'excerpt' => fake('ar_EG')->sentence(),
                'content' => fake('ar_EG')->paragraphs(4, true),
            ]);

            PostTranslation::factory()->create([
                'post_id' => $post->id,
                'locale' => 'en',
                'title' => fake()->sentence(4),
                'excerpt' => fake()->sentence(),
                'content' => fake()->paragraphs(4, true),
            ]);
        });
    }

    public function draft(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => PostStatus::Draft,
            'published_at' => null,
        ]);
    }

    public function scheduled(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => PostStatus::Scheduled,
            'published_at' => now()->addWeek(),
        ]);
    }
}
