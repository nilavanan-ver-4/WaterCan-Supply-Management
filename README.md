# Surya Water Can — Water Can Supply Management Platform

Complete water can supply management platform with Laravel backend, Flutter admin app, and Flutter public customer app with Google Mobile Ads monetization.

Based on the [Aqua Cool template](https://github.com/Sumedha9717/Aqua_Cool-Water-delivery-store-management) (Laravel 10, MySQL, Bootstrap).

## Architecture

### Backend (`backend/`)
- **Stack**: Laravel 10, MySQL 8, PHP 8.2
- **API**: REST API `/api/v1` with Laravel Sanctum token authentication
- **Deployment**: Docker (php-fpm + nginx + mysql) for VPS
- **Features**:
  - Phone OTP authentication for customers
  - Product management (20L cans, 1L/5L bottles)
  - Customer management (add/edit/block, per-customer rates, deposit, empty-can balance)
  - Order management with status tracking
  - Ordering rules enforcement (max cans/day, global cap, slot capacity, cutoff, min qty)
  - Delivery staff assignment and live location tracking
  - Dashboard with daily stats
  - Push notifications via FCM
  - Payment recording (cash/UPI)

### Admin App (`admin_app/`)
- **Stack**: Flutter 3.3+, Dart 3
- **Platform**: Android APK
- **Users**: Business owner (admin) and delivery staff
- **Features**:
  - Dashboard: daily orders, cans delivered, pending deliveries, revenue, outstanding balances
  - Orders: filter by date/status, assign staff, update status, record payments
  - Products: add/edit products
  - Customers: add/edit/block, manage rates and balances
  - Delivery staff view: assigned orders, live location sharing
- **No ads** (AdMob policy: admin/internal tools must not show ads)

### Public App (`public_app/`)
- **Stack**: Flutter 3.3+, Dart 3
- **Platform**: Android APK (Play Store ready)
- **Users**: Customers
- **Features**:
  - Phone OTP signup/login
  - Browse products
  - Place orders with live validation against admin limits
  - Order history with reorder
  - Delivery tracking: status timeline + live location map with ETA
  - Address management with map pin
  - Push notifications (FCM)
- **Monetization** (Google Mobile Ads):
  - Banner ads on home and order history screens
  - Interstitial ads after order placed (natural break)
  - Native ads
  - UMP consent flow (GDPR)
  - Debug builds use Google test IDs; production IDs from `.env`
  - No accidental-click placements
  - Graceful ad load failure handling

### Documentation (`docs/`)
- `API.md`: Full API reference
- `DEPLOYMENT.md`: Deployment guide for VPS, Play Store, AdMob, Firebase

## Quick Start

### Backend (local development)

```bash
cd backend
cp .env.example .env
# Edit .env: DB_*, SMS_*, FIREBASE_*, etc.
composer install
php artisan key:generate
php artisan migrate --seed
php artisan serve --port=8000
```

Demo accounts:
- Admin: `admin@surya.local` / `admin123`
- Staff: `staff@surya.local` / `staff123`
- Customer: phone `+919000000001` (OTP login)

### Admin App

```bash
cd admin_app
cp .env.example .env
# Edit .env: API_BASE_URL, GOOGLE_MAPS_API_KEY
flutter pub get
flutter run
```

### Public App

```bash
cd public_app
cp .env.example .env
# Edit .env: API_BASE_URL, GOOGLE_MAPS_API_KEY, ADMOB_*
flutter pub get
flutter run
```

Demo customer: phone `+919000000001` (OTP login)

## Deployment

See `docs/DEPLOYMENT.md` for:
- VPS deployment with Docker + Nginx + SSL
- Play Store setup
- AdMob setup
- Firebase setup for push notifications

## API Documentation

See `docs/API.md` for full API reference.

## Database Schema

### Existing tables (from template)
- `users` (with `role_as`: 0=customer, 1=admin, 2=staff)
- `user_details` (extended with Surya fields: area, route, per_can_rate, deposit, etc.)
- `product` (extended with unit, capacity_litres, low_stock_threshold)
- `orders` / `order_items` (extended with delivery scheduling, payment, tracking)
- `categories`, `brands`, `personal_access_tokens` (Sanctum), etc.

### New tables (Surya migrations)
- `settings` (ordering rules, business config)
- `delivery_slots` (time slots with capacity)
- `customer_addresses` (with lat/lng for map pin)
- `otp_codes` (phone OTP)
- `customer_overrides` (per-customer limit overrides)
- `payments` (cash/UPI payment records)
- `empty_can_returns` (empty can balance tracking)
- `order_status_histories` (status change log)
- `delivery_locations` (live location tracking)
- `device_tokens` (FCM device registration)
- `notification_logs` (push notification history)

## Ordering Rules (Server-Side Enforcement)

All ordering rules are stored in the `settings` table and enforced server-side by `App\Services\OrderingRulesService`:

1. **Blocked customers** cannot place orders
2. **Minimum order quantity** (default: 1)
3. **No past dates** for delivery
4. **Cutoff time** for same-day orders (default: 20:00)
5. **Max cans per customer per day** (default: 10, with per-customer overrides)
6. **Global daily order cap** (default: 500)
7. **Slot capacity** (per-slot limit)
8. **Stock availability**

Public app receives validation errors with clear codes (e.g., `max_cans_per_day`, `slot_full`) and displays user-friendly messages.

## AdMob Integration (Public App Only)

### Policies followed
- ✅ No ads on Admin app
- ✅ Google test IDs in debug builds (never hardcoded)
- ✅ Production IDs from `.env` (never in source)
- ✅ UMP consent flow before loading ads
- ✅ No ads over order/payment buttons
- ✅ Interstitial only at natural breaks (after order placed)
- ✅ Graceful ad load failure handling

### Test IDs (debug builds)
- Banner: `ca-app-pub-3940256099942544/6300978111` (Android)
- Interstitial: `ca-app-pub-3940256099942544/1033173712` (Android)
- Native: `ca-app-pub-3940256099942544/2247696110` (Android)
- See `ad_service.dart` for iOS test IDs

### Production setup
1. Create app in AdMob console
2. Create ad units (banner, interstitial, native)
3. Add IDs to `public_app/.env`:
   ```
   ADMOB_APP_ID=ca-app-pub-XXXXXXXXXXXXXXXX~YYYYYYYYYY
   ADMOB_BANNER_ID=ca-app-pub-XXXXXXXXXXXXXXXX/YYYYYYYYYY
   ADMOB_INTERSTITIAL_ID=ca-app-pub-XXXXXXXXXXXXXXXX/ZZZZZZZZZZ
   ADMOB_NATIVE_ID=ca-app-pub-XXXXXXXXXXXXXXXX/WWWWWWWWWW
   ```
4. Rebuild app

## License

MIT License — see `LICENSE` file.
