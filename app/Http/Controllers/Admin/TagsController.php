<?php

namespace App\Http\Controllers\Admin;

use App\Models\Tag;
use App\Rules\UniqueSlugPerLocale;
use App\Support\Admin\AdminTable;
use App\Support\Admin\Tables\TagsTable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

/**
 * The simplest possible admin CRUD screen in this project - `tags` itself
 * has no columns beyond id/timestamps (confirmed by reading the migration
 * before this batch), so there is nothing here but translations. No
 * PostCategoryObserver-style deletion guard - decision (own judgment,
 * see the batch's closing report): a tag is a lightweight, freely reusable
 * label, and `taggables.tag_id` already cascadeOnDelete()s at the DB level,
 * so deleting an in-use tag is allowed and simply removes it from
 * whatever posts had it.
 */
class TagsController extends AdminController
{
    protected function newModel(): Model
    {
        return new Tag;
    }

    protected function newTable(Request $request): AdminTable
    {
        return new TagsTable($request);
    }

    /**
     * @return array<string, mixed>
     */
    protected function rules(?Model $model = null): array
    {
        $rules = [];

        foreach (['ar', 'en'] as $locale) {
            $rules["translations.{$locale}.name"] = ['required', 'string', 'max:255'];
            $rules["translations.{$locale}.slug"] = [
                'nullable', 'string', 'max:255',
                new UniqueSlugPerLocale(
                    'tag_translations',
                    'tag_id',
                    $locale,
                    __('admin.form.locale_'.$locale),
                    $model?->id,
                ),
            ];
        }

        return $rules;
    }
}
