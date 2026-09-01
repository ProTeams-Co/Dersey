<?php

namespace Database\Factories;

use App\Models\Page;
use App\Models\PageTranslation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Page>
 */
class PageFactory extends Factory
{
    protected $model = Page::class;

    public function definition(): array
    {
        return [
            'template' => 'default',
            'is_active' => true,
            'show_in_footer' => true,
            'sort' => fake()->numberBetween(0, 100),
        ];
    }

    public function configure(): static
    {
        return $this->afterCreating(function (Page $page) {
            PageTranslation::factory()->create([
                'page_id' => $page->id,
                'locale' => 'ar',
                'title' => fake('ar_EG')->sentence(3),
                'content' => fake('ar_EG')->paragraphs(3, true),
            ]);

            PageTranslation::factory()->create([
                'page_id' => $page->id,
                'locale' => 'en',
                'title' => fake()->sentence(3),
                'content' => fake()->paragraphs(3, true),
            ]);
        });
    }

    /**
     * A page whose `template` matches one of Page::PROTECTED_TEMPLATES -
     * for tests exercising PageObserver's protection rules, not a real
     * seeded page (those come from PageSeeder specifically).
     */
    public function protected(): static
    {
        return $this->state(fn (array $attributes) => [
            'template' => 'about',
        ]);
    }
}
