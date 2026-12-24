<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PostStatus;
use App\Http\Controllers\Admin\Concerns\HandlesMediaUploads;
use App\Models\Admin;
use App\Models\Post;
use App\Models\PostCategory;
use App\Models\Tag;
use App\Rules\UniqueSlugPerLocale;
use App\Support\Admin\AdminTable;
use App\Support\Admin\Tables\PostsTable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Batch 3.5-C1 - index/create/store/edit/update/destroy come from
 * AdminController; store()/update() only clean the tag checklist first (see
 * sanitizeArrayInputs()). rules()/beforeSave()/afterSave() carry the
 * same weight ProductsController's own docblock describes: tag sync + SEO
 * sync (Post's own version of ProductService::syncRelations() - inlined
 * here rather than a dedicated service class, since Post only has ONE
 * relation needing this treatment, not several).
 */
class PostsController extends AdminController
{
    use HandlesMediaUploads;

    /**
     * @var list<int>|null
     */
    private ?array $pendingTagIds = null;

    /**
     * @var array<string, array<string, mixed>>|null
     */
    private ?array $pendingSeo = null;

    protected function newModel(): Model
    {
        return new Post;
    }

    protected function newTable(Request $request): AdminTable
    {
        return new PostsTable($request);
    }

    public function create(): View
    {
        $this->authorize('create', Post::class);

        return view('admin.posts.create', [
            'model' => $this->newModel(),
            'categoryOptions' => $this->categoryOptions(),
            'tagOptions' => $this->tagOptions(),
        ]);
    }

    public function edit(int|string $id): View
    {
        $model = $this->findOrFail($id);
        $this->authorize('update', $model);

        return view('admin.posts.edit', [
            'model' => $model,
            'categoryOptions' => $this->categoryOptions(),
            'tagOptions' => $this->tagOptions(),
            'selectedTagIds' => $model->tags()->pluck('tags.id')->all(),
        ]);
    }

    public function restore(Request $request, int|string $id): JsonResponse|RedirectResponse
    {
        $model = Post::withTrashed()->findOrFail($id);
        $this->authorize('update', $model);

        $model->restore();

        return $this->respond($request, redirect()->route('admin.posts.index'), __('admin.crud.restored'));
    }

    public function store(Request $request): JsonResponse|RedirectResponse
    {
        $this->sanitizeArrayInputs($request);

        return parent::store($request);
    }

    public function update(Request $request, int|string $id): JsonResponse|RedirectResponse
    {
        $this->sanitizeArrayInputs($request);

        return parent::update($request, $id);
    }

    /**
     * Strips the checklist's own "nothing was checked" placeholder before
     * validation, so the tag_ids.* rule never sees it - the same fix, for
     * the same reason, as ProductsController::sanitizeArrayInputs().
     */
    private function sanitizeArrayInputs(Request $request): void
    {
        if ($request->has('tag_ids')) {
            $request->merge([
                'tag_ids' => collect($request->input('tag_ids', []))
                    ->filter(fn ($id) => $id !== null && $id !== '')
                    ->values()
                    ->all(),
            ]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    protected function rules(?Model $model = null): array
    {
        $status = request()->input('status');

        $rules = [
            'post_category_id' => ['nullable', 'integer', 'exists:post_categories,id'],
            'author_id' => ['nullable', 'integer', 'exists:admins,id'],
            'featured_image' => ['nullable', 'string'],
            'status' => ['required', Rule::enum(PostStatus::class)],
            // Decision 3 - Scheduled with no future published_at is a
            // contradiction (a schedule for nothing), never silently
            // accepted. after:now, not after:today - "later today" is a
            // valid schedule too.
            'published_at' => [
                $status === PostStatus::Scheduled->value ? 'required' : 'nullable',
                'date',
                $status === PostStatus::Scheduled->value ? 'after:now' : null,
            ],
            'reading_time' => ['nullable', 'integer', 'min:0'],
            'is_featured' => ['boolean'],
            'tag_ids' => ['sometimes', 'array'],
            'tag_ids.*' => ['integer', 'exists:tags,id'],
            'seo.ar.title' => ['nullable', 'string', 'max:255'],
            'seo.ar.description' => ['nullable', 'string', 'max:500'],
            'seo.ar.og_image' => ['nullable', 'string'],
            'seo.ar.canonical_url' => ['nullable', 'string', 'max:255'],
            'seo.ar.robots' => ['nullable', 'string'],
            'seo.en.title' => ['nullable', 'string', 'max:255'],
            'seo.en.description' => ['nullable', 'string', 'max:500'],
            'seo.en.og_image' => ['nullable', 'string'],
            'seo.en.canonical_url' => ['nullable', 'string', 'max:255'],
            'seo.en.robots' => ['nullable', 'string'],
        ];

        // array_filter, not leaving the null in place - a null Rule entry
        // (the conditional `after:now` above, when status isn't Scheduled)
        // would otherwise reach the Validator as a literal rule and error.
        $rules['published_at'] = array_values(array_filter($rules['published_at']));

        foreach (['ar', 'en'] as $locale) {
            $rules["translations.{$locale}.title"] = ['required', 'string', 'max:255'];
            $rules["translations.{$locale}.slug"] = [
                'nullable', 'string', 'max:255',
                new UniqueSlugPerLocale(
                    'post_translations',
                    'post_id',
                    $locale,
                    __('admin.form.locale_'.$locale),
                    $model?->id,
                ),
            ];
            $rules["translations.{$locale}.excerpt"] = ['nullable', 'string', 'max:500'];
            $rules["translations.{$locale}.content"] = ['required', 'string'];
        }

        return $rules;
    }

    protected function beforeSave(Model $model, array &$data): void
    {
        if (! empty($data['featured_image'] ?? null)) {
            $data['featured_image'] = $this->promoteUpload($data['featured_image'], 'posts');
        } else {
            unset($data['featured_image']);
        }

        if (! $model->exists && empty($data['author_id'] ?? null)) {
            $admin = Auth::guard('admin')->user();
            $data['author_id'] = $admin instanceof Admin ? $admin->id : null;
        }

        // Decision 3 - Published with no published_at submitted gets "now"
        // rather than failing validation (published_at is `nullable` for
        // every status except Scheduled) or silently staying null (a
        // published post with no publish date makes scopePublished()'s own
        // `published_at <= now()` check exclude it from the public listing
        // it was just marked to appear in).
        if (($data['status'] ?? null) === PostStatus::Published->value && empty($data['published_at'] ?? null)) {
            $data['published_at'] = now();
        }

        $this->pendingTagIds = Arr::pull($data, 'tag_ids', null);
        $this->pendingSeo = $this->promoteSeoImages(Arr::pull($data, 'seo', null));
    }

    protected function afterSave(Model $model, array $data): void
    {
        if ($this->pendingTagIds !== null) {
            $model->tags()->sync($this->pendingTagIds);
        }

        if ($this->pendingSeo !== null) {
            foreach ($this->pendingSeo as $locale => $fields) {
                $fields = array_filter($fields, fn ($value) => $value !== null && $value !== '');

                if ($fields === []) {
                    continue;
                }

                $model->seoMetas()->updateOrCreate(['locale' => $locale], $fields);
            }
        }
    }

    /**
     * @return array<int, string>
     */
    private function categoryOptions(): array
    {
        return PostCategory::query()->with('translations')->orderBy('sort')->get()
            ->mapWithKeys(fn (PostCategory $category) => [$category->id => $category->translate('ar')?->name])
            ->all();
    }

    /**
     * @return array<int, string>
     */
    private function tagOptions(): array
    {
        return Tag::query()->with('translations')->get()
            ->mapWithKeys(fn (Tag $tag) => [$tag->id => $tag->translate('ar')?->name])
            ->all();
    }
}
