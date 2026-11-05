# Inventory Admin

A small inventory marketplace: a Laravel 13 + Inertia v3 + Vue 3 + Tailwind v4 admin panel (light-purple design) and a Sanctum-secured JSON API under `/api/v1` for a future mobile app. Sellers list products, customers buy them, and the admin oversees everything.

- **Roles:** `admin` (web panel only), `seller`, `customer` (API only).
- **Revenue** counts only orders with status `paid` or `completed`.
- **Checkout is test mode only.** No real payment is ever taken.

## Setup

Requirements: PHP 8.4 (Herd default), Composer, Node 20+.

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate:fresh --seed
php artisan storage:link
```

Set `ADMIN_EMAIL` and `ADMIN_PASSWORD` in `.env` **before** seeding. The admin seeder throws if either is blank. `.env.example` ships with `admin@example.com` / `password` for local use only.

With `APP_ENV=local`, `migrate:fresh --seed` also loads demo data: 5 sellers, 20 customers, 6 categories, 50 products (some low or out of stock, 5 owned by the admin) and about 100 orders over the last 60 days, created through the real order actions. In any other environment only the admin user is seeded.

### Run

```bash
composer run dev
```

Starts the server, queue worker, log tail and Vite. Log in at `/login` with the `.env` admin credentials; non-admins are refused by the web panel.

### Tests and checks

```bash
php artisan test      # Pest
composer lint         # Pint
npm run check         # Vite+ (oxlint/oxfmt)
composer types:check   # PHPStan
npm run build
```

### Switching to MySQL

Edit `.env` only, no code changes:

```
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=inventory
DB_USERNAME=root
DB_PASSWORD=
```

Then run `php artisan migrate:fresh --seed`. Set `APP_URL` correctly: image URLs in API responses are absolute and built from it.

## API

Base path `/api/v1`. Authenticated routes need `Authorization: Bearer <token>` and `Accept: application/json`. Tokens come from register or login.

### Conventions

| Case                                     | Shape                                                                                                                                                                             |
| ---------------------------------------- | --------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Single resource                          | Bare object (no `data` wrapper) for users, products, orders                                                                                                                       |
| Plain list                               | `{ "data": [...] }` (categories)                                                                                                                                                  |
| Paginated list (20/page)                 | `{ "data": [...], "links": {...}, "meta": {...} }`                                                                                                                                |
| Validation error                         | 422 `{ "message", "errors": { "field": ["..."] } }`                                                                                                                               |
| Domain error                             | 422 `{ "message", "error": "<code>", ... }`. Codes: `insufficient_stock` (with `product_ids`), `cart_empty`, `order_not_payable`, `invalid_status_transition` (with `from`, `to`) |
| Suspended account                        | 403 `{ "message", "error": "account_suspended" }`                                                                                                                                 |
| Unauthenticated / wrong role / not owner | 401 / 403 / 403                                                                                                                                                                   |
| Rate limit                               | 429. `throttle:api` is 60/min (per user, else per IP); login and register also have `throttle:auth`, 6/min per IP                                                                 |

Money values are 2-decimal strings (`"19.90"`). Dates are ISO 8601. Image `url`s are absolute; image `path`s are storage-relative.

### Auth

| Method | Path        | Auth  | Request                                                                                                                        | Response                                                                                      |
| ------ | ----------- | ----- | ------------------------------------------------------------------------------------------------------------------------------ | --------------------------------------------------------------------------------------------- |
| POST   | `/register` | none  | `name`, `email`, `password`, `password_confirmation`, `role` (`customer` or `seller`), optional `phone`, `shop_name` (sellers) | 201 `{ token, user }`                                                                         |
| POST   | `/login`    | none  | `email`, `password`, `device_name` (required, names the issued token)                                                          | 200 `{ token, user }`. 422 for wrong credentials or an admin account; 403 `account_suspended` |
| POST   | `/logout`   | token | none                                                                                                                           | 204                                                                                           |
| GET    | `/me`       | token | none                                                                                                                           | user                                                                                          |

`user` = `{ id, name, email, phone, role, shop_name, status }`.

### Catalog (any authenticated user)

| Method | Path             | Request                                              | Response                                                   |
| ------ | ---------------- | ---------------------------------------------------- | ---------------------------------------------------------- |
| GET    | `/products`      | query: `search` (name or SKU), `category_id`, `page` | paginated products. Only active products of active sellers |
| GET    | `/products/{id}` | none                                                 | product, or 404 if not visible                             |
| GET    | `/categories`    | none                                                 | `{ data: [{ id, name }] }`                                 |

`product` = `{ id, name, slug, description, sku, price, stock, status, images: [{ path, url }], category: {id, name}|null, seller: {id, name, shop_name}|null }`.

### Seller (role `seller`, prefix `/seller`)

| Method    | Path                    | Request                                                                                                                                                        | Response                               |
| --------- | ----------------------- | -------------------------------------------------------------------------------------------------------------------------------------------------------------- | -------------------------------------- |
| GET       | `/seller/products`      | `page`                                                                                                                                                         | paginated own products                 |
| POST      | `/seller/products`      | multipart/JSON: `name`, `sku` (unique), `price`, `stock`, `status` (`active`/`inactive`), optional `description`, `category_id`, `images[]` (max 5, 2 MB each) | 201 product. Goes live immediately     |
| GET       | `/seller/products/{id}` | none                                                                                                                                                           | product (403 if not yours)             |
| PUT/PATCH | `/seller/products/{id}` | same fields, plus `remove_images[]`                                                                                                                            | product (see below)                    |
| DELETE    | `/seller/products/{id}` | none                                                                                                                                                           | 204 (soft delete)                      |
| GET       | `/seller/orders`        | `page`                                                                                                                                                         | paginated orders containing your items |

Product updates: `PUT`/`PATCH` validate like create, so send every required field (`name`, `sku`, `price`, `stock`, `status`), not just the changed ones. PHP does not parse multipart bodies on `PUT`, so when an update includes `images[]`, send it as `POST /api/v1/seller/products/{id}` with a `_method=PUT` form field. `remove_images[]` takes the `path` values from the product's `images` (e.g. `products/abc.jpg`), not the URLs. A product can hold at most 5 images after removals and uploads.

`seller order` = `{ id, number, status, created_at, customer: {name}, items: [{ id, product_id, product_name, unit_price, quantity, line_total }], seller_total }`. Only your own lines and `seller_total` are included. `seller_id` is always taken from the token, never the request.

### Customer (role `customer`)

| Method | Path                     | Request                         | Response                                                                                                                                                    |
| ------ | ------------------------ | ------------------------------- | ----------------------------------------------------------------------------------------------------------------------------------------------------------- |
| GET    | `/cart`                  | none                            | cart                                                                                                                                                        |
| POST   | `/cart/items`            | `product_id`, `quantity` (>= 1) | 200 cart. 422 `insufficient_stock` when over stock                                                                                                          |
| PATCH  | `/cart/items/{product}`  | `quantity` (>= 1)               | cart                                                                                                                                                        |
| DELETE | `/cart/items/{product}`  | none                            | cart                                                                                                                                                        |
| POST   | `/checkout`              | none                            | 201 `{ order, test_mode_message }`. Creates a **pending, unpaid** order from the cart; stock is not touched yet                                             |
| POST   | `/orders/{order}/pay`    | none                            | 200 `{ order, payment: { reference, method: "test" }, test_mode_message }`. Decrements stock, clears the cart. Paying twice returns 422 `order_not_payable` |
| GET    | `/orders`                | `page`                          | paginated own orders, newest first                                                                                                                          |
| GET    | `/orders/{order}`        | none                            | order (403 if not yours)                                                                                                                                    |
| POST   | `/orders/{order}/cancel` | none                            | order. Pending orders only (403 for a paid order; only an admin can cancel those)                                                                           |

`cart` = `{ items: [{ product_id, quantity, unit_price, line_total, product }], subtotal }`.
`order` = `{ id, number, status, payment_status, subtotal, total, paid_at, created_at, items: [{ product_id, product_name, unit_price, quantity, line_total }] }`. Item names and prices are snapshots, so old orders stay readable after a product is deleted.

### Public

| Method | Path               | Response                                                                      |
| ------ | ------------------ | ----------------------------------------------------------------------------- |
| GET    | `/settings/public` | `{ store_name, currency_code, currency_symbol, test_mode_message }` (no auth) |

### Test mode

Checkout uses a fake gateway that always succeeds. **The mobile app must display `test_mode_message`** (default: "This is a testing site only. No real payment will be taken.") wherever it shows checkout or payment, taking the text from `/settings/public` or from the checkout and pay responses. Admins can edit it under Settings.

## Admin panel

A light-purple Inertia UI: dashboard (revenue, orders, top products and sellers, low and out-of-stock panels, 30-day chart), products, categories, customers, sellers, orders (with the allowed status transitions: paid to completed or cancelled, pending to cancelled) and settings.

## Phase 2: NativePHP

The mobile app is planned with NativePHP, consuming this `/api/v1` over Sanctum tokens. Keep the API contract above stable, and keep test-mode messaging in the app until a real payment gateway replaces the test gateway.
