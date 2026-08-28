<?php

namespace App\Http\Controllers\Admin;

use App\Enums\BannerPosition;
use App\Http\Controllers\Admin\Concerns\HandlesMediaUploads;
use App\Models\Banner;
use App\Support\Admin\AdminTable;
use App\Support\Admin\Tables\BannersTable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Batch 3.5-B - same "how much does this resource actually need beyond
 * AdminController/HandlesMediaUploads" question BrandsController/
 * CategoriesController already ask (see their own docblocks): rules(),
 * beforeSave() (promoting the two media-picker fields), and one toggle()
 * action for the list's activate/deactivate row button (CouponsController's
 * exact shape - Batch 3.5-A). destroy() is untouched AdminController
 * behavior (a real, unconditional hard delete - decision 3.5-B/3 - no
 * SoftDeletes on Banner, no Observer needed: banner_translations cascades
 * at the DB level, and nothing else references a banner row).
 */
class BannersController extends AdminController
{
    use HandlesMediaUploads;

    protected function newModel(): Model
    {
        return new Banner;
    }

    protected function newTable(Request $request): AdminTable
    {
        return new BannersTable($request);
    }

    protected function bulkActionHandlers(): array
    {
        return [
            'activate' => fn (Banner $banner) => $banner->update(['is_active' => true]),
            'deactivate' => fn (Banner $banner) => $banner->update(['is_active' => false]),
            'delete' => fn (Banner $banner) => $banner->delete(),
        ];
    }

    /**
     * Batch 3.5-A's exact shape - flips is_active from the list's own row
     * action.
     */
    public function toggle(int|string $id): RedirectResponse
    {
        $banner = $this->findOrFail($id);
        $this->authorize('update', $banner);

        $banner->update(['is_active' => ! $banner->is_active]);

        return redirect()->route('admin.banners.index')->with('status', __('admin.crud.updated'));
    }

    /**
     * @return array<string, mixed>
     */
    protected function rules(?Model $model = null): array
    {
        return [
            'position' => ['required', Rule::enum(BannerPosition::class)],
            // required only on create (decision 1.5) - beforeSave() below
            // is what actually protects an existing image from being wiped
            // out on an edit that doesn't touch the picker; this rule only
            // stops a brand-new banner from ever having no image at all.
            'image' => [$model?->exists ? 'nullable' : 'required', 'string'],
            'image_mobile' => ['nullable', 'string'],
            // Decision 3 - a free-text field accepting either an internal
            // path ("/categories/dresses") or a full external URL
            // ("https://..."). Laravel's built-in `url` rule requires a
            // scheme and would reject every internal path outright, so this
            // is a one-off regex instead of a dedicated Rule object -
            // nothing else in the project needs this shape validated, and
            // App\Rules\* is reserved for rules reused across more than one
            // place (see UniqueSlugPerLocale, AttributeValueMustBe*).
            'link' => ['nullable', 'string', 'max:2048', 'regex:/^(https?:\/\/\S+|\/\S*)$/i'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after:starts_at'],
            'sort' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['boolean'],
            'translations.ar.title' => ['nullable', 'string', 'max:255'],
            'translations.ar.subtitle' => ['nullable', 'string', 'max:255'],
            'translations.ar.button_text' => ['nullable', 'string', 'max:255'],
            'translations.ar.alt' => ['required', 'string', 'max:255'],
            'translations.en.title' => ['nullable', 'string', 'max:255'],
            'translations.en.subtitle' => ['nullable', 'string', 'max:255'],
            'translations.en.button_text' => ['nullable', 'string', 'max:255'],
            'translations.en.alt' => ['required', 'string', 'max:255'],
        ];
    }

    /**
     * clicks_count is deliberately absent from rules() above (task's own
     * "not in the form at all" requirement) - $request->validate() never
     * returns it, so it can never reach fill()/save() regardless of what a
     * crafted request body sends. Nothing to strip here; there is nothing
     * to strip.
     *
     * The two promoteUpload() calls are guarded, unlike BrandsController's/
     * CategoriesController's unconditional one-liner
     * ($data['field'] = $this->promoteUpload($data['field'] ?? null, ...)):
     * that pattern sets $data['field'] to null whenever the field is absent
     * from the request (promoteUpload(null, ...) returns null), which would
     * silently wipe out an existing image on every edit that doesn't touch
     * the picker. Guarding here means an untouched field is left out of
     * $data entirely, so fill() never overwrites the model's current value
     * - see the closing report for why this diverges from the Brand/
     * Category precedent instead of copying it verbatim.
     */
    protected function beforeSave(Model $model, array &$data): void
    {
        if (! empty($data['image'] ?? null)) {
            $data['image'] = $this->promoteUpload($data['image'], 'banners');
        } else {
            unset($data['image']);
        }

        if (! empty($data['image_mobile'] ?? null)) {
            $data['image_mobile'] = $this->promoteUpload($data['image_mobile'], 'banners');
        } else {
            unset($data['image_mobile']);
        }
    }
}
