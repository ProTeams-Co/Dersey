<?php

use App\Models\Page;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('soft-deletes a non-protected page and restores it', function () {
    actingAdminWithRole();
    $page = Page::factory()->create();

    $this->delete(route('admin.pages.destroy', $page->id))->assertRedirect();

    expect(Page::find($page->id))->toBeNull();
    expect(Page::withTrashed()->find($page->id))->not->toBeNull();

    $this->post(route('admin.pages.restore', $page->id))->assertRedirect();

    expect(Page::find($page->id))->not->toBeNull();
});
