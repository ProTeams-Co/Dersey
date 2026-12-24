<?php

namespace Database\Seeders;

use App\Enums\BannerPosition;
use App\Models\Banner;
use App\Models\BannerTranslation;
use Illuminate\Database\Seeder;

class BannerSeeder extends Seeder
{
    public function run(): void
    {
        if (Banner::query()->exists()) {
            return;
        }

        foreach ($this->banners() as $sort => $data) {
            $banner = Banner::create([
                'position' => $data['position'],
                'image' => $data['image'],
                // No mobile-cropped placeholder was ever uploaded for
                // any position - null, not the desktop image reused, so
                // this honestly reflects "no mobile-specific asset
                // provided" rather than implying one exists. <picture>'s
                // own <source> is only emitted when image_mobile is set
                // (see home.blade.php), so null here just means mobile
                // visitors get the same <img> desktop viewers do - the
                // same graceful fallback the front-end already had before
                // this seeder ever ran real data.
                'image_mobile' => null,
                'link' => $data['link'],
                'sort' => $sort,
                'is_active' => true,
            ]);

            BannerTranslation::create([
                'banner_id' => $banner->id,
                'locale' => 'ar',
                'title' => $data['title_ar'],
                'subtitle' => $data['subtitle_ar'],
                'button_text' => $data['button_ar'],
                'alt' => $data['alt_ar'],
            ]);

            BannerTranslation::create([
                'banner_id' => $banner->id,
                'locale' => 'en',
                'title' => $data['title_en'],
                'subtitle' => $data['subtitle_en'],
                'button_text' => $data['button_en'],
                'alt' => $data['alt_en'],
            ]);
        }
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function banners(): array
    {
        return [
            [
                'position' => BannerPosition::Hero,
                // Was 'media/banners/hero-1.jpg' - never a real file on any
                // disk (storage/app/public/media/ doesn't exist at all).
                // Points at the on-brand placeholder asset instead - see
                // storage/app/public/banners/placeholder-hero.png (copied
                // from public/assets/images/Image_placeholder_banner.png,
                // the file the store owner uploaded sized for exactly this
                // position - 2400x960, matching Hero's aspect-21/9 box).
                'image' => 'banners/placeholder-hero.png',
                'link' => '/collections/summer',
                'title_ar' => 'تشكيلة الصيف وصلت', 'title_en' => 'Summer Collection Has Arrived',
                'subtitle_ar' => 'خصومات تصل لـ30%', 'subtitle_en' => 'Discounts up to 30%',
                'button_ar' => 'تسوق الآن', 'button_en' => 'Shop Now',
                'alt_ar' => 'بانر تشكيلة الصيف', 'alt_en' => 'Summer collection banner',
            ],
            [
                'position' => BannerPosition::Mid,
                // Was 'media/banners/mid-1.jpg' - same fake-path problem.
                // placeholder-wide.png (2400x750) matches Mid/Footer's
                // shared aspect-16/5 box - see home.blade.php.
                'image' => 'banners/placeholder-wide.png',
                'link' => '/collections/men',
                'title_ar' => 'تشكيلة الرجالي الجديدة', 'title_en' => 'New Men\'s Collection',
                'subtitle_ar' => 'أحدث الموديلات', 'subtitle_en' => 'The latest styles',
                'button_ar' => 'اكتشف المزيد', 'button_en' => 'Discover More',
                'alt_ar' => 'بانر تشكيلة الرجالي', 'alt_en' => 'Men\'s collection banner',
            ],
            [
                'position' => BannerPosition::Footer,
                'image' => 'banners/placeholder-wide.png',
                'link' => '/newsletter',
                'title_ar' => 'اشترك في نشرتنا البريدية', 'title_en' => 'Subscribe to Our Newsletter',
                'subtitle_ar' => 'كن أول من يعرف عروضنا', 'subtitle_en' => 'Be the first to know about our offers',
                'button_ar' => 'اشترك الآن', 'button_en' => 'Subscribe Now',
                'alt_ar' => 'بانر الاشتراك بالنشرة البريدية', 'alt_en' => 'Newsletter subscription banner',
            ],
            [
                'position' => BannerPosition::Category,
                // No dedicated size was ever specified for this position
                // (BannerPosition::Category has zero front-end consumers
                // right now - CLAUDE.md §19/Batch 4.1's own dead-position
                // note), so there is no placeholder purpose-built for it.
                // Reusing the wide one is a judgment call, not a confirmed
                // fit - revisit once a real Category-position placement
                // exists to size against.
                'image' => 'banners/placeholder-wide.png',
                'link' => '/categories/dresses',
                'title_ar' => 'فساتين السهرة', 'title_en' => 'Evening Dresses',
                'subtitle_ar' => 'إطلالة مميزة لكل مناسبة', 'subtitle_en' => 'A standout look for every occasion',
                'button_ar' => 'تصفح الفساتين', 'button_en' => 'Browse Dresses',
                'alt_ar' => 'بانر فساتين السهرة', 'alt_en' => 'Evening dresses banner',
            ],
        ];
    }
}
