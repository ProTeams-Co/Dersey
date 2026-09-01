<?php

namespace App\Models;

use App\Observers\PostCategoryObserver;
use App\Support\Traits\HasTranslations;
use Database\Factories\PostCategoryFactory;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[ObservedBy([PostCategoryObserver::class])]
class PostCategory extends Model
{
    /** @use HasFactory<PostCategoryFactory> */
    use HasFactory, HasTranslations;

    protected $fillable = ['sort'];

    protected function casts(): array
    {
        return [
            'sort' => 'integer',
        ];
    }

    protected array $translatable = ['name', 'slug'];

    public function translationModel(): string
    {
        return PostCategoryTranslation::class;
    }

    public function posts(): HasMany
    {
        return $this->hasMany(Post::class);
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
        return $this->posts()->exists() ? ['errors.post_category_has_posts'] : [];
    }
}
