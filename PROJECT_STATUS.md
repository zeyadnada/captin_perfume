# Project Status

## Current Position

- Roadmap phase: Phase 8 in progress (Task 1 security review done). Phase 6 payment methods/integration and shipping, and Phase 7 API development, are still pending.
- Current modules: Admin (CoolAdmin) + Localization + Kalles storefront (home-classic chrome + catalog + session cart + COD checkout + address book + order history + checkout coupons + verified-purchase product reviews) + order, review, and low-stock notifications + admin dashboard analytics and reports + password reset and security hardening
- Status: Storefront and admin forgot-password flows work, and the security review fixes for account takeover, role lockout, guest confirmation, and public write throttling are in place
- Next pending: Phase 8 – Query optimization. Still outstanding: Phase 6 payment methods and shipping, Phase 7 API development

## Completed Work

### Phase 1 - Project Foundation

- Laravel 13 project inspected and configured.
- PHP 8.3 application and MySQL application database configured.
- CoolAdmin template assets integrated under `public/cooladmin`.
- Admin and authentication Blade layout foundations created.
- Admin dashboard route and reusable admin layout added.
- Root dashboard route added.
- Application name and timezone configured.
- Session-based admin authentication (login, logout, remember me).
- CoolAdmin login page using the auth layout.
- `auth` / `guest` middleware protecting admin routes and the login form.
- Default admin seeder: `super@example.com` / `password` (local only; skipped when `APP_ENV=production`).
- Authentication feature tests; existing admin feature tests authenticate via `actingAs`.
- Spatie Laravel Permission installed (`spatie/laravel-permission`).
- Permission tables migrated; `HasRoles` on the User model.
- `Permission` and `Role` enums plus `RolePermissionSeeder` (admin role with full catalog).
- Default admin user assigned the `admin` role.
- Spatie middleware aliases registered; admin routes guarded with `auth` + `staff` (user must have at least one role).
- Role/permission feature tests; `actingAsAdmin()` assigns the admin role.
- Admin Policies for Brand, Category, Product, ProductVariant, ProductImage, stock, and stock movements.
- Form Request `authorize()` and controller `$this->authorize()` wired to Policies / Spatie permissions.
- Sidebar nav items gated with `@can` / permission checks.
- `actingAsAdminWithout()` helper and admin authorization feature tests.
- Administration section (Users + Roles CRUD) above Master Data in the sidebar.
- User and Role policies, Form Requests, CoolAdmin views, EN/AR strings.
- Dual roles: `super_admin` (all permissions) and `admin` (all except Users/Roles).
- Seeded `super@example.com` is `super_admin`; system-role safety protects `super_admin` and `admin`.
- Nullable `phone` on users (admin create/edit/index).
- Users/Roles feature tests.

Phase 1 authentication, authorization, and staff administration are complete.

### Phase 2 - Brands Management

- Added the `brands` migration with:
  - Name
  - Unique slug
  - Description
  - Logo
  - Active status
  - Soft deletion
- Added the `Brand` model and factory.
- Added create and update Form Requests.
- Added brand CRUD controller logic.
- Added search, status filtering, and pagination.
- Added logo upload and replacement handling.
- Added admin index, create, and edit Blade views.
- Added brand resource routes and sidebar navigation.
- Added Brand feature tests.

Verification:

- Brands and homepage feature tests pass: 5 tests, 18 assertions.
- Laravel Pint formatting passes.

### Phase 2 - Categories Management

- Added hierarchical category data, validation, CRUD, search, status filtering, and pagination.
- Added parent relationships and prevention of descendant cycles.
- Added category admin views and sidebar navigation.
- Added Category feature tests.

Verification:

- Category management tests pass: 5 tests, 14 assertions.
- Laravel Pint formatting passes.

### Phase 2 - Product Management

- Added the `products` migration with brand and category relationships, naming/slug/SKU fields, descriptions, active status, and soft deletion.
- Added the `Product` model, factory, and Brand/Category product relationships.
- Added create and update Form Requests with slug/SKU normalization and unique constraints.
- Added product CRUD, search, brand/category/status filtering, and pagination.
- Added CoolAdmin product index, show, create, and edit Blade views and sidebar navigation.
- Added Product feature tests.

### Phase 2 - Product Variants

- Added the `product_variants` migration with structured volume/unit, unique SKU, price, compare-at price, active status, and soft deletion.
- Added the `ProductVariant` model, factory, and Product relationship.
- Added nested product-variant routes and admin CRUD controller.
- Added Store/Update Form Requests with duplicate volume/unit and compare-at-price validation.
- Added CoolAdmin variant index, create, edit, and Product show-page preview views.
- Added variant counts to the Product index and Product feature integration.
- Added Product Variant feature tests.

Verification status:

- Runtime test and Pint results remain pending terminal verification.

### Phase 2 - Product Images

- Added the `product_images` migration with product relationship, public file path, and sort order.
- Added the `ProductImage` model, factory, and product gallery relationship.
- Added nested image routes and the admin gallery controller.
- Added upload and metadata Form Request validation.
- Added multi-image upload, ordering, deletion, and physical file cleanup.
- Added gallery preview and gallery management access to the Product show page.

Verification status:

- Product Image feature tests have been added.
- Runtime test and Pint results remain pending terminal verification.

### Phase 3 - Stock Management

- Added a one-to-one stock record for each product variant.
- Added physical quantity, reserved quantity, available quantity, and low-stock threshold handling.
- Added the inventory index and stock update pages using the CoolAdmin layout.
- Added inventory sidebar navigation.
- Added stock feature tests and route integrity validation.

### Phase 3 - Stock Movements

- Added an append-only movement ledger with incoming/outgoing type, quantity, reason, resulting balance, and optional source references.
- Existing nonzero stock balances are recorded as opening-balance movements when the ledger migration runs.
- Added admin movement history and movement recording pages.
- Stock balance changes and movement records are saved atomically; outgoing movements cannot use reserved stock.
- Removed direct physical quantity editing from inventory settings so on-hand changes must be recorded as movements.
- Added stock movement feature tests.

Verification status:

- Runtime test and Pint results remain pending terminal verification.

### Phase 4 - Localization (EN/AR)

- Added session-based locale switching for English (default) and Arabic.
- Added `SetLocale` middleware, locale switch route/controller, and `available_locales` config.
- Added `lang/en` and `lang/ar` translation files for admin UI, flash messages, pagination, and validation.
- Wired admin Blade views, controllers, and custom validation messages to `__()` helpers.
- Added RTL support for Arabic (`dir="rtl"`, Bootstrap RTL CSS, Cairo font, `rtl.css` overlay).
- Added header language switcher (English / العربية).
- Added locale feature tests.

Verification:

- Locale feature tests pass: 5 tests, 23 assertions.
- Related Category and Inventory tests pass with localization: 17 tests, 52 assertions.
- Laravel Pint formatting passes.

### Phase 5 - Customer Accounts (MaleFashion)

- Copied MaleFashion runtime assets to `public/malefashion` (css, js, img, fonts).
- Added storefront Blade layout and partials (header, footer, offcanvas, preloader, search).
- Public storefront home at `GET /` (placeholder hero shell).
- Split authentication:
  - Customer `/login`, `/register`, `/logout`, `/account` (MaleFashion-styled).
  - Admin `/admin/login` and `/admin/logout` (CoolAdmin).
- Customers use the shared `users` table with no Spatie roles; `User::isStaff()` gates admin access.
- Guest redirects: admin routes → `admin.login`; storefront → `login`.
- EN/AR `storefront` translation files for nav, auth, account, and flash messages.
- Feature tests: admin auth updated; customer auth coverage added.

### Phase 5 - Product Catalog (Kalles)

- Public shop listing at `GET /shop` and product detail at `GET /shop/{product:slug}`.
- Catalog visibility: active product + active brand/category + at least one active variant (`Product::forCatalog()`).
- Shop filters: search, brand slug, category slug, sort (latest / price / name); pagination (12).
- Storefront UI cut over from MaleFashion to **Kalles**: curated assets in `public/kalles`, Blade layout/partials, shop index (left sidebar), PDP (Swiper gallery + volume swatches).
- **Home Classic full port:** near-literal `dist/home-classic.html` → `storefront/home.blade.php` with shared chrome from `header2`, classic footer, top banner, popup, and full `card-model` (quick view / cart / search / account offcanvas).
- Demo sections (trending, blog, Instagram, shipping, mega menus) kept temporarily for full styling experience; cleanup deferred.
- Laravel session locale drives Kalles built-in RTL/LTR (`bootstrap-rtl` / `app-rtl`, `html dir`); demo LTR/RTL footer toggle removed.
- Auth/account inherit home-classic chrome; `public/malefashion` removed.
- EN/AR storefront `shop` and `product` translation keys retained; hero uses `storefront.home.*`.
- Feature tests: `StorefrontCatalogTest` + customer auth coverage; Pint formatting passes.

### Phase 5 - Shopping Cart

- Session cart (`App\Support\Cart`) keyed by `product_variant_id` → quantity; no cart DB tables.
- Public routes: `GET/POST /cart`, `PATCH/DELETE /cart/{variant}` (guest-friendly).
- Stock-aware validation against `availableQuantity()`; does **not** bump `reserved_quantity` (deferred to checkout).
- Catalog rules: only active sellable variants; invalid/out-of-stock lines pruned on resolve.
- PDP add-to-cart form with Alpine-tracked `variant_id`; cart page from Kalles `shopping-cart.html`.
- Live mini-cart offcanvas + header/footer count badges; checkout CTA disabled (coming soon).
- EN/AR `storefront.cart.*` and cart flash strings.
- Feature tests: `StorefrontCartTest` (add, merge, stock ceiling, unavailable, update/remove, page/badge).

### Phase 5 - Checkout

- Guests and logged-in customers can check out from the session cart.
- Checkout page adapted from Kalles `checkout.html`: billing/contact fields, order notes, live order summary, cash on delivery.
- Place Order creates `orders` + `order_items` with snapshotted customer, address, product name, SKU, and price.
- Payment is cash on delivery with pending payment status; shipping and tax are 0 in this phase.
- Order placement runs in a DB transaction with `lockForUpdate`, rechecks sellable stock, increments `reserved_quantity`, and clears the cart. Physical quantity is unchanged until fulfillment.
- Confirmation page at `GET /checkout/success/{order_number}`; visible to the placing session or the owning customer.
- Cart page and mini-cart checkout CTAs enabled.
- EN/AR `storefront.checkout.*` strings.
- Feature tests: `StorefrontCheckoutTest`.

### Phase 5 - Customer Addresses

- Saved addresses belong to logged-in customers only. Guests still type a delivery address at checkout.
- `addresses` table stores reusable recipient and delivery fields, with one default address per customer.
- Account address book: list, create, edit, delete, and set default under `/account/addresses`.
- `AddressPolicy` restricts each customer to their own rows.
- Logged-in checkout prefills the default address, can pick another saved address, and can save a newly typed address.
- Orders still snapshot the submitted delivery fields. Editing or deleting a saved address does not change past orders.
- EN/AR `storefront.addresses.*` strings.
- Feature tests: `StorefrontAddressTest`.

### Phase 6 - Order Management

- Expanded order status to `pending`, `processing`, `shipped`, `delivered`, and `cancelled`. Payment status now includes `paid`.
- Admin order list, filters, and detail page with allowed status actions. Guest orders are visible to staff.
- `OrderService` applies status changes in a transaction with row locks.
- Cancel before ship releases `reserved_quantity` and does not write a stock movement.
- Shipping deducts physical quantity and reservation, then records an outgoing movement referenced to the order.
- Delivery marks cash on delivery as paid.
- Logged-in customers can list and view their own orders under `/account/orders`. Customers cannot cancel.
- `orders.view` and `orders.update` permissions; `OrderPolicy` covers staff permissions and customer ownership.
- EN/AR admin and storefront order strings.
- Feature tests: `AdminOrderTest` and `StorefrontOrderTest`.

### Phase 7 - Coupons and Discounts

- Added store-wide coupons with percentage or fixed amounts, optional start/end dates, minimum order, total usage limit, and per-customer usage limit.
- Admin coupon CRUD with search, type/status filters, CoolAdmin views, EN/AR strings, and `coupons.view|create|update|delete` permissions.
- Customers enter one code on checkout. Guests and logged-in shoppers can both use coupons.
- Checkout preview stores the code in session. Place-order revalidates under `lockForUpdate`, snapshots `coupon_code` and `discount_amount` on the order, increments `times_used`, and writes a `coupon_redemptions` row.
- Per-customer matching uses logged-in `user_id` or checkout email so a guest cannot reuse a one-per-customer code with the same email.
- Cancelling a pending or processing order restores coupon usage and deletes the redemption. The cancelled order keeps the coupon snapshot.
- Discount rows appear on checkout, confirmation, customer order detail, and admin order detail.
- Feature tests: `AdminCouponTest` and `StorefrontCouponTest`.

### Phase 7 - Product Reviews

- Logged-in customers can review a product only after a delivered order that includes it. Guest checkout orders do not qualify.
- One review per customer per product, enforced in `ReviewService` and by a unique `(product_id, user_id)` index.
- New reviews start pending and stay hidden until an admin approves them. The author can still see, edit, or delete their own pending review.
- Editing an approved review returns it to pending so unmoderated text is not shown publicly. After delete, the customer may submit again if they still qualify.
- PDP buy box and shop/related cards show approved average stars and review count. Public reviews include a verified-purchase label.
- Admin moderation: list/search/filter, approve, hide, and delete, with `reviews.view|update|delete` permissions and CoolAdmin views.
- EN/AR storefront and admin strings.
- Feature tests: `StorefrontReviewTest` and `AdminReviewTest`. Catalog coverage updated for the always-visible Reviews tab.

### Phase 7 - Notifications

- Laravel `notifications` table with domain events dispatched after the database transaction commits and queued listeners.
- Orders: customers get email and in-app updates when an order is placed, shipped, delivered, or cancelled. Guests get email at the checkout address. Staff with `orders.view` get an in-app alert for each new order.
- Reviews: staff with `reviews.view` are alerted when a review is submitted or an approved review is edited. Customers are notified only when their review is approved.
- Low stock: staff with `inventory.view` are alerted once when a variant crosses its low-stock threshold.
- Admin CoolAdmin bell dropdown and notifications page; customer account notifications page with unread count. Each user can only read their own notifications.
- EN/AR strings. Emails use the locale active when the event happened; inbox messages follow the viewer's current language.
- Local mail uses the `log` driver. With `QUEUE_CONNECTION=database`, run `php artisan queue:work` to deliver notifications.
- Feature tests: `NotificationTest`.

### Phase 7 - Reports and Analytics

- `AnalyticsService` computes read-only aggregates from existing tables. Revenue and product sales exclude cancelled orders and are dated by `orders.placed_at`, which now has an index.
- `ReportPeriod` handles preset and custom date ranges, daily or monthly grouping, and previous-period comparisons.
- The dashboard shows revenue, orders, average order value, and new customers, with charts for sales over time, orders by status, top products, and sales by category, plus recent orders and low-stock lists.
- The Reports page covers sales, products, categories and brands, customers, coupons, and inventory, with date filters, totals, sticky table headers, and styled Excel export.
- `reports.view` gates analytics. Existing databases need `php artisan db:seed --class=RolePermissionSeeder`.
- EN/AR strings and RTL chart support.
- Feature tests: `AdminAnalyticsTest`.

### Phase 8 - Security Review

- Added storefront and admin forgot-password / reset-password flows on the shared `users` table. Reset emails pick the admin or storefront form from `User::isStaff()`. The request form always shows the same message so it cannot be used to discover accounts.
- Customer profile email or password changes now require the current password. A password change regenerates the session.
- `super_admin` always keeps the full permission catalog. `admin` and `super_admin` cannot be renamed or deleted.
- Login and logout clear the guest checkout confirmation session key so a shared browser cannot reopen the previous shopper's order page.
- Public cart, checkout, coupon, and review writes are throttled. Coupon apply uses the strictest limit.
- Added baseline security headers, brand logo cleanup on delete, a production seeder guard, and commented production hints in `.env.example`.
- Updated Laravel, Guzzle, Symfony, and related runtime packages after `composer audit`. Email verification, HTTPS/HSTS, trusted proxies, and production mail remain later work.
- Feature tests: `PasswordResetTest` and `SecurityReviewTest`. Full suite: 244 tests.

## Known Pending Items

- Phase 6 – Payment methods and integration.
- Phase 6 – Shipping and delivery management.
- Phase 7 – API development.
- Phase 8 – Query optimization.
- Phase 8 – Caching and queues.
- Phase 8 – Deployment.
- Email verification remains deferred.