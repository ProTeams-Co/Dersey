<?php

use App\Models\Page;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

it('auto-generates a slug from the title when none is submitted', function () {
    actingAdminWithRole();

    $this->post(route('admin.pages.store'), [
        'template' => 'default',
        'is_active' => '1',
        'translations' => [
            'ar' => ['title' => 'صفحة تجريبية', 'content' => 'محتوى'],
            'en' => ['title' => 'Test Page', 'content' => 'Content'],
        ],
    ])->assertRedirect();

    $slug = DB::table('page_translations')
        ->join('pages', 'pages.id', '=', 'page_translations.page_id')
        ->where('page_translations.locale', 'en')
        ->where('pages.template', 'default')
        ->value('page_translations.slug');

    expect($slug)->not->toBeNull()->not->toBe('');
});

/**
 * Batch 3.5-C1 Task 2 - HasAutoSlug's uniqueness check (UniqueSlugPerLocale
 * too) queries page_translations directly via DB::table()/newQuery(), with
 * no awareness of the PARENT page's soft-delete state (page_translations
 * itself has no deleted_at of its own) - a slug "taken" by a soft-deleted
 * page's translation must still be treated as taken, not freely reusable.
 */
it('avoids a duplicate slug even when the original page is soft-deleted', function () {
    actingAdminWithRole();
    $deleted = Page::factory()->create();
    $deletedSlug = $deleted->translate('en')->slug;
    $deleted->delete();

    expect(Page::find($deleted->id))->toBeNull();

    $response = $this->postJson(route('admin.pages.store'), [
        'template' => 'default',
        'is_active' => '1',
        'translations' => [
            'ar' => ['title' => 'عنوان جديد', 'content' => 'محتوى'],
            'en' => ['title' => 'New Title', 'slug' => $deletedSlug, 'content' => 'Content'],
        ],
    ]);

    $response->assertStatus(422)->assertJsonValidationErrors('translations.en.slug');
});
