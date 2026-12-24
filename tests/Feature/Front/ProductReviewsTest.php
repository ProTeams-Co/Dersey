<?php

use App\Enums\ReviewStatus;
use App\Models\Category;
use App\Models\Product;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

function productWithApprovedReviews(int $count): array
{
    $category = Category::factory()->create();
    $product = Product::factory()->create(['primary_category_id' => $category->id]);

    // Same created_at on purpose: ordering must still be stable across pages.
    Review::factory()->count($count)
        ->sequence(fn ($sequence) => ['comment' => "review-{$sequence->index}-end"])
        ->create(['product_id' => $product->id, 'status' => ReviewStatus::Approved, 'created_at' => '2026-01-01 00:00:00']);

    return [$product, '/ar/'.$category->translate('ar')->slug.'/'.$product->translate('ar')->slug];
}

it('renders only the first 10 reviews, newest first, with a show-more button', function () {
    [, $url] = productWithApprovedReviews(12);

    $response = $this->get($url)->assertOk()
        ->assertSeeInOrder(['review-11-end', 'review-2-end'])
        ->assertDontSee('review-1-end')
        ->assertSee(__('product.reviews_show_more', [], 'ar'));

    expect(substr_count($response->getContent(), 'data-review '))->toBe(10);
});

it('hides the button when everything already fits', function () {
    [, $url] = productWithApprovedReviews(10);

    $this->get($url)->assertOk()->assertSee('review-0-end')->assertDontSee('data-reviews-more', false);
});

it('ignores a page parameter on the product page itself', function () {
    [, $url] = productWithApprovedReviews(12);

    $this->get($url.'?page=2')->assertOk()->assertSee('review-11-end');
});

it('returns every review exactly once across pages', function () {
    [$product] = productWithApprovedReviews(23);
    $html = '';
    $page = 1;

    while ($page) {
        $response = $this->getJson(route('ajax.products.reviews', ['product' => $product->id, 'page' => $page]))->assertOk();
        $html .= $response->json('html');
        $page = $response->json('nextPage');
    }

    preg_match_all('/review-(\d+)-end/', $html, $matches);
    expect(array_map('intval', $matches[1]))->toBe(range(22, 0));
});

it('never exposes unapproved reviews or unpublished products', function () {
    [$product] = productWithApprovedReviews(1);
    Review::factory()->create(['product_id' => $product->id, 'status' => ReviewStatus::Pending, 'comment' => 'secret-pending']);
    $url = route('ajax.products.reviews', $product->id);

    expect($this->getJson($url)->assertOk()->json('html'))->not->toContain('secret-pending');

    DB::table('products')->where('id', $product->id)->update(['status' => 'draft']);
    $this->getJson($url)->assertNotFound();
});

it('answers in the language sent by core/ajax.js', function () {
    [$product] = productWithApprovedReviews(1);
    DB::table('reviews')->update(['admin_reply' => 'thanks']);
    $url = route('ajax.products.reviews', $product->id);

    expect($this->getJson($url, ['X-Locale' => 'en'])->json('html'))->toContain(__('product.admin_reply_label', [], 'en'))
        ->and($this->getJson($url, ['X-Locale' => 'ar'])->json('html'))->toContain(__('product.admin_reply_label', [], 'ar'));
});

it('escapes review text', function () {
    [$product] = productWithApprovedReviews(1);
    DB::table('reviews')->update(['comment' => '<script>alert(1)</script>']);

    expect($this->getJson(route('ajax.products.reviews', $product->id))->json('html'))->not->toContain('<script>');
});

it('still renders when the reviewer account was deleted', function () {
    [, $url] = productWithApprovedReviews(1);
    User::query()->delete();

    $this->get($url)->assertOk()->assertSee('review-0-end');
});
