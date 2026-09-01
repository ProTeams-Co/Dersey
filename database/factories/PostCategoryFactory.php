<?php

namespace Database\Factories;

use App\Models\PostCategory;
use App\Models\PostCategoryTranslation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PostCategory>
 */
class PostCategoryFactory extends Factory
{
    protected $model = PostCategory::class;

    public function definition(): array
    {
        return [
            'sort' => fake()->numberBetween(0, 100),
        ];
    }

    public function configure(): static
    {
        return $this->afterCreating(function (PostCategory $category) {
            $name = fake()->unique()->words(2, true);

            PostCategoryTranslation::factory()->create([
                'post_category_id' => $category->id,
                'locale' => 'ar',
                'name' => fake('ar_EG')->unique()->words(2, true),
            ]);

            PostCategoryTranslation::factory()->create([
                'post_category_id' => $category->id,
                'locale' => 'en',
                'name' => $name,
            ]);
        });
    }
}
