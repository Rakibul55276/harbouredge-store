// Design preview only: runs the app on sample data with no server. Not shipped in the APK.
import 'package:flutter/material.dart' hide Page;
import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'package:harbouredge_app/api/api_client.dart';
import 'package:harbouredge_app/main.dart';
import 'package:harbouredge_app/state/app_state.dart';
import 'package:provider/provider.dart';
import 'package:shared_preferences/shared_preferences.dart';

const _items = [
  [1, 'HE-HLM-01', 'Safety helmet with wheel ratchet, white', 'helmet', 45.0, 35.0, 2],
  [2, 'HE-GLV-01', 'Nylon spandex palm-coated gloves', 'gloves', 12.0, null, 3],
  [3, 'SR-VST-27', 'FR hi-vis safety vest, orange', 'vest', 85.0, 69.0, 6],
  [4, 'HE-EYE-01', 'Wraparound safety glasses, black', 'glasses', 18.0, null, 1],
  [5, 'FT-KG1-BR', 'Forte KG1 low-ankle safety shoe', 'shoe', 189.0, 159.0, 4],
  [6, 'HE-POL-02', 'HarbourEdge polo shirt, navy', 'polo', 49.0, null, 8],
  [7, 'HE-FPN-06', 'FPN6 full-body safety harness', 'harness', 320.0, 275.0, 7],
  [8, 'SR-COV-01', 'Sarena FR Jupiter coverall', 'coverall', 295.0, null, 8],
  [9, 'SR-JKT-23', 'Sarena FR winter jacket with hood', 'jacket', 390.0, 329.0, 8],
  [10, 'HE-GLV-03', 'Dotted grip work gloves, navy', 'dotgloves', 9.0, null, 3],
  [11, 'HE-CAP-03', 'Cotton baseball cap, navy', 'cap', 25.0, null, 8],
  [12, 'HE-COV-18', 'Reflective coverall, royal blue', 'refcoverall', 145.0, 125.0, 8],
];

const _cats = [
  [8, 'Workwear'], [4, 'Foot protection'], [2, 'Head protection'], [3, 'Hand protection'], [1, 'Eye protection'],
  [6, 'Hi-visibility'], [7, 'Fall protection'], [5, 'Hearing'],
];

const _catsAr = {8: 'ملابس العمل', 4: 'حماية القدم', 2: 'حماية الرأس', 3: 'حماية اليدين', 1: 'حماية العين', 6: 'ملابس عاكسة', 7: 'الحماية من السقوط', 5: 'حماية السمع'};

String _sar(double v) => 'SAR ${v.toStringAsFixed(2)}';

class FakeApi extends ApiClient {
  final Map<int, int> cart = {3: 2, 7: 1};
  String? coupon;

  static final _ratings = {1: [4.6, 38], 3: [4.2, 12], 5: [4.8, 51], 7: [4.4, 9], 8: [4.7, 22], 9: [4.1, 6], 12: [3.9, 14]};

  Map<String, dynamic> _p(List e) => {
        if (e[0] == 8) ...{
          'type': 'configurable',
          'superAttributes': [
            {'id': 23, 'code': 'color', 'label': 'Colour', 'options': [
              {'id': 1, 'label': 'Navy', 'swatchValue': '#1F2A44'},
              {'id': 2, 'label': 'Royal blue', 'swatchValue': '#2347B8'},
              {'id': 3, 'label': 'Orange', 'swatchValue': '#F26B1D'},
            ]},
            {'id': 24, 'code': 'size', 'label': 'Size', 'options': [
              {'id': 6, 'label': 'S'}, {'id': 7, 'label': 'M'}, {'id': 8, 'label': 'L'}, {'id': 9, 'label': 'XL'}, {'id': 10, 'label': 'XXL'},
            ]},
          ],
          'variants': [
            for (final c in [1, 2, 3])
              for (final z in [6, 7, 8, 9, 10])
                {'id': 800 + c * 10 + z, 'sku': 'SR-COV-01-$c-$z', 'price': 295.0 + (z >= 9 ? 15 : 0),
                  'formattedPrice': _sar(295.0 + (z >= 9 ? 15 : 0)), 'isSaleable': !(c == 3 && z == 10) && !(c == 2 && z == 6),
                  'superAttributeOptions': {'color': c, 'size': z}},
          ],
        },
        'id': e[0], 'sku': e[1], 'name': e[2], 'price': e[4], 'formattedPrice': _sar(e[4] as double),
        'specialPrice': e[5], 'formattedSpecialPrice': e[5] == null ? null : _sar(e[5] as double),
        'baseImageUrl': 'p/${e[3]}.jpg', 'images': [{'url': 'p/${e[3]}.jpg'}],
        'shortDescription': 'Certified and site-ready. Comfortable for full shifts, available for same-week delivery across KSA.',
        'description': 'Meets international safety standards. Ideal for construction, oil & gas, warehouses and workshops. Ask us for bulk pricing.',
      };

  Map<String, dynamic> _cart() {
    double total = 0;
    final items = cart.entries.map((c) {
      final e = _items.firstWhere((i) => i[0] == c.key);
      final price = (e[5] ?? e[4]) as double;
      total += price * c.value;
      return {'id': 100 + c.key, 'productId': c.key, 'name': e[2], 'quantity': c.value, 'formattedPrice': _sar(price),
        'formattedTotal': _sar(price * c.value), 'baseImage': {'small_image_url': 'p/${e[3]}.jpg'}};
    }).toList();
    return {'id': 1, 'items': items, 'itemsQty': cart.values.fold(0, (a, b) => a + b),
      'formattedSubtotal': _sar(total / 1.15), 'formattedTaxTotal': _sar(total - total / 1.15),
      'formattedDiscountAmount': _sar(coupon == null ? 0 : total * 0.1), 'couponCode': coupon,
      'formattedGrandTotal': _sar(coupon == null ? total : total * 0.9), 'grandTotal': total, 'cartToken': 'x'};
  }

  @override
  Future<dynamic> get(String path, {Map<String, dynamic>? query, bool auth = true}) async {
    await Future.delayed(const Duration(milliseconds: 250));
    if (path.contains('category-trees')) {
      final names = locale == 'ar' ? _catsAr : {for (final c in _cats) c[0]: c[1]};
      return [{'id': 0, 'name': 'Root', 'children': [for (final c in _cats) {'id': c[0], 'name': names[c[0]]}]}];
    }
    if (path.startsWith('/shop/products/') && !path.endsWith('/reviews')) {
      final id = int.parse(path.split('/').last);
      return _p(_items.firstWhere((e) => e[0] == id));
    }
    if (path.contains('savings')) return {'data': {'items': [], 'total': 0, 'formattedTotal': ''}};
    if (path.contains('products/extras')) {
      final ids = ((query?['ids'] as String?) ?? '').split(',').map(int.tryParse).whereType<int>();
      final soon = DateTime.now().add(const Duration(hours: 9, minutes: 41, seconds: 27)).toIso8601String();
      final later = DateTime.now().add(const Duration(days: 2, hours: 5)).toIso8601String();
      return {'data': {for (final id in ids) '$id': {
        'rating': _ratings[id]?[0] ?? 0, 'reviews': _ratings[id]?[1] ?? 0,
        'deal_ends_at': id == 1 ? soon : (id == 3 || id == 9 ? later : null)}}};
    }
    if (path.endsWith('/reviews')) {
      return [
        {'id': 1, 'name': 'Faisal A.', 'title': 'Very comfortable', 'rating': 5, 'comment': 'Wore it for a full 12-hour shift on site. Fabric breathes well and the stitching is strong.', 'createdAt': '2026-12-18T10:00:00+03:00'},
        {'id': 2, 'name': 'Mohammed K.', 'title': 'Good quality', 'rating': 4, 'comment': 'Size runs slightly large, order one size down. Fast delivery to Jubail.', 'createdAt': '2026-12-12T10:00:00+03:00'},
        {'id': 3, 'name': 'Rashid', 'title': 'Worth the price', 'rating': 5, 'comment': 'Ordered 40 pieces for our crew, all consistent.', 'createdAt': '2026-12-02T10:00:00+03:00'},
      ];
    }
    return {};
  }

  @override
  Future<Page<T>> getPage<T>(String path, T Function(Map<String, dynamic>) parse, {Map<String, dynamic>? query}) async {
    await Future.delayed(const Duration(milliseconds: 300));
    var list = _items.toList();
    if (query?['featured'] != null) list = list.where((e) => (e[0] as int).isOdd).toList();
    final cat = query?['category_id'];
    if (cat != null) list = list.where((e) => e[6] == cat).toList();
    final q = (query?['query'] as String?)?.toLowerCase();
    if (q != null) list = list.where((e) => (e[2] as String).toLowerCase().contains(q.split(' ').first)).toList();
    return Page(list.map((e) => parse(_p(e))).toList(), page: 1, totalPages: 1, total: list.length);
  }

  @override
  Future<dynamic> post(String path, [Map<String, dynamic>? body, bool auth = true]) async {
    await Future.delayed(const Duration(milliseconds: 200));
    if (path == '/shop/apply-coupon') {
      coupon = (body?['couponCode'] as String?)?.toUpperCase() == 'SAFE10' ? 'SAFE10' : null;
      return _cart();
    }
    if (path == '/shop/remove-coupon') {
      coupon = null;
      return _cart();
    }
    if (path == '/shop/add-product-in-cart') {
      final id = body!['productId'] as int;
      cart[id] = (cart[id] ?? 0) + (body['quantity'] as int);
    } else if (path == '/shop/update-cart-item') {
      cart[(body!['cartItemId'] as int) - 100] = body['quantity'] as int;
    } else if (path == '/shop/remove-cart-item') {
      cart.remove((body!['cartItemId'] as int) - 100);
    }
    return _cart();
  }
}

class _MemoryStorage extends FlutterSecureStorage {
  const _MemoryStorage();
  static final _m = <String, String>{'guest_cart_token': 'preview'};
  @override
  Future<String?> read({required String key, AppleOptions? iOptions, AndroidOptions? aOptions, LinuxOptions? lOptions,
          WebOptions? webOptions, AppleOptions? mOptions, WindowsOptions? wOptions}) async => _m[key];
  @override
  Future<void> write({required String key, required String? value, AppleOptions? iOptions, AndroidOptions? aOptions,
      LinuxOptions? lOptions, WebOptions? webOptions, AppleOptions? mOptions, WindowsOptions? wOptions}) async {
    value == null ? _m.remove(key) : _m[key] = value;
  }
  @override
  Future<void> delete({required String key, AppleOptions? iOptions, AndroidOptions? aOptions, LinuxOptions? lOptions,
      WebOptions? webOptions, AppleOptions? mOptions, WindowsOptions? wOptions}) async => _m.remove(key);
}

Future<void> main() async {
  WidgetsFlutterBinding.ensureInitialized();
  final prefs = await SharedPreferences.getInstance();
  await prefs.setString('locale', Uri.base.queryParameters['lang'] ?? 'en');
  if (!prefs.containsKey('favourites')) await prefs.setStringList('favourites', ['3', '9']);
  runApp(ChangeNotifierProvider(
    create: (_) => AppState(api: FakeApi(), storage: const _MemoryStorage())..init(),
    child: const HarbourEdgeApp(),
  ));
}
