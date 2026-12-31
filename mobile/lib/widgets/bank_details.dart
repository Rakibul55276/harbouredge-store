import 'package:flutter/material.dart';
import 'package:flutter/services.dart';

import '../l10n/strings.dart';
import '../models/models.dart';
import '../theme.dart';
import 'whatsapp.dart';

/// The bank account for bank transfer, with buttons to copy the IBAN and the order reference and,
/// after the order, to send the transfer receipt on WhatsApp.
class BankDetailsCard extends StatelessWidget {
  const BankDetailsCard({super.key, required this.bank, this.orderId, this.amount});

  final BankInfo? bank;

  /// The order number customers write as the transfer reference, once the order exists.
  final String? orderId;

  final String? amount;

  @override
  Widget build(BuildContext context) {
    final bank = this.bank;
    return Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: const Color(0xFFFFFBEB),
        border: Border.all(color: const Color(0xFFFDE68A)),
        borderRadius: BorderRadius.circular(18),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          Row(
            children: [
              const CircleAvatar(
                radius: 20,
                backgroundColor: Brand.amber,
                child: Icon(Icons.account_balance_rounded, color: Brand.navy, size: 22),
              ),
              const SizedBox(width: 12),
              Expanded(
                child: Text(context.t('bank.title'), style: const TextStyle(fontSize: 17, fontWeight: FontWeight.w900)),
              ),
            ],
          ),
          const SizedBox(height: 10),
          Text(context.t(orderId == null ? 'bank.intro' : 'bank.afterOrder'), style: const TextStyle(color: Brand.grey)),
          const SizedBox(height: 12),
          if (bank == null)
            Text(context.t('bank.notSet'))
          else if (bank.hasIban)
            Container(
              padding: const EdgeInsets.all(12),
              decoration: BoxDecoration(color: Colors.white, borderRadius: BorderRadius.circular(14)),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  if (bank.bankName.isNotEmpty) _Row(label: context.t('bank.bank'), value: bank.bankName),
                  if (bank.accountName.isNotEmpty) _Row(label: context.t('bank.accountName'), value: bank.accountName),
                  _Row(label: context.t('bank.iban'), value: bank.ibanDisplay, copy: bank.iban, mono: true),
                  if (orderId != null && orderId!.isNotEmpty)
                    _Row(label: context.t('bank.reference'), value: '#$orderId', copy: orderId, mono: true),
                ],
              ),
            )
          else
            SelectableText(bank.details, style: const TextStyle(fontWeight: FontWeight.w600)),
          if (bank != null && bank.instructions.isNotEmpty) ...[
            const SizedBox(height: 10),
            Text(bank.instructions, style: const TextStyle(color: Brand.grey)),
          ],
          if (orderId != null) ...[
            const SizedBox(height: 14),
            FilledButton.icon(
              style: FilledButton.styleFrom(backgroundColor: const Color(0xFF25D366), foregroundColor: Colors.white),
              onPressed: () =>
                  openWhatsApp(context, message: context.tr('bank.receiptText', {'id': orderId!, 'amount': amount ?? ''})),
              icon: const Icon(Icons.receipt_long_rounded),
              label: Text(context.t('bank.sendReceipt')),
            ),
          ],
        ],
      ),
    );
  }
}

class _Row extends StatelessWidget {
  const _Row({required this.label, required this.value, this.copy, this.mono = false});

  final String label;
  final String value;
  final String? copy;
  final bool mono;

  @override
  Widget build(BuildContext context) => Padding(
    padding: const EdgeInsets.symmetric(vertical: 6),
    child: Row(
      children: [
        Expanded(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(label, style: const TextStyle(color: Brand.grey, fontSize: 12.5)),
              const SizedBox(height: 2),
              Directionality(
                textDirection: mono ? TextDirection.ltr : Directionality.of(context),
                child: SelectableText(
                  value,
                  style: TextStyle(
                    fontWeight: FontWeight.w800,
                    fontSize: mono ? 15.5 : 14.5,
                    fontFamily: mono ? 'monospace' : null,
                    letterSpacing: mono ? .4 : null,
                  ),
                ),
              ),
            ],
          ),
        ),
        if (copy != null)
          FilledButton(
            style: FilledButton.styleFrom(
              backgroundColor: Brand.navy,
              foregroundColor: Brand.amber,
              visualDensity: VisualDensity.compact,
              minimumSize: const Size(0, 40),
              padding: const EdgeInsets.symmetric(horizontal: 16),
            ),
            onPressed: () async {
              await Clipboard.setData(ClipboardData(text: copy!));
              if (!context.mounted) return;
              ScaffoldMessenger.of(context)
                ..hideCurrentSnackBar()
                ..showSnackBar(SnackBar(content: Text(context.tr('bank.copied')), duration: const Duration(seconds: 2)));
            },
            child: Text(context.t('bank.copy')),
          ),
      ],
    ),
  );
}

/// Shows the bank account in a sheet when the customer picks bank transfer at checkout.
Future<void> showBankDetailsSheet(BuildContext context, BankInfo? bank) => showModalBottomSheet<void>(
  context: context,
  isScrollControlled: true,
  showDragHandle: true,
  builder: (sheet) => SafeArea(
    child: Padding(
      padding: const EdgeInsets.fromLTRB(16, 0, 16, 16),
      child: Column(
        mainAxisSize: MainAxisSize.min,
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          BankDetailsCard(bank: bank),
          const SizedBox(height: 12),
          FilledButton(onPressed: () => Navigator.of(sheet).pop(), child: Text(sheet.t('bank.gotIt'))),
        ],
      ),
    ),
  ),
);
