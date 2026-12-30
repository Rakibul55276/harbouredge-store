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

  group('sizes and colours', () {
    final p = Product.fromJson({
      'id': 9,
      'type': 'configurable',
      'name': 'Coverall',
      'price': 100,
      'superAttributes': [
        {
          'id': 23,
          'code': 'color',
          'label': 'Colour',
          'options': [
            {'id': 1, 'label': 'Navy', 'swatchValue': '#1f2a44'},
            {'id': 2, 'label': 'Orange'},
          ],
        },
        {
          'id': 24,
          'code': 'size',
          'label': 'Size',
          'options': [
            {'id': 6, 'label': 'M'},
            {'id': 7, 'label': 'L'},
          ],
        },
      ],
      'variants': [
        {
          'id': 91,
          'price': 110,
          'formattedPrice': 'SAR 110.00',
          'isSaleable': true,
          'superAttributeOptions': {'color': 1, 'size': 6},
        },
        {
          'id': 92,
          'price': 120,
          'formattedPrice': 'SAR 120.00',
          'isSaleable': false,
          'superAttributeOptions': {'color': 1, 'size': 7},
        },
        {
          'id': 93,
          'price': 115,
          'formattedPrice': 'SAR 115.00',
          'isSaleable': true,
          'superAttributeOptions': {'color': 2, 'size': 7},
        },
      ],
    });

    test('parses options, swatches and variants', () {
      expect(p.hasOptions, isTrue);
      expect(p.options.map((o) => o.label), ['Colour', 'Size']);
      expect(p.options.first.isColour, isTrue);
      expect(p.options.first.choices.first.swatch, '#1f2a44');
      expect(p.variants.length, 3);
    });

    test('finds the variant only when every option is chosen', () {
      expect(p.variantFor({'color': 1}), isNull);
      expect(p.variantFor({'color': 2, 'size': 7})?.id, 93);
      expect(p.variantFor({'color': 2, 'size': 6}), isNull);
    });

    test('marks choices that lead only to sold-out or missing combinations', () {
      expect(p.optionAvailable('size', 7, {'color': 1}), isFalse);
      expect(p.optionAvailable('size', 6, {'color': 1}), isTrue);
      expect(p.optionAvailable('color', 2, {}), isTrue);
    });
  });

  test('reads card extras and reviews', () {
    final e = ProductExtra.fromJson({'rating': 4.5, 'reviews': 12, 'deal_ends_at': '2026-12-31T23:59:59+03:00'});
    expect(e.rating, 4.5);
    expect(e.reviews, 12);
    expect(e.dealEndsAt?.toUtc(), DateTime.utc(2026, 12, 31, 20, 59, 59));
    final r = Review.fromJson({'id': 1, 'name': 'Ali', 'title': 'Great', 'rating': 7, 'comment': '<p>Strong &amp; light</p>'});
    expect(r.rating, 5);
    expect(r.comment, 'Strong & light');
  });

  test('reads home banner photos from the admin image carousel', () {
    final data = [
      {
        'type': 'category_carousel',
        'status': 1,
        'translation': {'options': '{}'},
      },
      {
        'type': 'image_carousel',
        'status': 1,
        'sortOrder': 1,
        'translation': {
          'options':
              '{"images":[{"image":"storage/theme/1/hero.webp","title":"Safety boots","link":"/foot"},'
              '{"image":"https://cdn.example.com/b.jpg"},{"image":""}]}',
        },
      },
    ];
    final b = HomeBanner.fromCustomizations(data, 'https://shop.harboureg.com');
    expect(b.length, 2);
    expect(b.first.imageUrl, 'https://shop.harboureg.com/storage/theme/1/hero.webp');
    expect(b.first.title, 'Safety boots');
    expect(b.last.imageUrl, 'https://cdn.example.com/b.jpg');
    expect(HomeBanner.fromCustomizations({'data': []}, 'x'), isEmpty);
  });

  test('reads the HarbourEdge home banners response', () {
    final b = HomeBanner.fromBannersResponse({
      'data': [
        {'image': 'https://shop.harboureg.com/storage/themes/default/sections/14/hero-en.webp', 'title': 'Boots'},
        {'image': '/storage/x.webp'},
        {'image': ''},
      ],
    }, 'https://shop.harboureg.com');
    expect(b.map((e) => e.imageUrl), [
      'https://shop.harboureg.com/storage/themes/default/sections/14/hero-en.webp',
      'https://shop.harboureg.com/storage/x.webp',
    ]);
  });

  test('reads the wallet balance and history', () {
    final w = WalletInfo.fromJson({
      'balance': 109.5,
      'formatted_balance': 'SAR 109.50',
      'payment_enabled': true,
      'transactions': [
        {
          'amount': -40.5,
          'formatted_amount': '−SAR 40.50',
          'label': 'Order payment',
          'reason': 'Payment for order #12',
          'date': '29 Dec 2026',
        },
        {
          'amount': 150,
          'formatted_amount': '+SAR 150.00',
          'label': 'Credit added',
          'reason': 'Welcome bonus',
          'date': '28 Dec 2026',
        },
      ],
    });
    expect(w.balance, 109.5);
    expect(w.paymentEnabled, isTrue);
    expect(w.entries.map((e) => e.isCredit), [false, true]);
    expect(w.entries.last.reason, 'Welcome bonus');
    expect(WalletInfo.fromJson({}).entries, isEmpty);
  });

  test('reads the bank account with a copyable IBAN', () {
    final b = BankInfo.fromJson({
      'bank_name': 'Saudi National Bank',
      'account_name': 'HarbourEdge Co.',
      'iban': 'SA0380000000608010167519',
      'iban_display': 'SA03 8000 0000 6080 1016 7519',
      'details': 'IBAN: SA03 8000 0000 6080 1016 7519',
      'whatsapp': '966572630756',
    });
    expect(b.hasIban, isTrue);
    expect(b.isEmpty, isFalse);
    expect(b.ibanDisplay, 'SA03 8000 0000 6080 1016 7519');
    expect(BankInfo.fromJson({'details': null}).isEmpty, isTrue);
    expect(BankInfo.fromJson({'details': 'SNB account 123'}).hasIban, isFalse);
  });
}
