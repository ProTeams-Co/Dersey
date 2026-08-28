<?php

namespace App\Models;

use Database\Factories\BannerTranslationFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class BannerTranslation extends Translation
{
    /** @use HasFactory<BannerTranslationFactory> */
    use HasFactory;

    protected $fillable = [
        'banner_id',
        'locale',
        'title',
        'subtitle',
        'button_text',
        'alt',
    ];
}
