# Surya Water Can — Backend (Laravel 10)

Versioned REST API (`/api/v1`) with Laravel Sanctum token authentication.
Based on the Aqua Cool template (Laravel 10, MySQL, Bootstrap). The template's
existing tables (`users`, `user_details`, `product`, `categories`, `orders`,
`order_items`, …) are kept; everything new is added via migrations — the
imported SQL file (`second_aquacool.sql`) is never edited.

## Stack

- PHP 8.1+ / Laravel 10 / MySQL 8
- Sanctum for API tokens, Kreait Firebase PHP for FCM
- Docker (php-fpm + nginx + mysql) for VPS deployment

## Quick start (local machine)

```bash
cd backend
cp .env.example .env
# edit DB_* in .env (MySQL must be running)
composer install
php artisan key:generate
php artisan migrate --seed
php artisan serve --port=8000
```

Demo accounts (from seeders — change in production):

| Role     | Login                              | Password   |
|----------|------------------------------------|------------|
| Admin    | `admin@surya.local`                | `admin123` |
| Staff    | `staff@surya.local`                | `staff123` |
| Customer | phone `+919000000001` (OTP login)  | —          |

In local/dev the OTP is returned in the API response and written to
`storage/logs/laravel.log`. Set `OTP_EXPOSE_IN_RESPONSE=false` in production.

## Docker (VPS)

```bash
cd backend
cp .env.example .env
# set APP_URL, DB_* passwords, Firebase + SMS credentials
docker compose up -d --build
docker compose exec app php artisan key:generate
docker compose exec app php artisan migrate --seed
```

nginx serves `public/` and proxies PHP to `app:9000`. See `docs/DEPLOYMENT.md`.

## API

- Base URL: `http://localhost:8000/api/v1` (local) / `https://api.surya.example.com/api/v1` (VPS)
- Auth header: `Authorization: Bearer <token>`
- Full reference: `docs/API.md` + `docs/postman-collection.json`

Ordering rules (max cans/day, global cap, slot capacity, cutoff, min qty,
per-customer overrides) are stored in the `settings` / `customer_overrides`
tables and enforced server-side by `App\Services\OrderingRulesService`.
