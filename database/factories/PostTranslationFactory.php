<?php

namespace Database\Factories;

use App\Models\PostTranslation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PostTranslation>
 *
 * post_id must be passed explicitly by the caller (see PostFactory).
 */
class PostTranslationFactory extends Factory
{
    protected $model = PostTranslation::class;

    public function definition(): array
    {
        return [
            'locale' => 'ar',
            'title' => fake('ar_EG')->sentence(4),
            'excerpt' => fake('ar_EG')->sentence(),
            'content' => fake('ar_EG')->paragraphs(4, true),
            'meta_title' => null,
            'meta_description' => null,
        ];
    }
}
