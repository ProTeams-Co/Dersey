<?php

namespace App\Models;

use App\Models\Concerns\HasAutoSlug;
use Database\Factories\PostCategoryTranslationFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class PostCategoryTranslation extends Translation
{
    /** @use HasFactory<PostCategoryTranslationFactory> */
    use HasAutoSlug, HasFactory;

    protected $fillable = [
        'post_category_id',
        'locale',
        'name',
        'slug',
    ];
}
