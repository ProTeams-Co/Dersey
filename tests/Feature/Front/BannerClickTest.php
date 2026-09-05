<?php

use App\Models\Banner;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('increments clicks_count when the banner link is clicked', function () {
    $banner = Banner::factory()->create(['link' => 'https://example.com', 'clicks_count' => 0]);

    $this->get(route('front.banner.click', $banner));

    expect($banner->fresh()->clicks_count)->toBe(1);
});

it('is not clickable when the banner has no link - 404, no increment', function () {
    $banner = Banner::factory()->create(['link' => null, 'clicks_count' => 0]);

    $this->get(route('front.banner.click', $banner))->assertNotFound();

    expect($banner->fresh()->clicks_count)->toBe(0);
});

it('redirects to the exact link stored on the banner', function () {
    $banner = Banner::factory()->create(['link' => 'https://example.com/sale']);

    $this->get(route('front.banner.click', $banner))->assertRedirect('https://example.com/sale');
});

it('redirects to an internal path exactly as stored', function () {
    $banner = Banner::factory()->create(['link' => '/some-page']);

    $this->get(route('front.banner.click', $banner))->assertRedirect('/some-page');
});
