<?php

use App\Models\Page;
use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('renders contact info from settings, and reflects a settings change', function () {
    $setting = Setting::create(['group' => 'contact', 'key' => 'email', 'value' => 'old@dersey.test', 'type' => 'string']);

    $this->get('/ar')->assertSee('old@dersey.test');

    // A real Eloquent ->update() (not a query-builder mass update, which
    // would bypass both the `value` json cast and SettingObserver::saved()
    // entirely) - same save path the real settings screen uses.
    $setting->update(['value' => 'new@dersey.test']);

    $response = $this->get('/ar');
    $response->assertSee('new@dersey.test');
    $response->assertDontSee('old@dersey.test');
});

it('renders footer pages from Page::inFooter(), not the placeholder link list', function () {
    // show_in_footer defaults to true in PageFactory::definition() already.
    Page::factory()->create()
        ->translations()->where('locale', 'ar')->update(['title' => 'صفحة تجريبية للفوتر']);

    $response = $this->get('/ar');

    $response->assertOk();
    $response->assertSee('صفحة تجريبية للفوتر');
    // The Batch 1.5 placeholder link labels must be gone entirely.
    $response->assertDontSee('دليل المقاسات');
});

it('does not show an inactive page in the footer', function () {
    Page::factory()->create(['is_active' => false])
        ->translations()->where('locale', 'ar')->update(['title' => 'صفحة معطّلة']);

    $response = $this->get('/ar');

    $response->assertOk();
    $response->assertDontSee('صفحة معطّلة');
});
