<?php

namespace App\Models;

use App\Models\Concerns\HasAutoSlug;
use Database\Factories\PageTranslationFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class PageTranslation extends Translation
{
    /** @use HasFactory<PageTranslationFactory> */
    use HasAutoSlug, HasFactory;

    protected $fillable = [
        'page_id',
        'locale',
        'title',
        'slug',
        'content',
        'meta_title',
        'meta_description',
    ];

    protected function slugSourceColumn(): string
    {
        return 'title';
    }
}
