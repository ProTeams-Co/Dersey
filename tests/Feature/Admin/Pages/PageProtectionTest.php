<?php

use App\Models\Page;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('refuses to delete a protected page, with a 422, and the row survives', function () {
    actingAdminWithRole();
    $page = Page::factory()->protected()->create();

    expect($page->canBeDeleted())->toBeFalse();

    $response = $this->deleteJson(route('admin.pages.destroy', $page->id));

    $response->assertStatus(422);
    expect(Page::find($page->id))->not->toBeNull();
});

it('refuses to deactivate a protected page, with a 422', function () {
    actingAdminWithRole();
    $page = Page::factory()->protected()->create(['is_active' => true]);

    $response = $this->putJson(route('admin.pages.update', $page->id), [
        'template' => $page->template,
        'is_active' => '0',
        'translations' => [
            'ar' => ['title' => $page->translate('ar')->title, 'content' => $page->translate('ar')->content],
            'en' => ['title' => $page->translate('en')->title, 'content' => $page->translate('en')->content],
        ],
    ]);

    $response->assertStatus(422);
    expect($page->fresh()->is_active)->toBeTrue();
});

it('refuses to change the template on a protected page, with a 422', function () {
    actingAdminWithRole();
    $page = Page::factory()->protected()->create();

    $response = $this->putJson(route('admin.pages.update', $page->id), [
        'template' => 'default',
        'is_active' => '1',
        'translations' => [
            'ar' => ['title' => $page->translate('ar')->title, 'content' => $page->translate('ar')->content],
            'en' => ['title' => $page->translate('en')->title, 'content' => $page->translate('en')->content],
        ],
    ]);

    $response->assertStatus(422);
    expect($page->fresh()->template)->toBe('about');
});

it('allows deleting a non-protected page', function () {
    actingAdminWithRole();
    $page = Page::factory()->create(); // template: 'default'

    expect($page->canBeDeleted())->toBeTrue();

    $this->delete(route('admin.pages.destroy', $page->id))->assertRedirect();
});
