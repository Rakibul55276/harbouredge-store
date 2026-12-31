import 'dart:convert';
import 'dart:math';

import 'package:flutter/foundation.dart' hide Category;
import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'package:shared_preferences/shared_preferences.dart';

import '../api/api_client.dart';
import '../config.dart';
import '../models/models.dart';

/// App-wide state: language, signed-in customer, cart, and every call to the store API.
///
/// The API identifies the cart with a Bearer token: a guest cart token before sign-in, and the
/// customer's token after sign-in (the guest cart is merged into the customer's cart then).
class AppState extends ChangeNotifier {
  AppState({ApiClient? api, FlutterSecureStorage? storage})
    : api = api ?? ApiClient(),
      _storage = storage ?? const FlutterSecureStorage();

  final ApiClient api;
  final FlutterSecureStorage _storage;

  static const _guestKey = 'guest_cart_token';
  static const _customerKey = 'customer_token';
  static const _localeKey = 'locale';
  static const _visitorKey = 'visitor_id';

  String locale = 'en';
  String? _guestToken;
  String? _customerToken;
  Customer? customer;
  Cart? cart;
  CartSavings? savings;
  bool ready = false;

  bool get signedIn => _customerToken != null;
  bool get isRtl => locale == 'ar';
  int get cartCount => cart?.itemsQty ?? 0;

  Future<void> init() async {
    final prefs = await SharedPreferences.getInstance();
    locale = prefs.getString(_localeKey) ?? (PlatformDispatcher.instance.locale.languageCode == 'ar' ? 'ar' : 'en');
    api.locale = locale;
    api.visitorId = prefs.getString(_visitorKey);
    if (api.visitorId == null) {
      final random = Random.secure();
      api.visitorId = List.generate(16, (_) => random.nextInt(256).toRadixString(16).padLeft(2, '0')).join();
      await prefs.setString(_visitorKey, api.visitorId!);
    }
    await _loadLocalLists(prefs);
    _guestToken = await _storage.read(key: _guestKey);
    _customerToken = await _storage.read(key: _customerKey);
    _applyToken();
    ready = true;
    notifyListeners();
    if (signedIn) {
      try {
        await loadProfile();
      } on ApiException catch (e) {
        if (e.isUnauthorized) await _clearCustomer();
      }
    }
    await loadCart();
  }

  void _applyToken() => api.token = _customerToken ?? _guestToken;

  Future<void> setLocale(String value) async {
    locale = value;
    api.locale = value;
    (await SharedPreferences.getInstance()).setString(_localeKey, value);
    notifyListeners();
    onLocaleChanged?.call(value);
    registerDevice();
  }

  // ---------------------------------------------------------------- push notifications and suggestions

  /// This phone's push token, once Firebase has given one.
  String? pushToken;

  /// Called when the language changes, so the phone can move to that language's offers.
  void Function(String locale)? onLocaleChanged;

  /// Links this phone's push token to whoever is signed in (or to nobody). Failures are retried next time.
  Future<void> registerDevice() async {
    final token = pushToken;
    if (token == null) return;
    try {
      await api.post('/harbouredge/devices', {'token': token, 'platform': 'android', 'locale': locale});
    } catch (_) {}
  }

  /// Notes a product the customer opened, for "Suggested for you".
  void recordView(int productId) {
    api.post('/harbouredge/activity', {'kind': 'view', 'product_id': productId}).catchError((_) => null);
  }

  /// Notes a search the customer made, for "Suggested for you".
  void recordSearch(String term) {
    final q = term.trim();
    if (q.length < 2) return;
    api
        .post('/harbouredge/activity', {'kind': 'search', 'term': q.length > 100 ? q.substring(0, 100) : q})
        .catchError((_) => null);
  }

  /// Products picked for this customer from what they bought, opened and searched for, in one call.
  Future<List<Product>> suggestions() async {
    final data = await api.get('/harbouredge/suggestions');
    final body = data is Map ? data['data'] : null;
    final raw = body is Map ? body['products'] : null;
    return (raw is List ? raw : const [])
        .whereType<Map<String, dynamic>>()
        .map(Product.fromJson)
        .where((p) => p.saleable)
        .toList();
  }

  // ---------------------------------------------------------------- favourites and recent searches (on this phone)

  static const _favouritesKey = 'favourites';
  static const _searchesKey = 'recent_searches';

  List<int> favourites = [];
  List<String> recentSearches = [];

  bool isFavourite(int productId) => favourites.contains(productId);

  Future<void> _loadLocalLists(SharedPreferences prefs) async {
    favourites = (prefs.getStringList(_favouritesKey) ?? const []).map(int.tryParse).whereType<int>().toList();
    recentSearches = prefs.getStringList(_searchesKey) ?? [];
  }

  Future<void> toggleFavourite(int productId) async {
    isFavourite(productId) ? favourites.remove(productId) : favourites.insert(0, productId);
    notifyListeners();
    (await SharedPreferences.getInstance()).setStringList(_favouritesKey, favourites.map((e) => '$e').toList());
  }

  Future<void> addRecentSearch(String query) async {
    final q = query.trim();
    if (q.isEmpty) return;
    recentSearches
      ..removeWhere((e) => e.toLowerCase() == q.toLowerCase())
      ..insert(0, q);
    if (recentSearches.length > 8) recentSearches = recentSearches.sublist(0, 8);
    notifyListeners();
    (await SharedPreferences.getInstance()).setStringList(_searchesKey, recentSearches);
  }

  Future<void> clearRecentSearches() async {
    recentSearches = [];
    notifyListeners();
    (await SharedPreferences.getInstance()).remove(_searchesKey);
  }

  /// Saved products, fetched fresh so prices are current (unavailable ones are skipped).
  Future<List<Product>> favouriteProducts() async {
    final results = await Future.wait(
      favourites.map((id) => product(id).then<Product?>((p) => p).catchError((_) => null)),
    );
    return results.whereType<Product>().toList();
  }

  // ---------------------------------------------------------------- quick add from product cards

  /// The cart line for a product, if it is in the cart.
  CartItem? cartItemFor(int productId) {
    for (final item in cart?.items ?? const <CartItem>[]) {
      if (item.productId == productId) return item;
    }
    return null;
  }

  int qtyInCart(int productId) => cartItemFor(productId)?.quantity ?? 0;

  /// Product ids with a cart change in flight, so their buttons can show progress.
  final Set<int> busyProducts = {};

  Future<void> _withBusy(int productId, Future<void> Function() action) async {
    busyProducts.add(productId);
    notifyListeners();
    try {
      await action();
    } finally {
      busyProducts.remove(productId);
      notifyListeners();
    }
  }

  Future<void> increment(int productId) => _withBusy(productId, () async {
    final line = cartItemFor(productId);
    line == null ? await addToCart(productId, 1) : await updateItem(line.id, line.quantity + 1);
  });

  Future<void> decrement(int productId) => _withBusy(productId, () async {
    final line = cartItemFor(productId);
    if (line == null) return;
    line.quantity > 1 ? await updateItem(line.id, line.quantity - 1) : await removeItem(line.id);
  });

  // ---------------------------------------------------------------- catalogue

  Future<List<Category>> categories() async {
    final data = await api.get('/shop/category-trees');
    final roots = (data as List).whereType<Map<String, dynamic>>().map(Category.fromJson).toList();
    return roots.isNotEmpty && roots.first.children.isNotEmpty ? roots.first.children : roots;
  }

  Future<Page<Product>> products({String? query, int? categoryId, bool featured = false, int page = 1}) => api.getPage(
    '/shop/products',
    Product.fromJson,
    query: {'query': query, 'category_id': categoryId, 'featured': featured ? 1 : null, 'page': page, 'per_page': 20},
  );

  Future<Product> product(int id) async =>
      Product.fromJson(await api.get('/shop/products/$id') as Map<String, dynamic>);

  /// Home banner photos managed in the store admin (Appearance > image carousel), in the current language.
  Future<List<HomeBanner>> homeBanners() async {
    final data = await api.get('/harbouredge/home-banners');
    return HomeBanner.fromBannersResponse(data, AppConfig.baseUrl);
  }

  // ---------------------------------------------------------------- live refresh

  /// Goes up each time the app should quietly reload what is on screen (prices, stock, orders).
  int liveTick = 0;
  DateTime _lastLive = DateTime.fromMillisecondsSinceEpoch(0);

  /// Reloads the cart and tells open screens to refresh, at most once per [minGap].
  Future<void> refreshLive({Duration minGap = const Duration(seconds: 20)}) async {
    final now = DateTime.now();
    if (now.difference(_lastLive) < minGap) return;
    _lastLive = now;
    extras.clear();
    liveTick++;
    notifyListeners();
    try {
      await loadCart();
    } catch (_) {}
  }

  // ---------------------------------------------------------------- ratings, deals and reviews

  /// Card extras (stars, review count, deal end) by product id, filled as lists load.
  final Map<int, ProductExtra> extras = {};

  ProductExtra? extraFor(int productId) => extras[productId];

  /// Fetches extras for products not loaded yet. Extras only decorate cards, so failures are ignored.
  Future<void> loadExtras(Iterable<int> productIds) async {
    final missing = productIds.where((id) => !extras.containsKey(id)).toSet().toList();
    if (missing.isEmpty) return;
    for (var i = 0; i < missing.length; i += 60) {
      final ids = missing.sublist(i, i + 60 > missing.length ? missing.length : i + 60);
      try {
        final data =
            await api.get('/harbouredge/products/extras', query: {'ids': ids.join(',')}) as Map<String, dynamic>;
        final map = (data['data'] as Map?) ?? const {};
        for (final id in ids) {
          final e = map['$id'];
          extras[id] = e is Map<String, dynamic> ? ProductExtra.fromJson(e) : const ProductExtra();
        }
      } catch (_) {
        return;
      }
    }
    notifyListeners();
  }

  /// Approved reviews of a product, newest first.
  Future<List<Review>> reviews(int productId) async {
    final data = await api.get('/shop/products/$productId/reviews', query: {'per_page': 50});
    final list = data is List
        ? data
        : (data is Map ? (data['data'] ?? data['hydra:member'] ?? data['member'] ?? const []) as List : const []);
    final items = list.whereType<Map<String, dynamic>>().map(Review.fromJson).toList()
      ..sort((a, b) => (b.createdAt ?? DateTime(0)).compareTo(a.createdAt ?? DateTime(0)));
    return items;
  }

  /// Sends a review; it shows after the store approves it.
  Future<void> submitReview({
    required int productId,
    required int rating,
    required String title,
    required String comment,
  }) => api.post('/shop/reviews', {
    'product_id': productId,
    'productId': productId,
    'rating': rating,
    'title': title.trim(),
    'comment': comment.trim(),
    'name': [customer?.firstName, customer?.lastName].whereType<String>().where((e) => e.isNotEmpty).join(' '),
    'email': ?customer?.email,
  });

  // ---------------------------------------------------------------- cart

  Future<void> loadCart() async {
    if (api.token == null) {
      cart = null;
      notifyListeners();
      return;
    }
    try {
      cart = Cart.fromJson(await api.post('/shop/cart') as Map<String, dynamic>);
      await _loadSavings();
    } on ApiException catch (e) {
      if (e.status == 404 || e.status == 401) {
        cart = null;
        if (!signedIn) await _setGuestToken(null);
      } else {
        rethrow;
      }
    }
    notifyListeners();
  }

  /// Sale savings are extra information: a failure here never blocks the cart.
  Future<void> _loadSavings() async {
    if (cart == null || cart!.isEmpty) {
      savings = null;
      return;
    }
    try {
      final data = await api.get('/harbouredge/cart/savings') as Map<String, dynamic>;
      savings = CartSavings.fromJson(data['data'] as Map<String, dynamic>);
    } catch (_) {
      savings = null;
    }
  }

  Future<void> _ensureCart() async {
    if (cart != null) return;
    final data = await api.post('/shop/cart-tokens') as Map<String, dynamic>;
    if (!signedIn) await _setGuestToken(data['cartToken'] as String?);
    cart = Cart.fromJson(data);
  }

  /// Adds a product; for a size/colour product pass the chosen [variant] and its [superAttribute] choices
  /// (attribute id -> option id).
  Future<void> addToCart(int productId, int quantity, {int? variant, Map<int, int>? superAttribute}) async {
    await _ensureCart();
    await api.post('/shop/add-product-in-cart', {
      'productId': productId,
      'quantity': quantity,
      'selectedConfigurableOption': ?variant,
      if (superAttribute != null) 'superAttribute': superAttribute.map((k, v) => MapEntry('$k', v)),
    });
    await loadCart();
  }

  Future<void> applyCoupon(String code) async {
    await api.post('/shop/apply-coupon', {'couponCode': code.trim()});
    await loadCart();
  }

  Future<void> removeCoupon() async {
    await api.post('/shop/remove-coupon');
    await loadCart();
  }

  Future<void> updateItem(int cartItemId, int quantity) async {
    await api.post('/shop/update-cart-item', {'cartItemId': cartItemId, 'quantity': quantity});
    await loadCart();
  }

  Future<void> removeItem(int cartItemId) async {
    await api.post('/shop/remove-cart-item', {'cartItemId': cartItemId});
    await loadCart();
  }

  // ---------------------------------------------------------------- checkout

  Future<void> saveAddress(Map<String, dynamic> address) => api.post('/shop/checkout-addresses', address);

  Future<List<ShippingOption>> shippingOptions() async {
    final data = await api.get('/shop/checkout-shipping-methods');
    return (data as List).whereType<Map<String, dynamic>>().map(ShippingOption.fromJson).toList();
  }

  Future<void> saveShipping(String method) => api.post('/shop/checkout-shipping-methods', {'shippingMethod': method});

  Future<List<PaymentOption>> paymentOptions() async {
    final data = await api.get('/shop/payment-methods');
    return (data as List).whereType<Map<String, dynamic>>().map(PaymentOption.fromJson).toList();
  }

  Future<void> savePayment(String method) => api.post('/shop/checkout-payment-methods', {'paymentMethod': method});

  /// Turns a map point into a Saudi address: state (region code), city, district, street, postcode.
  Future<Map<String, dynamic>> reverseGeocode(double lat, double lng) async {
    final data = await api.get('/harbouredge/location/reverse', query: {'lat': lat, 'lng': lng, 'locale': locale});
    return data is Map<String, dynamic> ? data : <String, dynamic>{};
  }

  /// Saves the Saudi National Address (short address, building and additional numbers) against the cart.
  Future<void> saveNationalAddress({String? shortAddress, String? building, String? additional}) => api.post(
    '/harbouredge/checkout/location',
    {'short_address': shortAddress ?? '', 'building_number': building ?? '', 'additional_number': additional ?? ''},
  );

  /// Looks up a short address (e.g. RRRD2929). Returns the address, or {} when the store has no lookup set up.
  Future<Map<String, dynamic>> lookUpShortAddress(String shortAddress) async {
    final data = await api.get('/harbouredge/location/national', query: {'short': shortAddress, 'locale': locale});
    if (data is Map && data['lookup'] == true && data['data'] is Map)
      return Map<String, dynamic>.from(data['data'] as Map);
    return {};
  }

  // ---------------------------------------------------------------- address book

  static const _addressesKey = 'guest_addresses';

  /// Saved delivery addresses, the default first: on the store when signed in, on this phone for guests.
  Future<List<SavedAddress>> addresses() async {
    if (signedIn) {
      final data = await api.get('/harbouredge/addresses');
      final list = data is Map ? data['data'] : null;
      return (list is List ? list : const []).whereType<Map<String, dynamic>>().map(SavedAddress.fromJson).toList();
    }
    final prefs = await SharedPreferences.getInstance();
    final raw = prefs.getStringList(_addressesKey) ?? const [];
    final list = <SavedAddress>[];
    for (final item in raw) {
      try {
        list.add(SavedAddress.fromJson(Map<String, dynamic>.from(jsonDecode(item) as Map)));
      } catch (_) {}
    }
    list.sort((a, b) => (b.isDefault ? 1 : 0) - (a.isDefault ? 1 : 0));
    return list;
  }

  /// Saves a new or changed address and returns it as stored.
  Future<SavedAddress> saveBookAddress(SavedAddress address) async {
    if (signedIn) {
      final data = address.id > 0
          ? await api.put('/harbouredge/addresses/${address.id}', address.toJson())
          : await api.post('/harbouredge/addresses', address.toJson());
      return SavedAddress.fromJson(Map<String, dynamic>.from((data as Map)['data'] as Map));
    }
    final list = await addresses();
    final first = list.isEmpty;
    var saved = address.id > 0 ? address : address.copyWith(id: DateTime.now().millisecondsSinceEpoch);
    if (first) saved = saved.copyWith(isDefault: true);
    final updated = [
      for (final a in list)
        if (a.id != saved.id) saved.isDefault ? a.copyWith(isDefault: false) : a,
      saved,
    ];
    await _storeGuestAddresses(updated);
    return saved;
  }

  /// Makes an address the default one.
  Future<void> setDefaultAddress(SavedAddress address) async {
    if (signedIn) {
      await api.post('/harbouredge/addresses/${address.id}/default');
      return;
    }
    final list = await addresses();
    await _storeGuestAddresses([for (final a in list) a.copyWith(isDefault: a.id == address.id)]);
  }

  /// Deletes an address; the newest one left becomes the default.
  Future<void> deleteAddress(SavedAddress address) async {
    if (signedIn) {
      await api.delete('/harbouredge/addresses/${address.id}');
      return;
    }
    final list = (await addresses()).where((a) => a.id != address.id).toList();
    if (address.isDefault && list.isNotEmpty && !list.any((a) => a.isDefault)) {
      list[list.length - 1] = list.last.copyWith(isDefault: true);
    }
    await _storeGuestAddresses(list);
  }

  Future<void> _storeGuestAddresses(List<SavedAddress> list) async {
    final prefs = await SharedPreferences.getInstance();
    await prefs.setStringList(_addressesKey, list.map((a) => jsonEncode(a.toJson())).toList());
  }

  /// Uses a saved address for this order: the cart's address, and its map spot and National Address.
  Future<void> deliverTo(SavedAddress address) async {
    await saveAddress({
      'billingFirstName': address.firstName,
      'billingLastName': address.lastName,
      'billingEmail': address.email,
      'billingCompanyName': address.company,
      'billingAddress': address.street,
      'billingCountry': 'SA',
      'billingState': address.state,
      'billingCity': address.city,
      'billingPostcode': address.postcode,
      'billingPhoneNumber': address.phone,
      'useForShipping': true,
    });
    await api
        .post('/harbouredge/checkout/location', {
          'replace': true,
          if (address.hasSpot) ...{
            'lat': address.lat,
            'lng': address.lng,
            'accuracy': address.accuracy?.round(),
            'confirmed': address.confirmed,
          },
          if (address.shortAddress.isNotEmpty) 'short_address': address.shortAddress,
          if (address.building.isNotEmpty) 'building_number': address.building,
          if (address.additional.isNotEmpty) 'additional_number': address.additional,
        })
        .catchError((_) => null);
  }

  /// The signed-in customer's saved delivery locations, newest first.
  Future<List<Map<String, dynamic>>> savedLocations() async {
    if (!signedIn) return const [];
    try {
      final data = await api.get('/harbouredge/saved-locations');
      final list = data is Map ? data['data'] : null;
      return (list is List ? list : const []).whereType<Map>().map((e) => Map<String, dynamic>.from(e)).toList();
    } catch (_) {
      return const [];
    }
  }

  /// Saves the exact delivery spot against the cart; it is copied onto the order when placed.
  Future<void> saveDeliverySpot(double lat, double lng, {double? accuracy, bool confirmed = false}) => api.post(
    '/harbouredge/checkout/location',
    {'lat': lat, 'lng': lng, 'accuracy': accuracy?.round(), 'confirmed': confirmed},
  );

  /// Places an order for bank transfer or cash on delivery. Returns the order number.
  /// Optional note for the team, saved against the cart and copied onto the order when it is placed.
  Future<void> saveOrderNote(String note) => api.post('/harbouredge/checkout/note', {'note': note.trim()});

  /// Bank details to show after a bank-transfer order (null until entered in the admin).
  /// The bank account for bank transfer, or null when the store has not set one.
  Future<BankInfo?> bankInfo() async {
    final data = await api.get('/harbouredge/bank-details') as Map<String, dynamic>;
    final info = BankInfo.fromJson((data['data'] as Map<String, dynamic>?) ?? const {});
    return info.isEmpty ? null : info;
  }

  Future<String> placeOrder() async {
    final data = await api.post('/shop/checkout-orders') as Map<String, dynamic>;
    await _afterOrder();
    return '${data['orderId'] ?? ''}';
  }

  /// Settings for the Moyasar SDK (publishable key, amount in halalas, metadata).
  Future<Map<String, dynamic>> moyasarCheckout() async =>
      ((await api.get('/harbouredge/moyasar/checkout')) as Map<String, dynamic>)['data'] as Map<String, dynamic>;

  /// Sends a Moyasar payment id to the store, which verifies it and creates the order.
  Future<String> confirmMoyasar(String paymentId) async {
    final data =
        ((await api.post('/harbouredge/moyasar/confirm', {'payment_id': paymentId})) as Map<String, dynamic>)['data']
            as Map<String, dynamic>;
    await _afterOrder();
    return '${data['increment_id'] ?? data['order_id']}';
  }

  Future<void> _afterOrder() async {
    cart = null;
    if (!signedIn) await _setGuestToken(null);
    notifyListeners();
  }

  // ---------------------------------------------------------------- account

  Future<void> login(String email, String password) async {
    final guestCartId = cart?.id;
    final data =
        await api.post('/shop/customer/login', {'email': email, 'password': password}, false) as Map<String, dynamic>;
    await _setCustomerToken(data['token'] as String?);
    if (guestCartId != null) {
      try {
        await api.post('/shop/merge-carts', {'cart_id': guestCartId});
      } on ApiException catch (_) {}
    }
    await _setGuestToken(null);
    await loadProfile();
    await loadCart();
    registerDevice();
  }

  Future<void> register({
    required String firstName,
    required String lastName,
    required String email,
    required String phone,
    required String password,
    String? otpCode,
  }) async {
    await api.post('/shop/customers', {
      'firstName': firstName,
      'lastName': lastName,
      'email': email,
      'phone': phone,
      'password': password,
      'confirmPassword': password,
      if (otpCode != null && otpCode.isNotEmpty) 'otp_code': otpCode,
    }, false);
    await login(email, password);
  }

  /// Whether registration needs a one-time code, and whether it goes by SMS or email.
  Future<({bool enabled, String channel})> otpSettings() async {
    try {
      final data = await api.get('/harbouredge/otp/settings', auth: false);
      final body = data is Map ? data['data'] : null;
      if (body is Map) return (enabled: body['enabled'] == true, channel: '${body['channel'] ?? 'sms'}');
    } catch (_) {}
    return (enabled: false, channel: 'sms');
  }

  /// Sends a registration code to the mobile number (or email). Returns the message to show.
  Future<String> sendOtp({required String phone, required String email}) async {
    final data = await api.post('/harbouredge/otp/send', {'phone': phone, 'email': email}, false);
    return data is Map ? '${data['message'] ?? ''}' : '';
  }

  Future<void> forgotPassword(String email) => api.post('/shop/forgot-passwords', {'email': email}, false);

  Future<void> loadProfile() async {
    final data = await api.get('/shop/customer-profile');
    final profile = data is List ? (data.isNotEmpty ? data.first : null) : data;
    if (profile is Map<String, dynamic>) customer = Customer.fromJson(profile);
    notifyListeners();
  }

  Future<void> logout() async {
    try {
      await api.post('/shop/customer/logout');
    } on ApiException catch (_) {}
    await _clearCustomer();
    cart = null;
    notifyListeners();
    registerDevice();
  }

  /// The signed-in customer's store credit balance and history.
  Future<WalletInfo> wallet() async {
    final data = await api.get('/harbouredge/wallet') as Map<String, dynamic>;
    return WalletInfo.fromJson(data['data'] as Map<String, dynamic>);
  }

  /// One order with its status, timeline and tracking.
  Future<OrderDetail> order(int id) async {
    final data = await api.get('/harbouredge/orders/$id') as Map<String, dynamic>;
    return OrderDetail.fromJson(data['data'] as Map<String, dynamic>);
  }

  Future<Page<OrderSummary>> orders({int page = 1}) =>
      api.getPage('/shop/customer-orders', OrderSummary.fromJson, query: {'page': page, 'per_page': 20});

  Future<List<Quote>> quotes() async {
    final data = await api.get('/harbouredge/quotes') as Map<String, dynamic>;
    return ((data['data'] as List?) ?? const []).whereType<Map<String, dynamic>>().map(Quote.fromJson).toList();
  }

  Future<void> requestQuote(String name, String description) async {
    await api.post('/harbouredge/quotes', {'name': name, 'description': description});
    cart = null;
    notifyListeners();
  }

  // ---------------------------------------------------------------- tokens

  Future<void> _setGuestToken(String? token) async {
    _guestToken = token;
    token == null ? await _storage.delete(key: _guestKey) : await _storage.write(key: _guestKey, value: token);
    _applyToken();
  }

  Future<void> _setCustomerToken(String? token) async {
    _customerToken = token;
    token == null ? await _storage.delete(key: _customerKey) : await _storage.write(key: _customerKey, value: token);
    _applyToken();
  }

  Future<void> _clearCustomer() async {
    customer = null;
    await _setCustomerToken(null);
  }
}
