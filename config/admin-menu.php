<?php

/*
|--------------------------------------------------------------------------
| Admin Sidebar Menu
|--------------------------------------------------------------------------
|
| A plain PHP array, not hand-written HTML - the sidebar partial loops over
| this and checks each item's `permission` (a spatie/laravel-permission
| ability string, matching RolePermissionSeeder's {resource}.{action}
| convention) against the current admin before rendering it, so visibility
| is data-driven rather than duplicated in markup.
|
| `route` names below may not be registered yet (categories/products/etc.
| are 3.1+, out of this batch's scope) - the sidebar partial checks
| Route::has() and renders an unlinked, disabled-looking item instead of
| calling route() on a name that doesn't exist. Every batch that adds the
| real controller only needs to register the route under the same name for
| the matching item to "light up" automatically; no menu changes needed.
|
| Only resources that RolePermissionSeeder actually seeds permissions for
| are listed here - inventing menu entries for permissions that don't
| exist yet would either bypass the permission gate or never show for
| anyone, both worse than just not listing them until they're real.
|
*/

return [
    [
        'key' => 'dashboard',
        'label' => 'admin.menu.dashboard',
        'icon' => 'dashboard',
        'route' => 'admin.dashboard',
        'permission' => null,
    ],
    [
        'key' => 'catalog',
        'label' => 'admin.menu.catalog',
        'icon' => 'shirt',
        'children' => [
            ['key' => 'products', 'label' => 'admin.menu.products', 'route' => 'admin.products.index', 'permission' => 'products.view'],
            ['key' => 'categories', 'label' => 'admin.menu.categories', 'route' => 'admin.categories.index', 'permission' => 'categories.view'],
            ['key' => 'brands', 'label' => 'admin.menu.brands', 'route' => 'admin.brands.index', 'permission' => 'brands.view'],
            ['key' => 'attributes', 'label' => 'admin.menu.attributes', 'route' => 'admin.attributes.index', 'permission' => 'attributes.view'],
            ['key' => 'inventory', 'label' => 'admin.menu.inventory', 'route' => 'admin.inventory.index', 'permission' => 'inventory.view'],
        ],
    ],
    [
        'key' => 'orders',
        'label' => 'admin.menu.orders',
        'icon' => 'shopping-cart',
        'route' => 'admin.orders.index',
        'permission' => 'orders.view',
    ],
    [
        'key' => 'customers',
        'label' => 'admin.menu.customers',
        'icon' => 'users',
        'children' => [
            ['key' => 'customers', 'label' => 'admin.menu.customers', 'route' => 'admin.customers.index', 'permission' => 'customers.view'],
            ['key' => 'addresses', 'label' => 'admin.menu.addresses', 'route' => 'admin.addresses.index', 'permission' => 'addresses.view'],
        ],
    ],
    [
        'key' => 'discounts',
        'label' => 'admin.menu.discounts',
        'icon' => 'percent',
        // Batch 3.5-A - this item was already seeded (pre-wired, same
        // "coming soon" pattern as orders was before Batch 3.4), just
        // pointing at a route name the actual screen never registers -
        // "discounts" is this project's permission-resource name for the
        // coupon feature (RolePermissionSeeder's discounts.* permissions,
        // see CouponPolicy), while the controller/routes are named after
        // the model (CouponsController, admin.coupons.*). Corrected here,
        // not by adding a second, redundant menu entry.
        'route' => 'admin.coupons.index',
        'permission' => 'discounts.view',
    ],
    [
        // Batch 3.5-B - a new top-level group (not a flat top-level
        // 'banners' item) so Batch 3.5-C can add 'pages'/'posts' children
        // to it without another menu restructure - both are content-type
        // resources in the same broad sense a shopper never sees mixed
        // with catalog/orders.
        'key' => 'content',
        'label' => 'admin.menu.content',
        'icon' => 'image',
        'children' => [
            ['key' => 'banners', 'label' => 'admin.menu.banners', 'route' => 'admin.banners.index', 'permission' => 'banners.view'],
            // Batch 3.5-C1 - pages/posts under `pages.view`/`posts.view`;
            // post-categories and tags are sub-concerns of the posts
            // screen (PostCategoryPolicy/TagPolicy both check posts.*),
            // not independent permission resources, so they gate on
            // `posts.view` too.
            ['key' => 'pages', 'label' => 'admin.menu.pages', 'route' => 'admin.pages.index', 'permission' => 'pages.view'],
            ['key' => 'posts', 'label' => 'admin.menu.posts', 'route' => 'admin.posts.index', 'permission' => 'posts.view'],
            ['key' => 'post-categories', 'label' => 'admin.menu.post_categories', 'route' => 'admin.post-categories.index', 'permission' => 'posts.view'],
            ['key' => 'tags', 'label' => 'admin.menu.tags', 'route' => 'admin.tags.index', 'permission' => 'posts.view'],
        ],
    ],
    [
        // Batch 3.5-C2 decision - own top-level item, NOT a `content`
        // child. `content`'s own docblock scopes itself to admin-AUTHORED
        // content (pages/posts) - reviews are customer-authored content
        // under moderation (approve/reject/reply), a fundamentally
        // different workflow, and 3.5-C1's own inventory already noted
        // `content`'s docblock never mentions reviews even in passing.
        // Not under `customers` either - a review is about a PRODUCT, not
        // a customer-account concern, and customers.* isn't even built
        // yet (no CustomersController exists - confirmed by grep). A
        // single flat item, not a group, since reviews has no sub-screens
        // the way posts has categories/tags.
        'key' => 'reviews',
        'label' => 'admin.menu.reviews',
        'icon' => 'star',
        'route' => 'admin.reviews.index',
        'permission' => 'reviews.view',
    ],
    [
        'key' => 'settings',
        'label' => 'admin.menu.settings',
        'icon' => 'settings',
        'route' => 'admin.settings.index',
        'permission' => 'settings.view',
    ],
    [
        'key' => 'administration',
        'label' => 'admin.menu.administration',
        'icon' => 'shield',
        'children' => [
            ['key' => 'admins', 'label' => 'admin.menu.admins', 'route' => 'admin.admins.index', 'permission' => 'admins.view'],
            ['key' => 'roles', 'label' => 'admin.menu.roles', 'route' => 'admin.roles.index', 'permission' => 'roles.view'],
        ],
    ],
];
