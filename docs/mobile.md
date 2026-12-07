# Mobile app (Flutter)

Package: `mobile/`. App ID / bundle ID: `com.trivcash.app`. Flutter stable (3.50 / Dart 3.14 at the time of writing, as resolved by CI), Material via the standalone `material_ui` package, Riverpod 3, go_router, Dio, flutter_secure_storage.

## Run locally

```bash
cd mobile
flutter pub get
# Android emulator → Laravel on your machine (php artisan serve --host=0.0.0.0)
flutter run --dart-define=API_BASE_URL=http://10.0.2.2:8000/api/v1
# iOS simulator
flutter run --dart-define=API_BASE_URL=http://127.0.0.1:8000/api/v1
flutter test
flutter analyze
```

Debug builds may use `http://` for local development. **Release builds refuse any non-HTTPS API URL** (`AppConfig.fromEnvironment`). On iOS, local HTTP in debug needs an ATS exception in `ios/Runner/Info.plist` for development only; do not ship it.

## Structure

```
lib/main.dart                     ProviderScope (retry disabled) → TrivCashApp
lib/src/app.dart                  MaterialApp.router, light/dark theme from system
lib/src/router.dart               go_router with auth/verification redirects, shell with bottom nav / rail
lib/src/providers.dart            API client, session notifier, data providers
lib/src/core/                     config, ApiClient (Dio), ApiException, TokenStore (secure storage), money
lib/src/models/models.dart        typed models
lib/src/features/                 auth, dashboard, wallet, compare, travel, goals, offers, support, more/settings
lib/src/widgets/common.dart       StatusBadge, NoticeBox, EmptyState, ErrorRetry, AsyncBody, SectionCard, validators
test/                             API/unit tests and widget tests (fake HTTP adapter)
```

Behaviour: tokens in Keychain/Keystore; any 401 clears the token and returns to sign-in with "session ended"; unverified emails are routed to a verify screen; every list has loading, empty and error-with-retry states; wide screens (≥ 720 dp) use a navigation rail; text wraps and scales; the app shows "not available" for the assistant and plan purchases when the server says so (`GET /status`).

## Release builds

### Android (Google Play)

1. Create an upload keystore (keep it out of git):
   `keytool -genkey -v -keystore ~/trivcash-upload.jks -keyalg RSA -keysize 2048 -validity 10000 -alias upload`
2. Create `mobile/android/key.properties` (git-ignored):
   ```
   storePassword=…
   keyPassword=…
   keyAlias=upload
   storeFile=/absolute/path/trivcash-upload.jks
   ```
3. Set the version in `pubspec.yaml` (`version: 1.0.0+1`).
4. `flutter build appbundle --release --dart-define=API_BASE_URL=https://trivcash.com/api/v1`
5. Upload `build/app/outputs/bundle/release/app-release.aab` to an internal testing track; enable Play App Signing.

Without `key.properties` the release build falls back to debug signing and must not be uploaded.

### iOS (App Store)

1. In Xcode, open `ios/Runner.xcworkspace`, set the team, bundle ID `com.trivcash.app`, and automatic signing.
2. `flutter build ipa --release --dart-define=API_BASE_URL=https://trivcash.com/api/v1`
3. Upload with Xcode Organizer or Transporter; test through TestFlight.

iOS builds need macOS with Xcode; they were **not** built in this project's CI (Linux runners only build an Android debug APK as a compile check).

## App icons and splash

The repository still has Flutter's default icons. Provide:

| Asset | Spec |
|---|---|
| Master icon | 1024×1024 PNG, no transparency (App Store), TrivCash mark on `#0B1F33` |
| Android adaptive icon | foreground 432×432 (safe zone 264×264 centred) + background colour `#0B1F33` |
| Android notification icon | 96×96 white glyph on transparent |
| Splash | background `#0B1F33` (dark) / `#F5F7F9` (light), centred mark ≤ 192 dp, no text |

Generate per-platform sizes with `flutter_launcher_icons` and `flutter_native_splash` (add as dev dependencies) or Xcode/Android Studio asset tools.

## Store listing (draft copy)

- **Name:** TrivCash
- **Short description (80):** Compare your credit cards for a purchase and plan travel with points.
- **Full description:** TrivCash helps you understand the credit card rewards you already have. Add your cards (no card number needed), track points and miles by programme, compare which card earns most on a purchase with the full calculation, and work out whether a flight or hotel is better paid in cash or points. Every result shows its sources, verification dates and assumptions. Estimates are labelled as estimates. TrivCash is not a bank or lender and does not provide financial advice.
- **Category:** Finance. **Privacy policy:** https://trivcash.com/privacy. **Support:** support@trivcash.com.

## Store compliance checklist

- [ ] Privacy policy URL live and matches actual data use
- [ ] Google Play Data safety form: account info (name, email), app activity (in-app actions), financial info entered by the user (card products, balances); encrypted in transit; deletion available in-app and on the web
- [ ] Apple privacy "nutrition label" with the same categories; no tracking
- [ ] In-app account deletion: available (More → Privacy and data) — required by both stores
- [ ] Permissions: Android INTERNET only; iOS none
- [ ] Financial services declarations (Play "Financial features" form): TrivCash offers information tools only, no loans, payments or investment products
- [ ] Demo account for reviewers on a staging/production server with fictional data clearly labelled
- [ ] Screenshots from real builds (phone and tablet sizes)
- [ ] No claims of guaranteed savings, free flights or bank partnerships

## Subscriptions and store billing

The app does **not** sell subscriptions. It shows the user's plan and server-side entitlements read-only. Reasons:

- Apple App Store Review Guideline 3.1.1 requires in-app purchase for digital subscriptions unlocked in the app, with limited exceptions. Linking to web purchase from the app is restricted and varies by storefront.
- Google Play requires Play Billing for digital goods, with user-choice/alternative billing programmes available in some countries including India, each with its own enrolment and fee terms.

Before offering purchases on mobile: decide whether to use StoreKit and Play Billing (e.g. via `in_app_purchase`), add server-side receipt validation and store server notifications (App Store Server Notifications v2, Google Real-time Developer Notifications) mapped to the same `subscriptions` table, align prices including store fees and GST, and get the flow reviewed against the current store policies. Track this as a product/legal decision; nothing in the current code bypasses store billing.

## Deep links

Not implemented. Email links (verification, reset) open the website, which is fully responsive. If you add deep links, use Android App Links / iOS Universal Links with `assetlinks.json` and `apple-app-site-association`, and never put tokens in links.

## Certificate pinning

Not enabled. If added, pin the issuing intermediate or public-key hashes (not the leaf), ship at least two pins (current + backup), have a forced-update path via `min_supported_app_version` in `/status`, and document certificate rotation steps before enabling.

## Testing coverage

See [test-results.md](test-results.md). Widget tests run at 390×844, 320×640 with 2× text scale, and 1024×768. Physical device and iOS simulator testing has not been done.
