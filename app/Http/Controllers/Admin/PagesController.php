<?php

namespace App\Http\Controllers\Admin;

use App\Models\Page;
use App\Rules\UniqueSlugPerLocale;
use App\Support\Admin\AdminTable;
use App\Support\Admin\Tables\PagesTable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Batch 3.5-C1 - index/create/store/edit/update/destroy all come from
 * AdminController untouched (same "how much does this need beyond the base
 * classes" question every other simple resource controller asks). Page
 * protection (decision 2) is enforced entirely by PageObserver - deleting()
 * for destroy(), saving() for update() flipping is_active/template - not
 * duplicated here, the same split CategoryObserver already established for
 * Category::canBeDeleted().
 */
class PagesController extends AdminController
{
    protected function newModel(): Model
    {
        return new Page;
    }

    protected function newTable(Request $request): AdminTable
    {
        return new PagesTable($request);
    }

    /**
     * Same shape as ProductsController::restore() - the only existing
     * precedent in the project, though nothing there ever links to it from
     * the UI. This one actually gets a row action (see PagesTable).
     */
    public function restore(Request $request, int|string $id): JsonResponse|RedirectResponse
    {
        $model = Page::withTrashed()->findOrFail($id);
        $this->authorize('update', $model);

        $model->restore();

        return $this->respond($request, redirect()->route('admin.pages.index'), __('admin.crud.restored'));
    }

    /**
     * @return array<string, mixed>
     */
    protected function rules(?Model $model = null): array
    {
        $rules = [
            'template' => ['required', 'string', 'max:255'],
            'is_active' => ['boolean'],
            'show_in_footer' => ['boolean'],
            'sort' => ['nullable', 'integer', 'min:0'],
        ];

        foreach (['ar', 'en'] as $locale) {
            $rules["translations.{$locale}.title"] = ['required', 'string', 'max:255'];
            $rules["translations.{$locale}.slug"] = [
                'nullable', 'string', 'max:255',
                new UniqueSlugPerLocale(
                    'page_translations',
                    'page_id',
                    $locale,
                    __('admin.form.locale_'.$locale),
                    $model?->id,
                ),
            ];
            $rules["translations.{$locale}.content"] = ['required', 'string'];
            $rules["translations.{$locale}.meta_title"] = ['nullable', 'string', 'max:255'];
            $rules["translations.{$locale}.meta_description"] = ['nullable', 'string', 'max:500'];
        }

        return $rules;
    }
}
