<?php

namespace App\Http\Controllers\Admin;

use App\Models\PostCategory;
use App\Rules\UniqueSlugPerLocale;
use App\Support\Admin\AdminTable;
use App\Support\Admin\Tables\PostCategoriesTable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

/**
 * A flat (non-hierarchical) CRUD screen - same "how much does this need
 * beyond the base classes" question BrandsController's own docblock asks.
 * destroy() is untouched AdminController behavior - PostCategoryObserver
 * enforces PostCategory::canBeDeleted() the same split
 * CategoryObserver/CouponObserver already established.
 */
class PostCategoriesController extends AdminController
{
    protected function newModel(): Model
    {
        return new PostCategory;
    }

    protected function newTable(Request $request): AdminTable
    {
        return new PostCategoriesTable($request);
    }

    /**
     * @return array<string, mixed>
     */
    protected function rules(?Model $model = null): array
    {
        $rules = [
            'sort' => ['nullable', 'integer', 'min:0'],
        ];

        foreach (['ar', 'en'] as $locale) {
            $rules["translations.{$locale}.name"] = ['required', 'string', 'max:255'];
            $rules["translations.{$locale}.slug"] = [
                'nullable', 'string', 'max:255',
                new UniqueSlugPerLocale(
                    'post_category_translations',
                    'post_category_id',
                    $locale,
                    __('admin.form.locale_'.$locale),
                    $model?->id,
                ),
            ];
        }

        return $rules;
    }
}
