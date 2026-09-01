<?php

namespace Database\Factories;

use App\Models\TagTranslation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TagTranslation>
 *
 * tag_id must be passed explicitly by the caller (see TagFactory).
 */
class TagTranslationFactory extends Factory
{
    protected $model = TagTranslation::class;

    public function definition(): array
    {
        return [
            'locale' => 'ar',
            'name' => fake('ar_EG')->unique()->word(),
        ];
    }
}
