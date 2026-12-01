import 'package:flutter_test/flutter_test.dart';
import 'package:harbouredge_app/models/models.dart';
import 'package:harbouredge_app/screens/checkout_screen.dart';

void main() {
  test('Saudi phone numbers are normalised like the server does', () {
    expect(normalisePhone('٠٥٧٢ ٦٣٠-٧٥٦'), '0572630756');
    expect(normalisePhone('+966 57 263 0756'), '+966572630756');
  });

  test('products parse prices and discounts', () {
    final p = Product.fromJson({
      'id': 1,
      'sku': 'HE-FT-001',
      'name': 'Safety Trainer',
      'price': 145,
      'specialPrice': 129,
      'formattedPrice': 'SAR 145.00',
      'formattedSpecialPrice': 'SAR 129.00',
      'shortDescription': '<p>Light &amp; breathable</p>',
    });
    expect(p.onSale, isTrue);
    expect(p.discountPercent, 11);
    expect(p.displayPrice, 'SAR 129.00');
    expect(p.shortDescription, 'Light & breathable');
  });

  test('the app offers the same 13 regions as the store', () {
    expect(saudiRegions, hasLength(13));
    expect(saudiRegions.map((r) => r.code), contains('Eastern Province'));
  });
}
