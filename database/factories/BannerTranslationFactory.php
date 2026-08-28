<?php

namespace Database\Factories;

use App\Models\BannerTranslation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BannerTranslation>
 *
 * banner_id must be passed explicitly by the caller (see BannerFactory) -
 * same reasoning as BrandTranslationFactory/CategoryTranslationFactory.
 * `alt` is never optional here - the column is NOT NULL at the schema
 * level (banner_translations migration's own docblock).
 */
class BannerTranslationFactory extends Factory
{
    protected $model = BannerTranslation::class;

    public function definition(): array
    {
        return [
            'locale' => 'ar',
            'title' => fake('ar_EG')->sentence(3),
            'subtitle' => fake('ar_EG')->optional()->sentence(),
            'button_text' => fake('ar_EG')->optional()->word(),
            'alt' => fake('ar_EG')->sentence(3),
        ];
    }
}
