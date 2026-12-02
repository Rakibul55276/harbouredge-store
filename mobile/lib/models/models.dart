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
  Category({required this.id, required this.name, this.children = const []});

  final int id;
  final String name;
  final List<Category> children;

  factory Category.fromJson(Map<String, dynamic> j) => Category(
        id: _i(j['id']),
        name: _s((j['translation'] as Map?)?['name'] ?? j['name']),
        children: ((j['children'] as List?) ?? const [])
            .whereType<Map<String, dynamic>>()
            .map(Category.fromJson)
            .toList(),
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
  });

  final int id;
  final String sku;
  final String name;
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
    );
  }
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
  SaudiRegion("Eastern Province", "Eastern Province", "المنطقة الشرقية", ["Jubail", "Dammam", "Al Khobar", "Dhahran", "Al Ahsa", "Ras Tanura", "Qatif", "Hafar Al Batin", "Abqaiq"]),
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
