<?php

namespace App\Models;

use App\Observers\PageObserver;
use App\Support\Traits\HasTranslations;
use Database\Factories\PageFactory;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;

#[ObservedBy([PageObserver::class])]
class Page extends Model
{
    /** @use HasFactory<PageFactory> */
    use HasFactory, HasTranslations, SoftDeletes;

    /**
     * Batch 3.5-C1 decision 2 - the exact `template` values PageSeeder
     * assigns to the 6 pages Paymob requires (with real, reachable URLs)
     * before approving a merchant account (see PageSeeder's own docblock).
     * A named constant, not an `is_system` column - no migration in this
     * batch's scope, and `template` already uniquely identifies these rows
     * ('default' for everything else).
     */
    public const PROTECTED_TEMPLATES = [
        'about',
        'contact',
        'shipping-policy',
        'return-policy',
        'terms',
        'privacy',
    ];

    protected $fillable = [
        'template',
        'is_active',
        'show_in_footer',
        'sort',
    ];

    protected array $translatable = ['title', 'slug', 'content', 'meta_title', 'meta_description'];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'show_in_footer' => 'boolean',
            'sort' => 'integer',
        ];
    }

    public function translationModel(): string
    {
        return PageTranslation::class;
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeInFooter(Builder $query): Builder
    {
        return $query->where('show_in_footer', true);
    }

    public function isProtected(): bool
    {
        return in_array($this->template, self::PROTECTED_TEMPLATES, true);
    }

    public function canBeDeleted(): bool
    {
        return $this->deletionBlockers() === [];
    }

    /**
     * @return list<string>
     */
    public function deletionBlockers(): array
    {
        return $this->isProtected() ? ['errors.page_is_protected'] : [];
    }
}
