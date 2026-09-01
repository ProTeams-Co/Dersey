<?php

namespace App\Models;

use App\Models\Concerns\HasAutoSlug;
use Database\Factories\PostTranslationFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class PostTranslation extends Translation
{
    /** @use HasFactory<PostTranslationFactory> */
    use HasAutoSlug, HasFactory;

    protected $fillable = [
        'post_id',
        'locale',
        'title',
        'slug',
        'excerpt',
        'content',
        'meta_title',
        'meta_description',
    ];

    protected function slugSourceColumn(): string
    {
        return 'title';
    }
}
