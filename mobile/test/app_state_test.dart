import 'package:flutter_test/flutter_test.dart';
import 'package:harbouredge_app/models/models.dart';
import 'package:harbouredge_app/state/app_state.dart';
import 'package:shared_preferences/shared_preferences.dart';

void main() {
  TestWidgetsFlutterBinding.ensureInitialized();

  setUp(() => SharedPreferences.setMockInitialValues({}));

  test('favourites toggle and are kept on the phone', () async {
    final app = AppState();
    await app.toggleFavourite(7);
    await app.toggleFavourite(9);
    expect(app.favourites, [9, 7]);
    expect(app.isFavourite(7), isTrue);
    await app.toggleFavourite(7);
    expect(app.isFavourite(7), isFalse);
    final prefs = await SharedPreferences.getInstance();
    expect(prefs.getStringList('favourites'), ['9']);
  });

  test('recent searches keep the newest 8 without duplicates', () async {
    final app = AppState();
    for (var i = 0; i < 10; i++) {
      await app.addRecentSearch('item $i');
    }
    await app.addRecentSearch('ITEM 5');
    await app.addRecentSearch('   ');
    expect(app.recentSearches.length, 8);
    expect(app.recentSearches.first, 'ITEM 5');
    expect(app.recentSearches.where((e) => e.toLowerCase() == 'item 5').length, 1);
    await app.clearRecentSearches();
    expect(app.recentSearches, isEmpty);
  });

  test('cart quantity is looked up by product', () {
    final app = AppState()
      ..cart = Cart.fromJson({
        'id': 1,
        'itemsQty': 3,
        'items': [
          {'id': 11, 'productId': 5, 'name': 'Vest', 'quantity': 2},
          {'id': 12, 'productId': 8, 'name': 'Helmet', 'quantity': 1},
        ],
      });
    expect(app.qtyInCart(5), 2);
    expect(app.cartItemFor(8)?.id, 12);
    expect(app.qtyInCart(99), 0);
  });

  test('categories read the admin logo and banner', () {
    final c = Category.fromJson({'id': 3, 'name': 'Gloves', 'logo_url': 'https://x/l.jpg', 'banner_url': '', 'children': []});
    expect(c.logoUrl, 'https://x/l.jpg');
    expect(c.bannerUrl, isNull);
    expect(c.imageUrl, 'https://x/l.jpg');
    expect(Category.fromJson({'id': 4, 'name': 'Eye', 'bannerUrl': 'https://x/b.jpg'}).imageUrl, 'https://x/b.jpg');
    expect(Category.fromJson({'id': 5, 'name': 'Ear'}).imageUrl, isNull);
  });
}
