<?php

namespace App\Models;

use App\Models\Concerns\HasAutoSlug;
use App\Observers\CategoryTranslationObserver;
use Database\Factories\CategoryTranslationFactory;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[ObservedBy([CategoryTranslationObserver::class])]
class CategoryTranslation extends Translation
{
    /** @use HasFactory<CategoryTranslationFactory> */
    use HasAutoSlug, HasFactory;

    protected $fillable = [
        'category_id',
        'locale',
        'name',
        'slug',
        'description',
        'meta_title',
        'meta_description',
    ];

    /**
     * Batch 4.3 - kept symmetrical with ProductTranslation::product(), even
     * though Category::seoPath() doesn't currently need any of this
     * model's own data (a category's URL is just its own slug - see
     * CLAUDE.md's routing decision). CategoryTranslationObserver still
     * passes the owning Category through, for the same uniform
     * handleSlugChange(Model $translation, Model $owner, Closure
     * $pathBuilder) signature Product's side requires.
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }
}
