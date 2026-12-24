<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     *
     * WithoutModelEvents deliberately not used — SettingObserver and
     * AddressObserver need to actually run during seeding for the seeded
     * data to end up in a correct state (e.g. sample addresses respecting
     * "one default per user"), not just during real requests.
     */
    public function run(): void
    {
        $this->call([
            GovernorateSeeder::class,
            SettingSeeder::class,
            RolePermissionSeeder::class,
            CategorySeeder::class,
            BrandSeeder::class,
            AttributeSeeder::class,
            ProductSeeder::class,
            VariantSeeder::class,
            ShippingSeeder::class,
            CouponSeeder::class,
        ]);

        User::factory()->create([
            'name' => 'Test User',
            'email' => 'test@example.com',
        ]);

        // Needs at least one real User to exist (the Test User above, or
        // any from earlier seeders) - runs last since it depends on
        // products/variants/shipping methods all being seeded already.
        $this->call([
            OrderSeeder::class,
        ]);

        // Batch 2.5 (content/SEO/reviews) - runs after OrderSeeder because
        // ReviewSeeder links verified-purchase reviews to real delivered
        // order items, and RedirectSeeder points at real page slugs from
        // PageSeeder.
        $this->call([
            PageSeeder::class,
            PostCategorySeeder::class,
            TagSeeder::class,
            PostSeeder::class,
            ReviewSeeder::class,
            BannerSeeder::class,
            FaqSeeder::class,
            ContactMessageSeeder::class,
            NewsletterSubscriberSeeder::class,
            SearchLogSeeder::class,
            RedirectSeeder::class,
        ]);

        // Last: fills in photos for the products and hero banner seeded above.
        $this->call(PlaceholderImageSeeder::class);
    }
}
