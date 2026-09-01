<?php

namespace Database\Factories;

use App\Models\PostCategoryTranslation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PostCategoryTranslation>
 *
 * post_category_id must be passed explicitly by the caller (see
 * PostCategoryFactory).
 */
class PostCategoryTranslationFactory extends Factory
{
    protected $model = PostCategoryTranslation::class;

    public function definition(): array
    {
        return [
            'locale' => 'ar',
            'name' => fake('ar_EG')->unique()->words(2, true),
        ];
    }
}
