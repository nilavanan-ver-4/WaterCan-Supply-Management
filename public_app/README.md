# Surya Water Can — Public Customer App (Flutter)

Customer-facing app for ordering water cans and bottles with delivery tracking and Google Mobile Ads (AdMob) monetization.

## Features

- Phone OTP signup/login
- Browse products (20L cans, 1L/5L bottles)
- Place orders with quantity, date, slot (live validation against admin limits)
- Order history with reorder
- Delivery tracking: status timeline + live location map with ETA
- Push notifications (FCM) on status changes
- Address management with map pin
- Google Mobile Ads: banner (home, order history), interstitial (after order placed), native

## AdMob Integration

- **No ads on Admin app** (policy)
- Debug builds use Google's official test ad unit IDs (see `ad_service.dart`)
- Production IDs read from `.env` (never hardcoded in source)
- UMP consent flow (GDPR) before loading ads
- Graceful ad load failure handling (UI never breaks)
- Preloading: interstitial and native ads preloaded on app start
- No accidental-click placements: no ads over order/payment buttons
- Interstitial shown only at natural breaks (after order placed, not mid-flow)

## Setup

### Prerequisites

- Flutter SDK 3.3+
- Android Studio or Xcode
- Backend API running (see `backend/README.md`)
- Google Maps API key (Android/iOS)
- AdMob account with app IDs and ad unit IDs (production)

### Configuration

```bash
cd public_app
cp .env.example .env
# edit .env:
#   API_BASE_URL=http://10.0.2.2:8000/api/v1  (Android emulator)
#   API_BASE_URL=http://192.168.1.10:8000/api/v1  (physical device)
#   API_BASE_URL=https://api.surya.example.com/api/v1  (production)
#   GOOGLE_MAPS_API_KEY=YOUR_KEY
#   ADMOB_APP_ID=ca-app-pub-XXXXXXXXXXXXXXXX~YYYYYYYYYY
#   ADMOB_BANNER_ID=ca-app-pub-XXXXXXXXXXXXXXXX/YYYYYYYYYY
#   ADMOB_INTERSTITIAL_ID=ca-app-pub-XXXXXXXXXXXXXXXX/ZZZZZZZZZZ
#   ADMOB_NATIVE_ID=ca-app-pub-XXXXXXXXXXXXXXXX/WWWWWWWWWW
```

### Run

```bash
flutter pub get
flutter run
```

### Build APK (Play Store ready)

```bash
flutter build apk --release
# Output: build/app/outputs/flutter-apk/app-release.apk
```

### Play Store setup

1. Create app in Google Play Console
2. Upload APK/AAB
3. Add store listing (screenshots, description, privacy policy)
4. Set up in-app purchases (if needed)
5. Submit for review

### AdMob setup

1. Create app in AdMob console
2. Create ad units (banner, interstitial, native)
3. Update `.env` with production ad unit IDs
4. Link AdMob to Play Store app
5. Set up payment info

## Demo accounts

- Customer: phone `+919000000001` (login via OTP; in local dev the OTP is returned in the API response)
