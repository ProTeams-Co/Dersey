<?php

namespace Database\Factories;

use App\Models\Tag;
use App\Models\TagTranslation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Tag>
 */
class TagFactory extends Factory
{
    protected $model = Tag::class;

    public function definition(): array
    {
        return [];
    }

    public function configure(): static
    {
        return $this->afterCreating(function (Tag $tag) {
            TagTranslation::factory()->create([
                'tag_id' => $tag->id,
                'locale' => 'ar',
                'name' => fake('ar_EG')->unique()->word(),
            ]);

            TagTranslation::factory()->create([
                'tag_id' => $tag->id,
                'locale' => 'en',
                'name' => fake()->unique()->word(),
            ]);
        });
    }
}
