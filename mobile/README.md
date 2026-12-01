# HarbourEdge mobile app (Flutter)

Customer app for iOS and Android. It talks to the store's REST API at `https://harboureg.com/shop/api`;
nothing from this folder is uploaded to cPanel. Staff keep using the web admin panel.

Screens: home (search, categories, featured), category and search lists, product (images, discount, quantity,
add to cart, request a quote), cart, checkout (Saudi address with region and city, delivery method, payment),
Moyasar payment (card/mada, STC Pay, Apple Pay), order confirmation, sign in / register / forgot password,
my orders, my quotes, English/Arabic (right-to-left), contact details.

## Run

```bash
flutter pub get
flutter run \
  --dart-define=API_BASE_URL=https://harboureg.com/shop \
  --dart-define=STOREFRONT_KEY=<key from storage/app/mobile-app-key.txt on the server>
```

Optional: `--dart-define=APPLE_PAY_MERCHANT_ID=merchant.com.harbouredge.store` once Apple Pay is set up in
Moyasar. Against a local store use `API_BASE_URL=http://10.0.2.2:8000` (Android emulator) and the key from the
local `storage/app/mobile-app-key.txt`.

## Build for the stores

```bash
flutter build appbundle --release --dart-define=STOREFRONT_KEY=...   # Google Play
flutter build ipa --release --dart-define=STOREFRONT_KEY=...         # App Store (on a Mac with Xcode)
```

App id: `com.harbouredge.store` (Android and iOS). Before publishing: add the app icon and splash, an Android
signing key, an Apple developer team, and the store listings (screenshots, privacy policy URL
`https://harboureg.com/shop/page/privacy-policy`).

## Checks

`flutter analyze` and `flutter test`.

## Payments

Card payments go through Moyasar's SDK in the app. The app then sends the payment id to
`POST /api/harbouredge/moyasar/confirm`. The store fetches the payment from Moyasar and only creates the order
if it is paid for exactly this cart. They work once the store has live Moyasar keys (after Nafath).
