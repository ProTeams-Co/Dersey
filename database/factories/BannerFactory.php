<?php

namespace Database\Factories;

use App\Enums\BannerPosition;
use App\Models\Banner;
use App\Models\BannerTranslation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Banner>
 */
class BannerFactory extends Factory
{
    protected $model = Banner::class;

    public function definition(): array
    {
        return [
            'position' => BannerPosition::Hero,
            'image' => 'media/banners/'.fake()->uuid().'.jpg',
            'image_mobile' => null,
            'link' => null,
            'starts_at' => null,
            'ends_at' => null,
            'sort' => fake()->numberBetween(0, 100),
            'is_active' => true,
            'clicks_count' => 0,
        ];
    }

    public function configure(): static
    {
        return $this->afterCreating(function (Banner $banner) {
            BannerTranslation::factory()->create([
                'banner_id' => $banner->id,
                'locale' => 'ar',
                'title' => fake('ar_EG')->sentence(3),
                'subtitle' => fake('ar_EG')->optional()->sentence(),
                'button_text' => fake('ar_EG')->optional()->word(),
                'alt' => fake('ar_EG')->sentence(3),
            ]);

            BannerTranslation::factory()->create([
                'banner_id' => $banner->id,
                'locale' => 'en',
                'title' => fake()->sentence(3),
                'subtitle' => fake()->optional()->sentence(),
                'button_text' => fake()->optional()->word(),
                'alt' => fake()->sentence(3),
            ]);
        });
    }

    public function expired(): static
    {
        return $this->state(fn (array $attributes) => [
            'ends_at' => now()->subDay(),
        ]);
    }

    public function notStartedYet(): static
    {
        return $this->state(fn (array $attributes) => [
            'starts_at' => now()->addWeek(),
        ]);
    }
}
