<?php

namespace App\Models;

use App\Models\Concerns\HasAutoSlug;
use App\Observers\ProductTranslationObserver;
use Database\Factories\ProductTranslationFactory;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[ObservedBy([ProductTranslationObserver::class])]
class ProductTranslation extends Translation
{
    /** @use HasFactory<ProductTranslationFactory> */
    use HasAutoSlug, HasFactory;

    protected $fillable = [
        'product_id',
        'locale',
        'name',
        'slug',
        'short_description',
        'description',
        'material',
        'care_instructions',
    ];

    /**
     * Batch 4.3 - ProductTranslationObserver needs the owning Product (not
     * just its id) to resolve primaryCategory for Product::seoPath(). Not
     * used for display anywhere (translate() never reads this).
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
