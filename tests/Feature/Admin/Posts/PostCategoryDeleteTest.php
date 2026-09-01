<?php

use App\Models\Post;
use App\Models\PostCategory;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('refuses to delete a post category that has posts, with a 422, and the row survives', function () {
    actingAdminWithRole();
    $category = PostCategory::factory()->create();
    Post::factory()->create(['post_category_id' => $category->id]);

    expect($category->canBeDeleted())->toBeFalse();

    $response = $this->deleteJson(route('admin.post-categories.destroy', $category->id));

    $response->assertStatus(422);
    expect(PostCategory::find($category->id))->not->toBeNull();
});

it('allows deleting a post category with no posts', function () {
    actingAdminWithRole();
    $category = PostCategory::factory()->create();

    expect($category->canBeDeleted())->toBeTrue();

    $this->delete(route('admin.post-categories.destroy', $category->id))->assertRedirect();

    expect(PostCategory::find($category->id))->toBeNull();
});
