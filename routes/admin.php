<?php

use App\Http\Controllers\Admin\AdminsController;
use App\Http\Controllers\Admin\AttributesController;
use App\Http\Controllers\Admin\Auth\ForgotPasswordController;
use App\Http\Controllers\Admin\Auth\LoginController;
use App\Http\Controllers\Admin\Auth\ResetPasswordController;
use App\Http\Controllers\Admin\BannersController;
use App\Http\Controllers\Admin\BrandsController;
use App\Http\Controllers\Admin\CategoriesController;
use App\Http\Controllers\Admin\CouponsController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\InventoryController;
use App\Http\Controllers\Admin\InventoryMovementsController;
use App\Http\Controllers\Admin\MediaUploadController;
use App\Http\Controllers\Admin\OrderShipmentsController;
use App\Http\Controllers\Admin\OrdersController;
use App\Http\Controllers\Admin\PagesController;
use App\Http\Controllers\Admin\PostCategoriesController;
use App\Http\Controllers\Admin\PostsController;
use App\Http\Controllers\Admin\ProductImagesController;
use App\Http\Controllers\Admin\ProductsController;
use App\Http\Controllers\Admin\ProductVariantsController;
use App\Http\Controllers\Admin\ReviewsController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\Admin\TagsController;
use Illuminate\Support\Facades\Route;

// This file is already registered under prefix('admin')->name('admin.') in
// bootstrap/app.php - route names below are bare ("login", "dashboard", ...)
// and resolve to "admin.login", "admin.dashboard", etc. Replaces the old
// TODO(3.0) ping stub (and its admin.admin.ping double-prefix quirk).

Route::middleware('admin.guest')->group(function (): void {
    Route::get('login', [LoginController::class, 'create'])->name('login');
    Route::post('login', [LoginController::class, 'store'])->name('login.store');

    Route::get('forgot-password', [ForgotPasswordController::class, 'create'])->name('password.request');
    Route::post('forgot-password', [ForgotPasswordController::class, 'store'])->name('password.email');

    Route::get('reset-password/{token}', [ResetPasswordController::class, 'create'])->name('password.reset');
    Route::post('reset-password', [ResetPasswordController::class, 'store'])->name('password.update');
});

Route::post('logout', [LoginController::class, 'destroy'])
    ->middleware('admin.auth')
    ->name('logout');

Route::middleware(['admin.auth', 'admin.active'])->group(function (): void {
    Route::get('/', DashboardController::class)->name('dashboard');

    // Temporary upload endpoint shared by admin/media.js (FilePond) and
    // admin/editor.js (CKEditor 5's upload adapter) - see
    // MediaUploadController's docblock for why this is gated by
    // admin.auth/admin.active rather than a Policy.
    Route::post('media', [MediaUploadController::class, 'store'])->name('media.store');
    Route::delete('media/{file}', [MediaUploadController::class, 'destroy'])->name('media.destroy');

    // Index-only demo/verification surface for AdminTable + AdminController
    // (see AdminsController's docblock) - not real admin-account CRUD.
    Route::get('admins', [AdminsController::class, 'index'])->name('admins.index');

    Route::prefix('brands')->name('brands.')->group(function (): void {
        Route::get('/', [BrandsController::class, 'index'])->name('index');
        Route::get('create', [BrandsController::class, 'create'])->name('create');
        Route::post('/', [BrandsController::class, 'store'])->name('store');
        Route::post('bulk-action', [BrandsController::class, 'bulkAction'])->name('bulk-action');
        Route::get('{id}/edit', [BrandsController::class, 'edit'])->name('edit');
        Route::put('{id}', [BrandsController::class, 'update'])->name('update');
        Route::delete('{id}', [BrandsController::class, 'destroy'])->name('destroy');
    });

    Route::prefix('categories')->name('categories.')->group(function (): void {
        Route::get('/', [CategoriesController::class, 'index'])->name('index');
        Route::get('create', [CategoriesController::class, 'create'])->name('create');
        Route::post('/', [CategoriesController::class, 'store'])->name('store');
        Route::get('{id}/edit', [CategoriesController::class, 'edit'])->name('edit');
        Route::put('{id}', [CategoriesController::class, 'update'])->name('update');
        Route::delete('{id}', [CategoriesController::class, 'destroy'])->name('destroy');
        Route::patch('{id}/reorder', [CategoriesController::class, 'reorder'])->name('reorder');
    });

    Route::prefix('attributes')->name('attributes.')->group(function (): void {
        Route::get('/', [AttributesController::class, 'index'])->name('index');
        Route::get('create', [AttributesController::class, 'create'])->name('create');
        Route::post('/', [AttributesController::class, 'store'])->name('store');
        Route::get('{id}/edit', [AttributesController::class, 'edit'])->name('edit');
        Route::put('{id}', [AttributesController::class, 'update'])->name('update');
        Route::delete('{id}', [AttributesController::class, 'destroy'])->name('destroy');
    });

    Route::prefix('products')->name('products.')->group(function (): void {
        Route::get('/', [ProductsController::class, 'index'])->name('index');
        Route::get('create', [ProductsController::class, 'create'])->name('create');
        Route::post('/', [ProductsController::class, 'store'])->name('store');
        // Matches BrandsController's own bulk route exactly (path AND
        // name) - the only other AdminTable screen with a real bulk-route
        // precedent (Categories/Attributes have no bulkActions() at all, so
        // no route to compare against). admin/table.js's shared bulk-action
        // button hardcodes "{table-url}/bulk-action", so this is also the
        // only path that actually works from the browser.
        Route::post('bulk-action', [ProductsController::class, 'bulkAction'])->name('bulk-action');
        Route::get('sku-check', [ProductsController::class, 'skuCheck'])->name('sku-check');
        Route::get('{id}/edit', [ProductsController::class, 'edit'])->name('edit');
        Route::put('{id}', [ProductsController::class, 'update'])->name('update');
        Route::delete('{id}', [ProductsController::class, 'destroy'])->name('destroy');
        // withTrashed() only here, per spec - every other products.* route
        // resolves through the default (non-trashed) scope.
        Route::post('{id}/restore', [ProductsController::class, 'restore'])->name('restore');
        Route::post('{id}/status', [ProductsController::class, 'status'])->name('status');

        // Batch 3.2-B - the variant matrix tab's own actions, kept out of
        // ProductsController (a different controller entirely, see
        // ProductVariantsController's own docblock for why).
        Route::prefix('{id}/variants')->name('variants.')->group(function (): void {
            Route::post('preview', [ProductVariantsController::class, 'preview'])->name('preview');
            Route::post('generate', [ProductVariantsController::class, 'generate'])->name('generate');
            Route::put('/', [ProductVariantsController::class, 'update'])->name('update');
            Route::post('{variantId}/toggle', [ProductVariantsController::class, 'toggle'])->name('toggle');
        });

        // Batch 3.2-C - the image gallery tab's own actions, kept out of
        // ProductsController for the same reason variants.* is (see
        // ProductImagesController's own docblock).
        Route::prefix('{id}/images')->name('images.')->group(function (): void {
            Route::post('/', [ProductImagesController::class, 'store'])->name('store');
            Route::patch('reorder', [ProductImagesController::class, 'reorder'])->name('reorder');
            Route::put('{imageId}', [ProductImagesController::class, 'update'])->name('update');
            Route::post('{imageId}/primary', [ProductImagesController::class, 'primary'])->name('primary');
            Route::delete('{imageId}', [ProductImagesController::class, 'destroy'])->name('destroy');
        });
    });

    // Batch 3.3 - route names are fixed to admin.inventory.* by
    // config/admin-menu.php's existing sidebar entry (seeded well before
    // this batch - see InventoryController's own docblock), not derived
    // from AdminController's default model-name convention.
    Route::prefix('inventory')->name('inventory.')->group(function (): void {
        Route::get('/', [InventoryController::class, 'index'])->name('index');
        Route::get('{id}/threshold', [InventoryController::class, 'editThreshold'])->name('threshold.edit');
        Route::put('{id}/threshold', [InventoryController::class, 'updateThreshold'])->name('threshold');
        Route::get('{id}/adjust', [InventoryController::class, 'createAdjustment'])->name('adjust.create');
        Route::post('{id}/adjust', [InventoryController::class, 'adjust'])->name('adjust');

        Route::prefix('movements')->name('movements.')->group(function (): void {
            Route::get('/', [InventoryMovementsController::class, 'index'])->name('index');
        });
    });

    // Batch 3.4 - index-only + show (no create/store/destroy/bulkAction
    // routes at all - an order is never created or deleted from this
    // screen, and a bulk status change is explicitly out of scope, see
    // OrdersController's own docblock).
    Route::prefix('orders')->name('orders.')->group(function (): void {
        Route::get('/', [OrdersController::class, 'index'])->name('index');
        Route::get('{id}', [OrdersController::class, 'show'])->name('show');
        Route::patch('{id}/note', [OrdersController::class, 'updateNote'])->name('note');
        Route::post('{id}/transition', [OrdersController::class, 'transition'])->name('transition');

        Route::post('{id}/shipments', [OrderShipmentsController::class, 'store'])->name('shipments.store');
        Route::put('{id}/shipments/{shipmentId}', [OrderShipmentsController::class, 'update'])->name('shipments.update');
    });

    Route::prefix('coupons')->name('coupons.')->group(function (): void {
        Route::get('/', [CouponsController::class, 'index'])->name('index');
        Route::get('create', [CouponsController::class, 'create'])->name('create');
        Route::post('/', [CouponsController::class, 'store'])->name('store');
        Route::get('{id}/edit', [CouponsController::class, 'edit'])->name('edit');
        Route::put('{id}', [CouponsController::class, 'update'])->name('update');
        Route::delete('{id}', [CouponsController::class, 'destroy'])->name('destroy');
        Route::post('{id}/toggle', [CouponsController::class, 'toggle'])->name('toggle');
    });

    Route::prefix('banners')->name('banners.')->group(function (): void {
        Route::get('/', [BannersController::class, 'index'])->name('index');
        Route::get('create', [BannersController::class, 'create'])->name('create');
        Route::post('/', [BannersController::class, 'store'])->name('store');
        Route::post('bulk-action', [BannersController::class, 'bulkAction'])->name('bulk-action');
        Route::get('{id}/edit', [BannersController::class, 'edit'])->name('edit');
        Route::put('{id}', [BannersController::class, 'update'])->name('update');
        Route::delete('{id}', [BannersController::class, 'destroy'])->name('destroy');
        Route::post('{id}/toggle', [BannersController::class, 'toggle'])->name('toggle');
    });

    Route::prefix('pages')->name('pages.')->group(function (): void {
        Route::get('/', [PagesController::class, 'index'])->name('index');
        Route::get('create', [PagesController::class, 'create'])->name('create');
        Route::post('/', [PagesController::class, 'store'])->name('store');
        Route::get('{id}/edit', [PagesController::class, 'edit'])->name('edit');
        Route::put('{id}', [PagesController::class, 'update'])->name('update');
        Route::delete('{id}', [PagesController::class, 'destroy'])->name('destroy');
        Route::post('{id}/restore', [PagesController::class, 'restore'])->name('restore');
    });

    Route::prefix('posts')->name('posts.')->group(function (): void {
        Route::get('/', [PostsController::class, 'index'])->name('index');
        Route::get('create', [PostsController::class, 'create'])->name('create');
        Route::post('/', [PostsController::class, 'store'])->name('store');
        Route::get('{id}/edit', [PostsController::class, 'edit'])->name('edit');
        Route::put('{id}', [PostsController::class, 'update'])->name('update');
        Route::delete('{id}', [PostsController::class, 'destroy'])->name('destroy');
        Route::post('{id}/restore', [PostsController::class, 'restore'])->name('restore');
    });

    Route::prefix('post-categories')->name('post-categories.')->group(function (): void {
        Route::get('/', [PostCategoriesController::class, 'index'])->name('index');
        Route::get('create', [PostCategoriesController::class, 'create'])->name('create');
        Route::post('/', [PostCategoriesController::class, 'store'])->name('store');
        Route::get('{id}/edit', [PostCategoriesController::class, 'edit'])->name('edit');
        Route::put('{id}', [PostCategoriesController::class, 'update'])->name('update');
        Route::delete('{id}', [PostCategoriesController::class, 'destroy'])->name('destroy');
    });

    Route::prefix('tags')->name('tags.')->group(function (): void {
        Route::get('/', [TagsController::class, 'index'])->name('index');
        Route::get('create', [TagsController::class, 'create'])->name('create');
        Route::post('/', [TagsController::class, 'store'])->name('store');
        Route::get('{id}/edit', [TagsController::class, 'edit'])->name('edit');
        Route::put('{id}', [TagsController::class, 'update'])->name('update');
        Route::delete('{id}', [TagsController::class, 'destroy'])->name('destroy');
    });

    Route::prefix('reviews')->name('reviews.')->group(function (): void {
        Route::get('/', [ReviewsController::class, 'index'])->name('index');
        Route::post('bulk-action', [ReviewsController::class, 'bulkAction'])->name('bulk-action');
        Route::get('{id}', [ReviewsController::class, 'show'])->name('show');
        Route::post('{id}/status', [ReviewsController::class, 'status'])->name('status');
        Route::post('{id}/reply', [ReviewsController::class, 'reply'])->name('reply');
        Route::delete('{id}/reply', [ReviewsController::class, 'destroyReply'])->name('reply.destroy');
    });

    Route::prefix('settings')->name('settings.')->group(function (): void {
        Route::get('/', [SettingsController::class, 'index'])->name('index');
        Route::put('/', [SettingsController::class, 'update'])->name('update');
    });
});
