import 'dart:convert';

double _d(dynamic v) => v is num ? v.toDouble() : double.tryParse('$v') ?? 0;
int _i(dynamic v) => v is num ? v.toInt() : int.tryParse('$v') ?? 0;
String _s(dynamic v) => v == null ? '' : '$v';

/// Strips HTML tags from API descriptions for plain text display.
String plainText(String html) => html
    .replaceAll(RegExp(r'<(br|/p|/li|/h\d)[^>]*>', caseSensitive: false), '\n')
    .replaceAll(RegExp(r'<li[^>]*>', caseSensitive: false), '• ')
    .replaceAll(RegExp(r'<[^>]+>'), '')
    .replaceAll('&amp;', '&')
    .replaceAll('&nbsp;', ' ')
    .replaceAll(RegExp(r'\n{3,}'), '\n\n')
    .trim();

class Category {
  Category({required this.id, required this.name, this.children = const [], this.logoUrl, this.bannerUrl});

  final int id;
  final String name;
  final List<Category> children;

  /// Category logo uploaded in the store admin (null when none).
  final String? logoUrl;

  /// Category banner uploaded in the store admin (null when none).
  final String? bannerUrl;

  /// Best photo for a tile: the logo, else the banner.
  String? get imageUrl => logoUrl ?? bannerUrl;

  static String? _img(dynamic v) {
    final s = v == null ? '' : '$v'.trim();
    return s.isEmpty ? null : s;
  }

  factory Category.fromJson(Map<String, dynamic> j) => Category(
    id: _i(j['id']),
    name: _s((j['translation'] as Map?)?['name'] ?? j['name']),
    logoUrl: _img(j['logoUrl'] ?? j['logo_url']),
    bannerUrl: _img(j['bannerUrl'] ?? j['banner_url']),
    children: ((j['children'] as List?) ?? const []).whereType<Map<String, dynamic>>().map(Category.fromJson).toList(),
  );
}

class Product {
  Product({
    required this.id,
    required this.sku,
    required this.name,
    required this.price,
    required this.formattedPrice,
    this.specialPrice,
    this.formattedSpecialPrice,
    this.imageUrl,
    this.images = const [],
    this.shortDescription = '',
    this.description = '',
    this.saleable = true,
    this.type = 'simple',
    this.options = const [],
    this.variants = const [],
  });

  final int id;
  final String sku;
  final String name;

  /// Bagisto product type: simple, configurable (sizes/colours), ...
  final String type;

  /// The choices a configurable product offers, such as Size and Colour.
  final List<ProductOption> options;

  /// The sellable size/colour combinations of a configurable product.
  final List<ProductVariant> variants;

  bool get hasOptions => type == 'configurable' && options.isNotEmpty && variants.isNotEmpty;

  /// The variant matching every chosen option (attribute code -> option id), or null.
  ProductVariant? variantFor(Map<String, int> chosen) {
    if (chosen.length < options.length) return null;
    for (final v in variants) {
      if (options.every((o) => v.options[o.code] == chosen[o.code])) return v;
    }
    return null;
  }

  /// Whether picking [optionId] for [code], with the other current choices, still leads to a sellable variant.
  bool optionAvailable(String code, int optionId, Map<String, int> chosen) {
    final want = {...chosen, code: optionId};
    return variants.any((v) => v.saleable && want.entries.every((e) => v.options[e.key] == e.value));
  }

  final double price;
  final String formattedPrice;
  final double? specialPrice;
  final String? formattedSpecialPrice;
  final String? imageUrl;
  final List<String> images;
  final String shortDescription;
  final String description;
  final bool saleable;

  bool get onSale => specialPrice != null && specialPrice! > 0 && specialPrice! < price;

  int get discountPercent => onSale ? (((price - specialPrice!) / price) * 100).round() : 0;

  String get displayPrice => onSale ? (formattedSpecialPrice ?? formattedPrice) : formattedPrice;

  factory Product.fromJson(Map<String, dynamic> j) {
    final images = ((j['images'] as List?) ?? const [])
        .whereType<Map>()
        .map((e) => _s(e['publicPath'] ?? e['url']))
        .where((e) => e.isNotEmpty)
        .toList();
    final special = j['specialPrice'];
    return Product(
      id: _i(j['id']),
      sku: _s(j['sku']),
      name: _s(j['name']),
      price: _d(j['price']),
      formattedPrice: _s(j['formattedPrice']),
      specialPrice: special == null ? null : _d(special),
      formattedSpecialPrice: j['formattedSpecialPrice'] as String?,
      imageUrl: (j['baseImageUrl'] as String?) ?? (images.isNotEmpty ? images.first : null),
      images: images,
      shortDescription: plainText(_s(j['shortDescription'])),
      description: plainText(_s(j['description'])),
      saleable: j['isSaleable'] != false,
      type: _s(j['type']).isEmpty ? 'simple' : _s(j['type']),
      options: ((j['superAttributes'] ?? j['super_attributes']) as List? ?? const [])
          .whereType<Map<String, dynamic>>()
          .map(ProductOption.fromJson)
          .where((o) => o.choices.isNotEmpty)
          .toList(),
      variants: ((j['variants'] as List?) ?? const [])
          .whereType<Map<String, dynamic>>()
          .map(ProductVariant.fromJson)
          .toList(),
    );
  }
}

/// One choice of a configurable product, e.g. Size with S, M, L.
class ProductOption {
  ProductOption({required this.id, required this.code, required this.label, required this.choices});

  final int id;
  final String code;
  final String label;
  final List<OptionChoice> choices;

  bool get isColour => code.toLowerCase().contains('colo');

  factory ProductOption.fromJson(Map<String, dynamic> j) => ProductOption(
    id: _i(j['id']),
    code: _s(j['code']),
    label: _s(j['label']).isEmpty ? _s(j['code']) : _s(j['label']),
    choices: ((j['options'] as List?) ?? const [])
        .whereType<Map<String, dynamic>>()
        .map(OptionChoice.fromJson)
        .toList(),
  );
}

class OptionChoice {
  OptionChoice({required this.id, required this.label, this.swatch});

  final int id;
  final String label;

  /// Hex colour (#rrggbb) for colour swatches, when the admin set one.
  final String? swatch;

  factory OptionChoice.fromJson(Map<String, dynamic> j) {
    final sw = _s(j['swatchValue'] ?? j['swatch_value']);
    return OptionChoice(id: _i(j['id']), label: _s(j['label']), swatch: sw.isEmpty ? null : sw);
  }
}

/// One size/colour combination of a configurable product.
class ProductVariant {
  ProductVariant({
    required this.id,
    required this.sku,
    required this.price,
    required this.formattedPrice,
    required this.saleable,
    required this.options,
    this.imageUrl,
  });

  final int id;
  final String sku;
  final double price;
  final String formattedPrice;
  final bool saleable;
  final String? imageUrl;

  /// Attribute code -> chosen option id.
  final Map<String, int> options;

  factory ProductVariant.fromJson(Map<String, dynamic> j) {
    final raw = (j['superAttributeOptions'] ?? j['super_attribute_options']);
    final img = _s(j['baseImageUrl'] ?? j['base_image_url']);
    return ProductVariant(
      id: _i(j['id']),
      sku: _s(j['sku']),
      price: _d(j['price']),
      formattedPrice: _s(j['formattedPrice'] ?? j['formatted_price']),
      saleable: (j['isSaleable'] ?? j['is_saleable']) != false,
      imageUrl: img.isEmpty ? null : img,
      options: raw is Map ? raw.map((k, v) => MapEntry('$k', _i(v))) : const {},
    );
  }
}

/// Rating, review count and sale end time shown on product cards.
class ProductExtra {
  const ProductExtra({this.rating = 0, this.reviews = 0, this.dealEndsAt});

  final double rating;
  final int reviews;
  final DateTime? dealEndsAt;

  factory ProductExtra.fromJson(Map<String, dynamic> j) => ProductExtra(
    rating: _d(j['rating']),
    reviews: _i(j['reviews']),
    dealEndsAt: j['deal_ends_at'] == null ? null : DateTime.tryParse('${j['deal_ends_at']}'),
  );
}

class Review {
  Review({
    required this.id,
    required this.name,
    required this.title,
    required this.rating,
    required this.comment,
    this.createdAt,
  });

  final int id;
  final String name;
  final String title;
  final int rating;
  final String comment;
  final DateTime? createdAt;

  factory Review.fromJson(Map<String, dynamic> j) => Review(
    id: _i(j['id']),
    name: _s(j['name']),
    title: _s(j['title']),
    rating: _i(j['rating']).clamp(0, 5),
    comment: plainText(_s(j['comment'])),
    createdAt: DateTime.tryParse(_s(j['createdAt'] ?? j['created_at'])),
  );
}

class CartItem {
  CartItem({
    required this.id,
    required this.productId,
    required this.name,
    required this.quantity,
    required this.formattedPrice,
    required this.formattedTotal,
    this.imageUrl,
  });

  final int id;
  final int productId;
  final String name;
  final int quantity;
  final String formattedPrice;
  final String formattedTotal;
  final String? imageUrl;

  factory CartItem.fromJson(Map<String, dynamic> j) {
    String? image;
    final base = j['baseImage'];
    try {
      final decoded = base is String ? jsonDecode(base) : base;
      if (decoded is Map) image = (decoded['small_image_url'] ?? decoded['medium_image_url']) as String?;
    } catch (_) {}
    return CartItem(
      id: _i(j['id']),
      productId: _i(j['productId']),
      name: _s(j['name']),
      quantity: _i(j['quantity']),
      formattedPrice: _s(j['formattedPriceInclTax'] ?? j['formattedPrice']),
      formattedTotal: _s(j['formattedTotalInclTax'] ?? j['formattedTotal']),
      imageUrl: image,
    );
  }
}

/// What the customer saves on sale-priced items, per cart item and in total.
class CartSavings {
  CartSavings({required this.items, required this.total, required this.formattedTotal});

  final Map<int, ItemSaving> items;
  final double total;
  final String formattedTotal;

  factory CartSavings.fromJson(Map<String, dynamic> j) {
    final raw = j['items'];
    final items = <int, ItemSaving>{};
    if (raw is Map) {
      raw.forEach((key, value) {
        if (value is Map<String, dynamic>) items[_i(key)] = ItemSaving.fromJson(value);
      });
    }
    return CartSavings(items: items, total: _d(j['total']), formattedTotal: _s(j['formatted_total']));
  }
}

class ItemSaving {
  ItemSaving({required this.formattedRegularPrice, required this.formattedSaving, required this.percent});

  final String formattedRegularPrice;
  final String formattedSaving;
  final int percent;

  factory ItemSaving.fromJson(Map<String, dynamic> j) => ItemSaving(
    formattedRegularPrice: _s(j['formatted_regular_price']),
    formattedSaving: _s(j['formatted_saving']),
    percent: _i(j['percent']),
  );
}

class Cart {
  Cart({
    required this.id,
    required this.items,
    required this.itemsQty,
    required this.formattedSubtotal,
    required this.formattedTax,
    required this.formattedShipping,
    required this.formattedDiscount,
    required this.formattedGrandTotal,
    required this.grandTotal,
    this.couponCode,
    this.cartToken,
  });

  final int id;
  final List<CartItem> items;
  final int itemsQty;
  final String formattedSubtotal;
  final String formattedTax;
  final String formattedShipping;
  final String formattedDiscount;
  final String formattedGrandTotal;
  final double grandTotal;
  final String? couponCode;
  final String? cartToken;

  bool get isEmpty => items.isEmpty;

  factory Cart.fromJson(Map<String, dynamic> j) => Cart(
    id: _i(j['id']),
    items: ((j['items'] as List?) ?? const []).whereType<Map<String, dynamic>>().map(CartItem.fromJson).toList(),
    itemsQty: _i(j['itemsQty'] ?? j['itemsCount']),
    formattedSubtotal: _s(j['formattedSubtotal']),
    formattedTax: _s(j['formattedTaxTotal'] ?? j['formattedTaxAmount']),
    formattedShipping: _s(j['formattedShippingAmount']),
    formattedDiscount: _s(j['formattedDiscountAmount']),
    formattedGrandTotal: _s(j['formattedGrandTotal']),
    grandTotal: _d(j['grandTotal']),
    couponCode: j['couponCode'] as String?,
    cartToken: j['cartToken'] as String?,
  );
}

class ShippingOption {
  ShippingOption({required this.method, required this.title, required this.description, required this.formattedPrice});

  final String method;
  final String title;
  final String description;
  final String formattedPrice;

  factory ShippingOption.fromJson(Map<String, dynamic> j) => ShippingOption(
    method: _s(j['method']),
    title: _s(j['methodTitle'] ?? j['label']),
    description: _s(j['methodDescription'] ?? j['description']),
    formattedPrice: _s(j['formattedPrice']),
  );
}

class PaymentOption {
  PaymentOption({required this.method, required this.title, required this.description});

  final String method;
  final String title;
  final String description;

  factory PaymentOption.fromJson(Map<String, dynamic> j) => PaymentOption(
    method: _s(j['method'] ?? j['code']),
    title: _s(j['title'] ?? j['methodTitle']),
    description: _s(j['description']),
  );
}

class OrderSummary {
  OrderSummary({
    required this.id,
    required this.incrementId,
    required this.status,
    required this.formattedGrandTotal,
    required this.createdAt,
  });

  final int id;
  final String incrementId;
  final String status;
  final String formattedGrandTotal;
  final DateTime? createdAt;

  factory OrderSummary.fromJson(Map<String, dynamic> j) => OrderSummary(
    id: _i(j['id']),
    incrementId: _s(j['incrementId'] ?? j['increment_id'] ?? j['id']),
    status: _s(j['status']),
    formattedGrandTotal: _s(j['formattedGrandTotal'] ?? j['grandTotal']),
    createdAt: DateTime.tryParse(_s(j['createdAt'] ?? j['created_at'])),
  );
}

/// One order with its status, history and tracking, for the order details screen.
class OrderDetail {
  OrderDetail({
    required this.incrementId,
    required this.status,
    required this.statusLabel,
    required this.formattedGrandTotal,
    required this.paymentTitle,
    required this.shippingTitle,
    required this.items,
    required this.steps,
    required this.shipments,
    this.note,
  });

  final String incrementId;
  final String status;
  final String statusLabel;
  final String formattedGrandTotal;
  final String paymentTitle;
  final String shippingTitle;
  final List<OrderLine> items;
  final List<OrderStep> steps;
  final List<OrderShipment> shipments;
  final String? note;

  factory OrderDetail.fromJson(Map<String, dynamic> j) {
    List<Map<String, dynamic>> list(String key) =>
        ((j[key] as List?) ?? const []).whereType<Map<String, dynamic>>().toList();
    return OrderDetail(
      incrementId: _s(j['increment_id']),
      status: _s(j['status']),
      statusLabel: _s(j['status_label']),
      formattedGrandTotal: _s(j['formatted_grand_total']),
      paymentTitle: _s(j['payment_title']),
      shippingTitle: _s(j['shipping_title']),
      items: list('items').map(OrderLine.fromJson).toList(),
      steps: list('steps').map(OrderStep.fromJson).toList(),
      shipments: list('shipments').map(OrderShipment.fromJson).toList(),
      note: j['note'] as String?,
    );
  }
}

class OrderLine {
  OrderLine({required this.name, required this.qty, required this.formattedTotal});

  final String name;
  final int qty;
  final String formattedTotal;

  factory OrderLine.fromJson(Map<String, dynamic> j) =>
      OrderLine(name: _s(j['name']), qty: _i(j['qty']), formattedTotal: _s(j['formatted_total']));
}

class OrderStep {
  OrderStep({required this.label, required this.done, this.date});

  final String label;
  final bool done;
  final String? date;

  factory OrderStep.fromJson(Map<String, dynamic> j) =>
      OrderStep(label: _s(j['label']), done: j['done'] == true, date: j['date'] as String?);
}

class OrderShipment {
  OrderShipment({this.carrier, this.trackNumber, this.date});

  final String? carrier;
  final String? trackNumber;
  final String? date;

  factory OrderShipment.fromJson(Map<String, dynamic> j) => OrderShipment(
    carrier: j['carrier'] as String?,
    trackNumber: j['track_number'] as String?,
    date: j['date'] as String?,
  );
}

class Quote {
  Quote({
    required this.id,
    required this.number,
    required this.name,
    required this.status,
    required this.total,
    this.negotiatedTotal,
    this.createdAt,
  });

  final int id;
  final String number;
  final String name;
  final String status;
  final double total;
  final double? negotiatedTotal;
  final DateTime? createdAt;

  factory Quote.fromJson(Map<String, dynamic> j) => Quote(
    id: _i(j['id']),
    number: _s(j['quotation_number']),
    name: _s(j['name']),
    status: _s(j['status']),
    total: _d(j['total']),
    negotiatedTotal: j['negotiated_total'] == null ? null : _d(j['negotiated_total']),
    createdAt: DateTime.tryParse(_s(j['created_at'])),
  );
}

class Customer {
  Customer({required this.id, required this.firstName, required this.lastName, required this.email, this.phone});

  final int id;
  final String firstName;
  final String lastName;
  final String email;
  final String? phone;

  String get name => '$firstName $lastName'.trim();

  factory Customer.fromJson(Map<String, dynamic> j) => Customer(
    id: _i(j['id']),
    firstName: _s(j['firstName']),
    lastName: _s(j['lastName']),
    email: _s(j['email']),
    phone: j['phone'] as String?,
  );
}

/// The 13 Saudi regions the store delivers to (codes match the server's address rules).
class SaudiRegion {
  const SaudiRegion(this.code, this.en, this.ar, this.cities);

  final String code;
  final String en;
  final String ar;
  final List<String> cities;

  String label(String locale) => locale == 'ar' ? ar : en;
}

const saudiRegions = <SaudiRegion>[
  SaudiRegion("Riyadh", "Riyadh", "منطقة الرياض", ["Riyadh", "Al Kharj", "Al Majmaah", "Ad Diriyah"]),
  SaudiRegion("Makkah", "Makkah", "منطقة مكة المكرمة", ["Jeddah", "Makkah", "Taif", "Rabigh"]),
  SaudiRegion("Madinah", "Madinah", "منطقة المدينة المنورة", ["Madinah", "Yanbu", "Al Ula"]),
  SaudiRegion("Eastern Province", "Eastern Province", "المنطقة الشرقية", [
    "Jubail",
    "Dammam",
    "Al Khobar",
    "Dhahran",
    "Al Ahsa",
    "Ras Tanura",
    "Qatif",
    "Hafar Al Batin",
    "Abqaiq",
  ]),
  SaudiRegion("Al-Qassim", "Al-Qassim", "منطقة القصيم", ["Buraydah", "Unayzah", "Ar Rass"]),
  SaudiRegion("Ha'il", "Ha'il", "منطقة حائل", ["Ha'il"]),
  SaudiRegion("Tabuk", "Tabuk", "منطقة تبوك", ["Tabuk", "NEOM", "Duba"]),
  SaudiRegion("Northern Borders", "Northern Borders", "منطقة الحدود الشمالية", ["Arar", "Rafha", "Turaif"]),
  SaudiRegion("Jazan", "Jazan", "منطقة جازان", ["Jazan", "Sabya"]),
  SaudiRegion("Najran", "Najran", "منطقة نجران", ["Najran", "Sharurah"]),
  SaudiRegion("Al-Bahah", "Al-Bahah", "منطقة الباحة", ["Al Bahah"]),
  SaudiRegion("Al-Jawf", "Al-Jawf", "منطقة الجوف", ["Sakaka", "Dumat Al Jandal", "Qurayyat"]),
  SaudiRegion("Asir", "Asir", "منطقة عسير", ["Abha", "Khamis Mushait", "Bisha"]),
];

/// A home banner from the store admin's Appearance > image carousel.
class HomeBanner {
  HomeBanner({required this.imageUrl, this.title = '', this.link = ''});

  final String imageUrl;
  final String title;
  final String link;

  /// Banners from the HarbourEdge home-banners endpoint ({data: [{image, title, link}]}).
  static List<HomeBanner> fromBannersResponse(dynamic data, String baseUrl) {
    final list = data is Map ? (data['data'] as List? ?? const []) : (data is List ? data : const []);
    return list.whereType<Map>().where((m) => _s(m['image']).isNotEmpty).map((m) {
      final raw = _s(m['image']);
      final url = raw.startsWith('http') ? raw : '$baseUrl${raw.startsWith('/') ? '' : '/'}$raw';
      return HomeBanner(imageUrl: url, title: _s(m['title']), link: _s(m['link']));
    }).toList();
  }

  /// Banners of the first active image carousel in a theme-customizations response.
  static List<HomeBanner> fromCustomizations(dynamic data, String baseUrl) {
    final list = data is List
        ? data
        : (data is Map ? (data['data'] ?? data['hydra:member'] ?? data['member'] ?? const []) as List : const []);
    final carousels =
        list
            .whereType<Map<String, dynamic>>()
            .where((c) => c['type'] == 'image_carousel' && c['status'] != 0 && c['status'] != false)
            .toList()
          ..sort((a, b) => _i(a['sortOrder'] ?? a['sort_order']).compareTo(_i(b['sortOrder'] ?? b['sort_order'])));
    for (final c in carousels) {
      var options = (c['translation'] as Map?)?['options'] ?? c['options'];
      if (options is String) {
        try {
          options = jsonDecode(options);
        } catch (_) {
          options = null;
        }
      }
      final images = (options is Map ? options['images'] : null) as List? ?? const [];
      final banners = images.whereType<Map>().where((m) => _s(m['image']).isNotEmpty).map((m) {
        final raw = _s(m['image']);
        final url = raw.startsWith('http')
            ? raw
            : '$baseUrl/storage/${raw.startsWith('storage/') ? raw.substring(8) : (raw.startsWith('/') ? raw.substring(1) : raw)}';
        return HomeBanner(imageUrl: url, title: _s(m['title']), link: _s(m['link']));
      }).toList();
      if (banners.isNotEmpty) return banners;
    }
    return const [];
  }
}

/// One movement of the customer's store credit.
class WalletEntry {
  WalletEntry({
    required this.amount,
    required this.formattedAmount,
    required this.label,
    required this.reason,
    required this.date,
  });

  final double amount;
  final String formattedAmount;
  final String label;
  final String reason;
  final String date;

  bool get isCredit => amount >= 0;

  factory WalletEntry.fromJson(Map<String, dynamic> j) => WalletEntry(
    amount: (j['amount'] as num?)?.toDouble() ?? 0,
    formattedAmount: _s(j['formatted_amount']),
    label: _s(j['label']),
    reason: _s(j['reason']),
    date: _s(j['date']),
  );
}

/// The customer's store credit balance and history.
class WalletInfo {
  WalletInfo({
    required this.balance,
    required this.formattedBalance,
    required this.paymentEnabled,
    required this.entries,
  });

  final double balance;
  final String formattedBalance;
  final bool paymentEnabled;
  final List<WalletEntry> entries;

  factory WalletInfo.fromJson(Map<String, dynamic> j) => WalletInfo(
    balance: (j['balance'] as num?)?.toDouble() ?? 0,
    formattedBalance: _s(j['formatted_balance']),
    paymentEnabled: j['payment_enabled'] == true,
    entries: ((j['transactions'] as List?) ?? const [])
        .whereType<Map<String, dynamic>>()
        .map(WalletEntry.fromJson)
        .toList(),
  );
}

/// The bank account customers pay to by bank transfer, as entered in the admin.
class BankInfo {
  BankInfo({
    required this.bankName,
    required this.accountName,
    required this.iban,
    required this.ibanDisplay,
    required this.instructions,
    required this.details,
    required this.whatsapp,
  });

  final String bankName;
  final String accountName;
  final String iban;
  final String ibanDisplay;
  final String instructions;
  final String details;
  final String whatsapp;

  bool get hasIban => iban.isNotEmpty;

  bool get isEmpty => iban.isEmpty && details.trim().isEmpty;

  factory BankInfo.fromJson(Map<String, dynamic> j) => BankInfo(
    bankName: _s(j['bank_name']),
    accountName: _s(j['account_name']),
    iban: _s(j['iban']),
    ibanDisplay: _s(j['iban_display']).isNotEmpty ? _s(j['iban_display']) : _s(j['iban']),
    instructions: _s(j['instructions']),
    details: _s(j['details']),
    whatsapp: _s(j['whatsapp']),
  );
}

/// A delivery address the customer keeps (Home, Office or a place they name), with its map spot and
/// Saudi National Address. Signed-in customers keep these on the store; guests keep them on the phone.
class SavedAddress {
  const SavedAddress({
    this.id = 0,
    this.label = 'home',
    this.labelName = '',
    required this.firstName,
    required this.lastName,
    required this.email,
    this.company = '',
    required this.street,
    required this.state,
    required this.city,
    required this.postcode,
    required this.phone,
    this.isDefault = false,
    this.lat,
    this.lng,
    this.accuracy,
    this.confirmed = false,
    this.shortAddress = '',
    this.building = '',
    this.additional = '',
  });

  /// 0 for an address not saved yet.
  final int id;

  /// home, office or other.
  final String label;

  /// The customer's own name for an "other" place, e.g. Site 2.
  final String labelName;
  final String firstName;
  final String lastName;
  final String email;
  final String company;
  final String street;

  /// Region code, as in [saudiRegions].
  final String state;
  final String city;
  final String postcode;
  final String phone;
  final bool isDefault;
  final double? lat;
  final double? lng;
  final double? accuracy;
  final bool confirmed;
  final String shortAddress;
  final String building;
  final String additional;

  bool get hasSpot => lat != null && lng != null;

  String get fullName => '$firstName $lastName'.trim();

  /// One line for cards: street, city and postcode.
  String get summary => [street, city, postcode].where((v) => v.trim().isNotEmpty).join(', ');

  factory SavedAddress.fromJson(Map<String, dynamic> j) {
    double? dn(dynamic v) => v == null ? null : (v is num ? v.toDouble() : double.tryParse('$v'));
    final label = _s(j['label']);
    return SavedAddress(
      id: _i(j['id']),
      label: const ['home', 'office', 'other'].contains(label) ? label : 'other',
      labelName: _s(j['label_name']),
      firstName: _s(j['first_name']),
      lastName: _s(j['last_name']),
      email: _s(j['email']),
      company: _s(j['company_name']),
      street: _s(j['street']),
      state: _s(j['state']),
      city: _s(j['city']),
      postcode: _s(j['postcode']),
      phone: _s(j['phone']),
      isDefault: j['default'] == true,
      lat: dn(j['lat']),
      lng: dn(j['lng']),
      accuracy: dn(j['accuracy']),
      confirmed: j['confirmed'] == true,
      shortAddress: _s(j['short_address']),
      building: _s(j['building_number']),
      additional: _s(j['additional_number']),
    );
  }

  Map<String, dynamic> toJson() => {
    'id': id,
    'label': label,
    'label_name': labelName,
    'first_name': firstName,
    'last_name': lastName,
    'email': email,
    'company_name': company,
    'street': street,
    'state': state,
    'city': city,
    'postcode': postcode,
    'phone': phone,
    'default': isDefault,
    'lat': lat,
    'lng': lng,
    'accuracy': accuracy?.round(),
    'confirmed': confirmed,
    'short_address': shortAddress,
    'building_number': building,
    'additional_number': additional,
  };

  SavedAddress copyWith({int? id, bool? isDefault}) =>
      SavedAddress.fromJson({...toJson(), 'id': id ?? this.id, 'default': isDefault ?? this.isDefault});
}
