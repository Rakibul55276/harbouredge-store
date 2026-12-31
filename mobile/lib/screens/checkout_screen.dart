import 'package:flutter/material.dart';
import 'package:moyasar/moyasar.dart';
import 'package:provider/provider.dart';

import '../config.dart';
import '../l10n/strings.dart';
import '../models/models.dart';
import '../state/app_state.dart';
import '../theme.dart';
import '../widgets/bank_details.dart';
import '../widgets/common.dart';
import 'address_book.dart';
import 'cart_screen.dart';

/// Three steps: address, delivery method, payment method, then the order (or Moyasar payment).
class CheckoutScreen extends StatefulWidget {
  const CheckoutScreen({super.key});

  @override
  State<CheckoutScreen> createState() => _CheckoutScreenState();
}

class _CheckoutScreenState extends State<CheckoutScreen> {
  final _note = TextEditingController();

  late Future<List<SavedAddress>> _addresses;
  SavedAddress? _chosen;

  int _step = 0;
  bool _busy = false;
  List<ShippingOption> _shipping = const [];
  List<PaymentOption> _payments = const [];
  String? _shippingMethod;
  String? _paymentMethod;
  BankInfo? _bank;
  bool _bankLoaded = false;
  String? _walletHint;
  bool _walletShort = false;

  @override
  void initState() {
    super.initState();
    _addresses = _loadAddresses();
  }

  Future<List<SavedAddress>> _loadAddresses() async {
    final list = await context.read<AppState>().addresses();
    if (mounted) {
      setState(() {
        final keep = _chosen == null ? null : list.where((a) => a.id == _chosen!.id).firstOrNull;
        _chosen = keep ?? list.where((a) => a.isDefault).firstOrNull ?? list.firstOrNull;
      });
    }
    return list;
  }

  Future<void> _addOrEdit(List<SavedAddress> list, [SavedAddress? address]) async {
    final taken = list.map((a) => a.label).toSet();
    final saved = await editAddress(
      context,
      address: address,
      suggestedLabel: taken.contains('home') ? (taken.contains('office') ? 'other' : 'office') : 'home',
    );
    if (saved == null || !mounted) return;
    setState(() {
      _chosen = saved;
      _addresses = _loadAddresses();
    });
  }

  Future<void> _run(Future<void> Function() action) async {
    setState(() => _busy = true);
    try {
      await action();
    } catch (e) {
      if (mounted) showError(context, e);
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  Future<void> _deliverHere() async {
    final address = _chosen;
    if (address == null) return;
    final app = context.read<AppState>();
    await _run(() async {
      await app.deliverTo(address);
      _shipping = await app.shippingOptions();
      _shippingMethod = _shipping.isNotEmpty ? _shipping.first.method : null;
      setState(() => _step = 1);
    });
  }

  Future<void> _saveShipping() async {
    if (_shippingMethod == null) return;
    final app = context.read<AppState>();
    await _run(() async {
      await app.saveShipping(_shippingMethod!);
      await app.loadCart();
      _payments = await app.paymentOptions();
      _walletHint = null;
      _walletShort = false;
      if (app.signedIn) {
        try {
          final wallet = await app.wallet();
          final offered = _payments.any((p) => p.method == 'wallet');
          _walletShort = offered && wallet.balance + 0.001 < (app.cart?.grandTotal ?? 0);
          if (!offered && wallet.balance > 0) _walletHint = wallet.formattedBalance;
        } catch (_) {}
      }
      final usable = _payments.where((p) => !(p.method == 'wallet' && _walletShort));
      _paymentMethod = usable.isNotEmpty ? usable.first.method : null;
      setState(() => _step = 2);
    });
  }

  Future<void> _placeOrder() async {
    if (_paymentMethod == null) return;
    final app = context.read<AppState>();
    final navigator = Navigator.of(context);
    await _run(() async {
      await app.saveOrderNote(_note.text);
      await app.savePayment(_paymentMethod!);
      if (_paymentMethod == 'moyasar') {
        final settings = await app.moyasarCheckout();
        await navigator.push(MaterialPageRoute(builder: (_) => MoyasarPaymentScreen(settings: settings)));
        return;
      }
      final orderId = await app.placeOrder();
      navigator.pushAndRemoveUntil(
        MaterialPageRoute(
          builder: (_) => OrderSuccessScreen(orderId: orderId, bankTransfer: _paymentMethod == 'moneytransfer'),
        ),
        (route) => route.isFirst,
      );
    });
  }

  Future<void> _showBank() async {
    if (!_bankLoaded) {
      try {
        _bank = await context.read<AppState>().bankInfo();
      } catch (_) {}
      _bankLoaded = true;
    }
    if (!mounted) return;
    await showBankDetailsSheet(context, _bank);
  }

  @override
  Widget build(BuildContext context) {
    final app = context.watch<AppState>();
    return Scaffold(
      appBar: AppBar(title: Text(context.t('checkout.title'))),
      body: AbsorbPointer(
        absorbing: _busy,
        child: Stepper(
          currentStep: _step,
          controlsBuilder: (_, _) => const SizedBox.shrink(),
          onStepTapped: (i) => i < _step ? setState(() => _step = i) : null,
          steps: [
            Step(
              title: Text(context.t('checkout.address')),
              isActive: _step >= 0,
              content: FutureBuilder<List<SavedAddress>>(
                future: _addresses,
                builder: (context, snapshot) {
                  if (snapshot.connectionState != ConnectionState.done) {
                    return const Padding(
                      padding: EdgeInsets.symmetric(vertical: 24),
                      child: Center(child: CircularProgressIndicator()),
                    );
                  }
                  if (snapshot.hasError) {
                    return Center(
                      child: TextButton(
                        onPressed: () => setState(() => _addresses = _loadAddresses()),
                        child: Text(context.t('ab.retry')),
                      ),
                    );
                  }
                  final list = snapshot.data ?? const <SavedAddress>[];
                  return Column(
                    crossAxisAlignment: CrossAxisAlignment.stretch,
                    children: [
                      if (list.isEmpty)
                        Padding(
                          padding: const EdgeInsets.only(bottom: 12),
                          child: Text(context.t('ab.first'), style: const TextStyle(color: Brand.grey)),
                        )
                      else
                        Padding(
                          padding: const EdgeInsets.only(bottom: 8),
                          child: Text(context.t('ab.choose'), style: const TextStyle(fontWeight: FontWeight.w600)),
                        ),
                      for (final address in list)
                        Padding(
                          padding: const EdgeInsets.only(bottom: 10),
                          child: AddressCard(
                            address: address,
                            selected: _chosen?.id == address.id,
                            onTap: () => setState(() => _chosen = address),
                            onEdit: () => _addOrEdit(list, address),
                          ),
                        ),
                      OutlinedButton.icon(
                        style: OutlinedButton.styleFrom(
                          padding: const EdgeInsets.symmetric(vertical: 14),
                          side: const BorderSide(color: Brand.navy),
                        ),
                        onPressed: list.length >= 20 ? null : () => _addOrEdit(list),
                        icon: const Icon(Icons.add_location_alt_rounded),
                        label: Text(context.t('ab.add')),
                      ),
                      const SizedBox(height: 12),
                      FilledButton(
                        onPressed: _busy || _chosen == null ? null : _deliverHere,
                        child: Text(context.t('ab.deliverHere')),
                      ),
                    ],
                  );
                },
              ),
            ),
            Step(
              title: Text(context.t('checkout.delivery')),
              isActive: _step >= 1,
              content: Column(
                children: [
                  RadioGroup<String>(
                    groupValue: _shippingMethod,
                    onChanged: (v) => setState(() => _shippingMethod = v),
                    child: Column(
                      children: _shipping
                          .map(
                            (s) => RadioListTile<String>(
                              value: s.method,
                              title: Text(
                                '${s.title} · ${s.formattedPrice}',
                                style: const TextStyle(fontWeight: FontWeight.w600),
                              ),
                              subtitle: Text(s.description),
                            ),
                          )
                          .toList(),
                    ),
                  ),
                  const SizedBox(height: 6),
                  FilledButton(onPressed: _busy ? null : _saveShipping, child: Text(context.t('checkout.continue'))),
                ],
              ),
            ),
            Step(
              title: Text(context.t('checkout.payment')),
              isActive: _step >= 2,
              content: Column(
                children: [
                  RadioGroup<String>(
                    groupValue: _paymentMethod,
                    onChanged: (v) {
                      setState(() => _paymentMethod = v);
                      if (v == 'moneytransfer') _showBank();
                    },
                    child: Column(
                      children: _payments
                          .map(
                            (p) => RadioListTile<String>(
                              value: p.method,
                              enabled: !(p.method == 'wallet' && _walletShort),
                              secondary: p.method == 'wallet'
                                  ? Icon(
                                      Icons.account_balance_wallet_rounded,
                                      color: _walletShort ? Brand.grey : Brand.navy,
                                    )
                                  : null,
                              title: Text(p.title, style: const TextStyle(fontWeight: FontWeight.w600)),
                              subtitle: p.description.isEmpty
                                  ? null
                                  : Text(
                                      p.description,
                                      style: p.method == 'wallet' && _walletShort
                                          ? const TextStyle(color: Color(0xFFB45309), fontWeight: FontWeight.w600)
                                          : null,
                                    ),
                            ),
                          )
                          .toList(),
                    ),
                  ),
                  if (_paymentMethod == 'moneytransfer')
                    Align(
                      alignment: AlignmentDirectional.centerStart,
                      child: TextButton.icon(
                        onPressed: _showBank,
                        icon: const Icon(Icons.account_balance_rounded),
                        label: Text(context.t('bank.show')),
                      ),
                    ),
                  if (_walletHint != null)
                    Container(
                      margin: const EdgeInsets.only(top: 6),
                      padding: const EdgeInsets.all(12),
                      decoration: BoxDecoration(color: Brand.amberSoft, borderRadius: BorderRadius.circular(14)),
                      child: Row(
                        children: [
                          const Icon(Icons.account_balance_wallet_rounded, color: Brand.navy),
                          const SizedBox(width: 10),
                          Expanded(child: Text(context.t('wallet.checkoutShort', {'balance': _walletHint!}))),
                        ],
                      ),
                    ),
                  const SizedBox(height: 8),
                  TextField(
                    controller: _note,
                    maxLength: 500,
                    minLines: 2,
                    maxLines: 4,
                    decoration: InputDecoration(
                      labelText: context.t('checkout.note'),
                      hintText: context.t('checkout.noteHint'),
                      border: const OutlineInputBorder(),
                    ),
                  ),
                  if (app.cart != null) ...[const SizedBox(height: 8), CartTotals(app.cart!)],
                  const SizedBox(height: 10),
                  FilledButton(
                    onPressed: _busy ? null : _placeOrder,
                    child: Text(context.t(_paymentMethod == 'moyasar' ? 'checkout.pay' : 'checkout.place')),
                  ),
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }
}

/// Card, mada, STC Pay and Apple Pay through Moyasar's SDK; the store confirms the payment server-side.
class MoyasarPaymentScreen extends StatefulWidget {
  const MoyasarPaymentScreen({super.key, required this.settings});

  final Map<String, dynamic> settings;

  @override
  State<MoyasarPaymentScreen> createState() => _MoyasarPaymentScreenState();
}

class _MoyasarPaymentScreenState extends State<MoyasarPaymentScreen> {
  late final PaymentConfig _config;
  bool _confirming = false;

  @override
  void initState() {
    super.initState();
    final s = widget.settings;
    final methods = ((s['methods'] as List?) ?? const []).map((e) => '$e').toSet();
    _config = PaymentConfig(
      publishableApiKey: '${s['publishable_key']}',
      amount: (s['amount'] as num).toInt(),
      description: '${s['description']}',
      metadata: Map<String, dynamic>.from(s['metadata'] as Map),
      creditCard: CreditCardConfig(saveCard: false, manual: false),
      applePay: methods.contains('applepay') && AppConfig.applePayMerchantId.isNotEmpty
          ? ApplePayConfig(
              merchantId: AppConfig.applePayMerchantId,
              label: 'HarbourEdge',
              manual: false,
              saveCard: false,
            )
          : null,
    );
  }

  Future<void> _onResult(dynamic result) async {
    if (!mounted) return;
    if (result is PaymentResponse && (result.status == PaymentStatus.paid || result.status == PaymentStatus.captured)) {
      setState(() => _confirming = true);
      try {
        final orderId = await context.read<AppState>().confirmMoyasar(result.id);
        if (!mounted) return;
        Navigator.of(context).pushAndRemoveUntil(
          MaterialPageRoute(builder: (_) => OrderSuccessScreen(orderId: orderId)),
          (route) => route.isFirst,
        );
      } catch (e) {
        if (!mounted) return;
        setState(() => _confirming = false);
        showError(context, e);
      }
      return;
    }
    if (result is PaymentCanceledError) return;
    ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(context.tr('pay.failed'))));
  }

  @override
  Widget build(BuildContext context) {
    final methods = ((widget.settings['methods'] as List?) ?? const []).map((e) => '$e').toSet();
    return Scaffold(
      appBar: AppBar(title: Text(context.t('pay.title'))),
      body: _confirming
          ? Center(
              child: Column(
                mainAxisSize: MainAxisSize.min,
                children: [
                  const CircularProgressIndicator(),
                  const SizedBox(height: 16),
                  Text(context.t('pay.verifying')),
                ],
              ),
            )
          : ListView(
              padding: const EdgeInsets.all(16),
              children: [
                Card(
                  child: ListTile(
                    leading: const Icon(Icons.lock_outline, color: Brand.navy),
                    title: Text(context.t('cart.total')),
                    trailing: Text(
                      'SAR ${((widget.settings['amount'] as num) / 100).toStringAsFixed(2)}',
                      style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 16),
                    ),
                  ),
                ),
                const SizedBox(height: 12),
                if (_config.applePay != null) ApplePay(config: _config, onPaymentResult: _onResult),
                if (methods.contains('stcpay')) ...[
                  const SizedBox(height: 12),
                  STCPay(config: _config, onPaymentResult: _onResult),
                ],
                const SizedBox(height: 12),
                CreditCard(config: _config, onPaymentResult: _onResult),
              ],
            ),
    );
  }
}

class OrderSuccessScreen extends StatelessWidget {
  const OrderSuccessScreen({super.key, required this.orderId, this.bankTransfer = false});

  final String orderId;

  /// Shows the bank details to pay to when the order was placed with bank transfer.
  final bool bankTransfer;

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      body: SafeArea(
        child: Center(
          child: SingleChildScrollView(
            padding: const EdgeInsets.all(24),
            child: Column(
              mainAxisSize: MainAxisSize.min,
              children: [
                const Icon(Icons.check_circle, color: Colors.green, size: 88),
                const SizedBox(height: 16),
                Text(context.t('success.title'), style: const TextStyle(fontSize: 24, fontWeight: FontWeight.bold)),
                const SizedBox(height: 8),
                Text(context.t('success.text', {'id': orderId}), textAlign: TextAlign.center),
                if (bankTransfer)
                  FutureBuilder<BankInfo?>(
                    future: context.read<AppState>().bankInfo(),
                    builder: (context, snapshot) {
                      if (snapshot.connectionState != ConnectionState.done) return const SizedBox(height: 20);
                      return Padding(
                        padding: const EdgeInsets.only(top: 20),
                        child: BankDetailsCard(bank: snapshot.data, orderId: orderId),
                      );
                    },
                  ),
                const SizedBox(height: 24),
                FilledButton(onPressed: () => Navigator.of(context).pop(), child: Text(context.t('success.continue'))),
              ],
            ),
          ),
        ),
      ),
    );
  }
}
