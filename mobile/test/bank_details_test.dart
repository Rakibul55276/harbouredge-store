import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:harbouredge_app/models/models.dart';
import 'package:harbouredge_app/state/app_state.dart';
import 'package:harbouredge_app/theme.dart';
import 'package:harbouredge_app/widgets/bank_details.dart';
import 'package:provider/provider.dart';

void main() {
  testWidgets('the IBAN keeps the full width beside its Copy button on a phone screen', (tester) async {
    tester.view.physicalSize = const Size(390, 1200);
    tester.view.devicePixelRatio = 1;
    addTearDown(tester.view.reset);

    await tester.pumpWidget(
      ChangeNotifierProvider(
        create: (_) => AppState(),
        child: MaterialApp(
          theme: buildTheme('en'),
          home: Scaffold(
            body: SingleChildScrollView(
              padding: const EdgeInsets.all(16),
              child: BankDetailsCard(
                bank: BankInfo(
                  bankName: 'Saudi National Bank (SNB)',
                  accountName: 'HARBOUR EDGE COMPANY',
                  iban: 'SA0000000000000000000000',
                  ibanDisplay: 'SA00 0000 0000 0000 0000 0000',
                  instructions: '',
                  details: '',
                  whatsapp: '',
                ),
                orderId: '1024',
              ),
            ),
          ),
        ),
      ),
    );

    final iban = tester.getSize(find.text('SA00 0000 0000 0000 0000 0000'));
    expect(tester.takeException(), isNull);
    expect(iban.width, greaterThan(200));
    expect(find.text('Copy'), findsWidgets);
  });
}
