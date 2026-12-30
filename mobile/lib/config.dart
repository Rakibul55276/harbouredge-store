/// Build-time settings, passed with --dart-define (see README.md).
///
/// flutter run --dart-define=API_BASE_URL=https://shop.harboureg.com --dart-define=STOREFRONT_KEY=pk_storefront_...
class AppConfig {
  /// The store's address; the API lives under /api.
  static const String baseUrl = String.fromEnvironment('API_BASE_URL', defaultValue: 'https://shop.harboureg.com');

  /// The storefront key sent as X-STOREFRONT-KEY on every call (storage/app/mobile-app-key.txt on the server).
  static const String storefrontKey = String.fromEnvironment('STOREFRONT_KEY');

  /// Apple Pay merchant id registered with Moyasar (empty hides Apple Pay).
  static const String applePayMerchantId = String.fromEnvironment('APPLE_PAY_MERCHANT_ID');

  /// Firebase project of the Android app (from google-services.json, filled in by the build script).
  /// Left empty, the app runs without push notifications.
  static const String firebaseApiKey = String.fromEnvironment('FIREBASE_API_KEY');
  static const String firebaseAppId = String.fromEnvironment('FIREBASE_APP_ID');
  static const String firebaseSenderId = String.fromEnvironment('FIREBASE_SENDER_ID');
  static const String firebaseProjectId = String.fromEnvironment('FIREBASE_PROJECT_ID');

  static bool get pushEnabled =>
      firebaseApiKey.isNotEmpty && firebaseAppId.isNotEmpty && firebaseSenderId.isNotEmpty && firebaseProjectId.isNotEmpty;

  /// True when the build included a Google Maps key for Android (the map to confirm the delivery pin).
  /// Without it, GPS still fills in the address.
  static const bool mapsEnabled = bool.fromEnvironment('MAPS_ENABLED');

  /// Store contact details shown in the app.
  static const String phone = '+966572630756';
  static const String whatsapp = '966572630756';
  static const String email = 'info@harbouredgesa.com';
}
