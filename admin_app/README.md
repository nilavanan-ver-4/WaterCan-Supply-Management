# Surya Water Can — Admin App (Flutter)

Internal admin app for the business owner and delivery staff. **No ads** — AdMob policy: admin/internal tools must not show ads.

## Features

- Login with email/password (admin or staff role)
- Dashboard: daily orders, cans delivered, pending deliveries, revenue, outstanding balances
- Orders: filter by date/status, view details, change status, assign delivery staff, record payments
- Products: add/edit products (name, unit, price, stock)
- Customers: add/edit/block customers, set per-can rate, deposit, empty-can balance
- Delivery staff view: see assigned orders, update status, share live location

## Setup

### Prerequisites

- Flutter SDK 3.3+
- Android Studio or Xcode
- Backend API running (see `backend/README.md`)

### Configuration

```bash
cd admin_app
cp .env.example .env
# edit .env:
#   API_BASE_URL=http://10.0.2.2:8000/api/v1  (Android emulator)
#   API_BASE_URL=http://192.168.1.10:8000/api/v1  (physical device)
#   API_BASE_URL=https://api.surya.example.com/api/v1  (production)
#   GOOGLE_MAPS_API_KEY=YOUR_KEY
```

### Run

```bash
flutter pub get
flutter run
```

### Build APK

```bash
flutter build apk --release
# Output: build/app/outputs/flutter-apk/app-release.apk
```

## Demo accounts

- Admin: `admin@surya.local` / `admin123`
- Staff: `staff@surya.local` / `staff123`
