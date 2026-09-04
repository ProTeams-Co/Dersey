<?php

namespace App\Http\Controllers\Admin;

use App\Models\Setting;
use App\Services\SettingsService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Batch 3.6-A - deliberately NOT an AdminController subclass. This screen
 * has no AdminTable list and no create/store/edit/destroy at all (a single
 * tabbed form over a fixed set of keys, decision 1) - forcing newModel()/
 * newTable() onto a screen with no list would fit the base class's own
 * shape worse than just writing authorize() directly, the same reasoning
 * ProductVariantsController's own docblock gives (CLAUDE.md §19) for why
 * it duplicates AdminController::authorize() instead of extending it.
 *
 * index()/update() only ever go through SettingsService::get()/set() -
 * never Setting::query()/Setting::updateOrCreate() directly (task's own
 * explicit rule) - the service's own cache invalidation (SettingObserver)
 * is what keeps a save visible immediately, and this controller has no
 * reason to know that machinery exists at all.
 */
class SettingsController
{
    use AuthorizesRequests;

    public function __construct(private readonly SettingsService $settings) {}

    /**
     * Same override AdminController::authorize() already documents
     * (CLAUDE.md §17) - the trait's default resolves against the `web`
     * guard's user, always null on an admin request.
     */
    public function authorize($ability, $arguments = [])
    {
        return $this->authorizeForUser(Auth::guard('admin')->user(), $ability, $arguments);
    }

    public function index(): View
    {
        $this->authorize('viewAny', Setting::class);

        $groups = collect(config('admin-settings'))->map(
            fn (array $group, string $groupKey) => [
                'label' => $group['label'],
                'fields' => collect($group['fields'])->map(
                    fn (array $field, string $key) => [
                        'type' => $field['type'],
                        // SettingsService::get() with an explicit null
                        // default - decision 1.5: a key defined here but
                        // absent from the database (never seeded, or a
                        // row deleted some other way) renders as an empty
                        // field, not an error.
                        'value' => $this->settings->get("{$groupKey}.{$key}"),
                    ]
                ),
            ]
        );

        return view('admin.settings.index', ['groups' => $groups]);
    }

    /**
     * One group per request, by design (decision: "save button per tab").
     * The submitted `group` selects which slice of config('admin-settings')
     * is even looked at - fields belonging to any other group are never
     * read from the request and never reach SettingsService::set(), so a
     * save on one tab cannot touch another tab's keys even if a crafted
     * request included them.
     */
    public function update(Request $request): JsonResponse|RedirectResponse
    {
        $this->authorize('update', Setting::class);

        $group = $request->string('group')->toString();
        $definitions = config("admin-settings.{$group}.fields");

        abort_if($definitions === null, 404);

        $rules = collect($definitions)->mapWithKeys(
            fn (array $field, string $key) => ["fields.{$key}" => $field['rules']]
        )->all();

        $data = $request->validate($rules);

        foreach ($definitions as $key => $field) {
            if (! array_key_exists($key, $data['fields'] ?? [])) {
                continue;
            }

            $value = $field['type'] === 'boolean'
                ? $request->boolean("fields.{$key}")
                : $data['fields'][$key];

            $this->settings->set("{$group}.{$key}", $value);
        }

        return $this->respond($request, route('admin.settings.index').'#'.$group, __('admin.crud.updated'));
    }

    /**
     * Same shape as AdminController::respond() (not inherited - this
     * controller doesn't extend it, see class docblock) - duplicated
     * rather than shared, the same accepted trade-off CLAUDE.md §19
     * already documents for ProductVariantsController's authorize().
     */
    private function respond(Request $request, string $redirectUrl, string $message): JsonResponse|RedirectResponse
    {
        if ($request->wantsJson() || $request->ajax()) {
            return response()->json(['message' => $message, 'redirect' => $redirectUrl]);
        }

        return redirect($redirectUrl)->with('status', $message);
    }
}
