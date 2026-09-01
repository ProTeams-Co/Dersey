<?php

use App\Models\Page;
use App\Models\PageTranslation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

it('renders the pages list for an authorized admin, and denies an unauthorized one', function () {
    actingAdminWithRole();
    Page::factory()->count(3)->create();

    $this->get(route('admin.pages.index'))->assertOk();
});

it('denies a non-permitted admin from viewing the pages list', function () {
    actingAdminWithRole('support');

    $this->get(route('admin.pages.index'))->assertForbidden();
});

it('searches by the translated title, normalized', function () {
    actingAdminWithRole();
    app()->setLocale('ar');

    $target = Page::factory()->create();
    PageTranslation::where('page_id', $target->id)->where('locale', 'ar')->update(['title' => 'سياسة الشحن السريع']);

    Page::factory()->create();

    $response = $this->getJson(route('admin.pages.index', ['q' => 'سياسه']));

    expect(collect($response->json('rows'))->pluck('id'))->toContain($target->id)->toHaveCount(1);
});

it('loads the pages list with a fixed query count regardless of row count - no N+1', function () {
    actingAdminWithRole();

    Page::factory()->count(5)->create();
    $this->getJson(route('admin.pages.index'));
    DB::flushQueryLog();
    DB::enableQueryLog();
    $this->getJson(route('admin.pages.index'));
    $five = count(DB::getQueryLog());
    DB::disableQueryLog();

    Page::factory()->count(45)->create();
    DB::flushQueryLog();
    DB::enableQueryLog();
    $this->getJson(route('admin.pages.index'));
    $fifty = count(DB::getQueryLog());
    DB::disableQueryLog();

    expect($five)->toBe($fifty);
});
