<?php

namespace Database\Factories;

use App\Models\PageTranslation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PageTranslation>
 *
 * page_id must be passed explicitly by the caller (see PageFactory) - same
 * reasoning as BannerTranslationFactory/BrandTranslationFactory.
 */
class PageTranslationFactory extends Factory
{
    protected $model = PageTranslation::class;

    public function definition(): array
    {
        return [
            'locale' => 'ar',
            'title' => fake('ar_EG')->sentence(3),
            'content' => fake('ar_EG')->paragraphs(3, true),
            'meta_title' => null,
            'meta_description' => null,
        ];
    }
}
