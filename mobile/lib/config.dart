/// Build-time settings, passed with --dart-define (see README.md).
///
/// flutter run --dart-define=API_BASE_URL=https://harboureg.com/shop --dart-define=STOREFRONT_KEY=pk_storefront_...
class AppConfig {
  /// The store's address; the API lives under /api.
  static const String baseUrl = String.fromEnvironment(
    'API_BASE_URL',
    defaultValue: 'https://harboureg.com/shop',
  );

  /// The storefront key sent as X-STOREFRONT-KEY on every call (storage/app/mobile-app-key.txt on the server).
  static const String storefrontKey = String.fromEnvironment('STOREFRONT_KEY');

  /// Apple Pay merchant id registered with Moyasar (empty hides Apple Pay).
  static const String applePayMerchantId = String.fromEnvironment('APPLE_PAY_MERCHANT_ID');

  /// Store contact details shown in the app.
  static const String phone = '+966572753118';
  static const String whatsapp = '966572753118';
  static const String email = 'info@harbouredgesa.com';
}
