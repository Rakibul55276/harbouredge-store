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
  [8, 'SR-COV-01', 'Sarena FR Jupiter coverall, navy', 'coverall', 295.0, null, 8],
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

  Map<String, dynamic> _p(List e) => {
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
      'formattedGrandTotal': _sar(total), 'grandTotal': total, 'cartToken': 'x'};
  }

  @override
  Future<dynamic> get(String path, {Map<String, dynamic>? query, bool auth = true}) async {
    await Future.delayed(const Duration(milliseconds: 250));
    if (path.contains('category-trees')) {
      final names = locale == 'ar' ? _catsAr : {for (final c in _cats) c[0]: c[1]};
      return [{'id': 0, 'name': 'Root', 'children': [for (final c in _cats) {'id': c[0], 'name': names[c[0]]}]}];
    }
    if (path.startsWith('/shop/products/')) {
      final id = int.parse(path.split('/').last);
      return _p(_items.firstWhere((e) => e[0] == id));
    }
    if (path.contains('savings')) return {'data': {'items': [], 'total': 0, 'formattedTotal': ''}};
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
