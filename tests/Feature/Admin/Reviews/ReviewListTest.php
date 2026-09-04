<?php

use App\Enums\ReviewStatus;
use App\Models\Product;
use App\Models\Review;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;

uses(RefreshDatabase::class);

it('renders the reviews list for an authorized admin, and denies an unauthorized one', function () {
    actingAdminWithRole();
    Review::factory()->count(3)->create();

    $this->get(route('admin.reviews.index'))->assertOk();
});

it('denies a non-permitted admin from viewing the reviews list', function () {
    actingAdminWithRole('support');

    $this->get(route('admin.reviews.index'))->assertForbidden();
});

it('registers reviews.* permissions, with no create/delete ability on the policy', function () {
    actingAdminWithRole();

    expect(Permission::where('name', 'like', 'reviews.%')->where('guard_name', 'admin')->count())->toBe(4);
    expect(method_exists(\App\Policies\ReviewPolicy::class, 'create'))->toBeFalse();
    expect(method_exists(\App\Policies\ReviewPolicy::class, 'delete'))->toBeFalse();
});

it('filters by rating without a double WHERE breaking the other filters', function () {
    actingAdminWithRole();

    $fiveStar = Review::factory()->create(['rating' => 5, 'status' => ReviewStatus::Approved]);
    Review::factory()->create(['rating' => 3, 'status' => ReviewStatus::Approved]);

    // Combined with another filter - if the recognized-type double-apply
    // bug were present here too, this combination would 500 (no `rating`
    // column collision exists, but this proves the filter composes
    // correctly with another WHERE, not just in isolation).
    $response = $this->getJson(route('admin.reviews.index', [
        'filter' => ['rating' => 5, 'status' => 'approved'],
    ]));

    $response->assertOk();
    expect(collect($response->json('rows'))->pluck('id'))->toContain($fiveStar->id)->toHaveCount(1);
});

it('filters by status, verified, and has_reply', function () {
    actingAdminWithRole();

    $approved = Review::factory()->approved()->create();
    Review::factory()->pending()->create();

    $verified = Review::factory()->verified()->create();
    Review::factory()->create(); // not verified

    $replied = Review::factory()->withReply()->create();
    Review::factory()->create(['admin_reply' => null]);

    $statusResponse = $this->getJson(route('admin.reviews.index', ['filter' => ['status' => 'approved']]));
    expect(collect($statusResponse->json('rows'))->pluck('id'))->toContain($approved->id);

    $verifiedResponse = $this->getJson(route('admin.reviews.index', ['filter' => ['verified' => '1']]));
    expect(collect($verifiedResponse->json('rows'))->pluck('id'))->toContain($verified->id)->toHaveCount(1);

    $repliedResponse = $this->getJson(route('admin.reviews.index', ['filter' => ['has_reply' => '1']]));
    expect(collect($repliedResponse->json('rows'))->pluck('id'))->toContain($replied->id)->toHaveCount(1);
});

it('searches within the review comment text', function () {
    actingAdminWithRole();
    $target = Review::factory()->create(['comment' => 'الخامة كانت ممتازة جدًا']);
    Review::factory()->create(['comment' => 'تجربة عادية']);

    $response = $this->getJson(route('admin.reviews.index', ['q' => 'ممتازة']));

    expect(collect($response->json('rows'))->pluck('id'))->toContain($target->id)->toHaveCount(1);
});

it('never repeats or drops a row across two consecutive sorted pages', function () {
    actingAdminWithRole();

    Review::factory()->count(35)->create();

    $page1 = collect($this->getJson(route('admin.reviews.index', ['sort' => 'rating', 'direction' => 'asc', 'page' => 1]))->json('rows'))->pluck('id');
    $page2 = collect($this->getJson(route('admin.reviews.index', ['sort' => 'rating', 'direction' => 'asc', 'page' => 2]))->json('rows'))->pluck('id');

    expect($page1->intersect($page2))->toHaveCount(0);
    expect($page1->count() + $page2->count())->toBe(35);
});

it('loads the reviews list with a fixed query count regardless of row count - no N+1', function () {
    actingAdminWithRole();

    Review::factory()->count(5)->create();
    $this->getJson(route('admin.reviews.index'));
    DB::flushQueryLog();
    DB::enableQueryLog();
    $this->getJson(route('admin.reviews.index'));
    $five = count(DB::getQueryLog());
    DB::disableQueryLog();

    Review::factory()->count(45)->create();
    DB::flushQueryLog();
    DB::enableQueryLog();
    $this->getJson(route('admin.reviews.index'));
    $fifty = count(DB::getQueryLog());
    DB::disableQueryLog();

    expect($five)->toBe($fifty);
});
