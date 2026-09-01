<?php

namespace App\Models;

use App\Models\Concerns\HasAutoSlug;
use Database\Factories\TagTranslationFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class TagTranslation extends Translation
{
    /** @use HasFactory<TagTranslationFactory> */
    use HasAutoSlug, HasFactory;

    protected $fillable = [
        'tag_id',
        'locale',
        'name',
        'slug',
    ];
}
