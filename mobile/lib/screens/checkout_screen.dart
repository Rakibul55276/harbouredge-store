import 'package:flutter/material.dart';
import 'package:moyasar/moyasar.dart';
import 'package:provider/provider.dart';

import '../config.dart';
import '../l10n/strings.dart';
import '../api/api_client.dart';
import '../models/models.dart';
import '../state/app_state.dart';
import '../widgets/delivery_location.dart';
import '../theme.dart';
import '../widgets/bank_details.dart';
import '../widgets/common.dart';
import 'cart_screen.dart';

/// Normalises a Saudi mobile number the same way the server does (Arabic digits, spaces, dashes).
String normalisePhone(String value) {
  const arabic = '٠١٢٣٤٥٦٧٨٩';
  final buffer = StringBuffer();
  for (final ch in value.split('')) {
    final i = arabic.indexOf(ch);
    buffer.write(i >= 0 ? '$i' : ch);
  }
  return buffer.toString().replaceAll(RegExp(r'[\s\-()]'), '');
}

final _phonePattern = RegExp(r'^(?:\+?966|0)5\d{8}$');

/// Three steps: address, delivery method, payment method, then the order (or Moyasar payment).
class CheckoutScreen extends StatefulWidget {
  const CheckoutScreen({super.key});

  @override
  State<CheckoutScreen> createState() => _CheckoutScreenState();
}

class _CheckoutScreenState extends State<CheckoutScreen> {
  final _form = GlobalKey<FormState>();
  final _first = TextEditingController();
  final _last = TextEditingController();
  final _email = TextEditingController();
  final _company = TextEditingController();
  final _street = TextEditingController();
  final _city = TextEditingController();
  final _postcode = TextEditingController();
  final _phone = TextEditingController();
  final _note = TextEditingController();
  String? _region;

  /// Rebuilds the region and city fields after GPS fills them in.
  int _fillTick = 0;
  final _shortAddress = TextEditingController();
  final _building = TextEditingController();
  final _additional = TextEditingController();
  bool _findingShort = false;
  List<Map<String, dynamic>> _saved = const [];
  bool _locating = false;
  String? _locNote;
  bool _locError = false;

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
    final customer = context.read<AppState>().customer;
    if (customer != null) {
      _first.text = customer.firstName;
      _last.text = customer.lastName;
      _email.text = customer.email;
      _phone.text = customer.phone ?? '';
    }
    context.read<AppState>().savedLocations().then((list) {
      if (mounted) setState(() => _saved = list);
    });
  }

  void _fillAddress(Map<String, dynamic> place, {String? street}) {
    setState(() {
      final line = street ?? [place['street'], place['district']].where((v) => v != null && '$v'.isNotEmpty).join(', ');
      if (line.isNotEmpty) _street.text = line;
      if (saudiRegions.any((r) => r.code == place['state'])) _region = place['state'] as String;
      if ('${place['city'] ?? ''}'.isNotEmpty) _city.text = '${place['city']}';
      if ('${place['postcode'] ?? ''}'.isNotEmpty) _postcode.text = '${place['postcode']}';
      _fillTick++;
    });
  }

  void _showLocNote(String message, {bool error = false}) {
    if (!mounted) return;
    setState(() {
      _locError = error;
      _locNote = message;
    });
  }

  Future<void> _saveNational() => context
      .read<AppState>()
      .saveNationalAddress(
        shortAddress: _shortAddress.text.trim(),
        building: _building.text.trim(),
        additional: _additional.text.trim(),
      )
      .catchError((_) {});

  Future<void> _findShort() async {
    final app = context.read<AppState>();
    final short = _shortAddress.text.replaceAll(RegExp(r'\s+'), '').toUpperCase();
    if (!RegExp(r'^[A-Z]{4}\d{4}$').hasMatch(short)) {
      _showLocNote(context.tr('na.bad'), error: true);
      return;
    }
    _shortAddress.text = short;
    setState(() => _findingShort = true);
    try {
      final found = await app.lookUpShortAddress(short);
      if (found.isEmpty) {
        await _saveNational();
        _showLocNote(context.tr('na.saved'));
        return;
      }
      if ('${found['building_number'] ?? ''}'.isNotEmpty) _building.text = '${found['building_number']}';
      if ('${found['additional_number'] ?? ''}'.isNotEmpty) _additional.text = '${found['additional_number']}';
      await _saveNational();
      Map<String, dynamic> region = const {};
      final lat = (found['lat'] as num?)?.toDouble();
      final lng = (found['lng'] as num?)?.toDouble();
      if (lat != null && lng != null) {
        await app.saveDeliverySpot(lat, lng).catchError((_) {});
        region = await app.reverseGeocode(lat, lng).catchError((_) => <String, dynamic>{});
      }
      final buildingStreet = [found['building_number'], found['street']].where((v) => v != null && '$v'.isNotEmpty).join(' ');
      _fillAddress({
        ...found,
        'state': region['state'],
      }, street: [buildingStreet, found['district']].where((v) => v != null && '$v'.isNotEmpty).join(', '));
      _showLocNote(context.tr('na.found'));
    } on ApiException catch (e) {
      _showLocNote(e.message, error: true);
    } catch (_) {
      _showLocNote(context.tr('na.notFound'), error: true);
    } finally {
      if (mounted) setState(() => _findingShort = false);
    }
  }

  Future<void> _useSaved(Map<String, dynamic> saved) async {
    final app = context.read<AppState>();
    _shortAddress.text = '${saved['short_address'] ?? ''}';
    _building.text = '${saved['building_number'] ?? ''}';
    _additional.text = '${saved['additional_number'] ?? ''}';
    _fillAddress(saved, street: '${saved['street'] ?? ''}');
    _showLocNote(context.tr('na.savedUsed'));
    await _saveNational();
    final lat = (saved['lat'] as num?)?.toDouble();
    final lng = (saved['lng'] as num?)?.toDouble();
    if (lat != null && lng != null)
      await app.saveDeliverySpot(lat, lng, confirmed: saved['confirmed'] == true).catchError((_) {});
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

  Future<void> _useLocation() async {
    final app = context.read<AppState>();
    setState(() {
      _locating = true;
      _locNote = null;
    });
    try {
      final spot = await pickDeliverySpot(context);
      if (spot == null || !mounted) return;
      await app.saveDeliverySpot(spot.lat, spot.lng, accuracy: spot.accuracy, confirmed: spot.confirmed).catchError((_) {});
      final place = await app.reverseGeocode(spot.lat, spot.lng);
      if (!mounted) return;
      _fillAddress(place);
      _showLocNote(
        spot.confirmed ? context.tr('loc.saved') : context.tr('loc.savedGps', {'m': '${(spot.accuracy ?? 0).round()}'}),
      );
    } on LocationProblem catch (e) {
      _locationFailed(context.tr(e.key));
    } on ApiException catch (e) {
      _locationFailed(e.message);
    } catch (_) {
      _locationFailed(context.tr('loc.failed'));
    } finally {
      if (mounted) setState(() => _locating = false);
    }
  }

  void _locationFailed(String message) {
    if (!mounted) return;
    setState(() {
      _locError = true;
      _locNote = message;
    });
  }

  Future<void> _saveAddress() async {
    if (!_form.currentState!.validate()) return;
    final app = context.read<AppState>();
    await _run(() async {
      if ([_shortAddress, _building, _additional].any((c) => c.text.trim().isNotEmpty)) await _saveNational();
      await app.saveAddress({
        'billingFirstName': _first.text.trim(),
        'billingLastName': _last.text.trim(),
        'billingEmail': _email.text.trim(),
        'billingCompanyName': _company.text.trim(),
        'billingAddress': _street.text.trim(),
        'billingCountry': 'SA',
        'billingState': _region,
        'billingCity': _city.text.trim(),
        'billingPostcode': _postcode.text.trim(),
        'billingPhoneNumber': normalisePhone(_phone.text),
        'useForShipping': true,
      });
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

  String? _required(String? v) => (v == null || v.trim().isEmpty) ? context.tr('checkout.required') : null;

  @override
  Widget build(BuildContext context) {
    final app = context.watch<AppState>();
    final region = saudiRegions.where((r) => r.code == _region).firstOrNull;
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
              content: Form(
                key: _form,
                child: Column(
                  children: [
                    Row(
                      children: [
                        Expanded(child: _field(_first, 'checkout.first', validator: _required)),
                        const SizedBox(width: 8),
                        Expanded(child: _field(_last, 'checkout.last', validator: _required)),
                      ],
                    ),
                    _field(
                      _email,
                      'checkout.email',
                      keyboard: TextInputType.emailAddress,
                      validator: (v) {
                        if (_required(v) != null) return _required(v);
                        return RegExp(r'^[^@\s]+@[^@\s]+\.[^@\s]+$').hasMatch(v!.trim())
                            ? null
                            : context.tr('checkout.bad.email');
                      },
                    ),
                    _field(_company, 'checkout.company'),
                    Container(
                      margin: const EdgeInsets.only(bottom: 10),
                      padding: const EdgeInsets.all(10),
                      decoration: BoxDecoration(
                        color: const Color(0xFFFFF8E6),
                        border: Border.all(color: Brand.amber),
                        borderRadius: BorderRadius.circular(12),
                      ),
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.stretch,
                        children: [
                          FilledButton.icon(
                            style: FilledButton.styleFrom(backgroundColor: Brand.navy),
                            onPressed: _locating ? null : _useLocation,
                            icon: _locating
                                ? const SizedBox(
                                    width: 16,
                                    height: 16,
                                    child: CircularProgressIndicator(strokeWidth: 2, color: Colors.white),
                                  )
                                : const Icon(Icons.my_location_rounded),
                            label: Text(context.t(_locating ? 'loc.locating' : 'loc.use')),
                          ),
                          if (_saved.isNotEmpty) ...[
                            const SizedBox(height: 8),
                            Text(context.t('na.savedTitle'), style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w600)),
                            const SizedBox(height: 4),
                            Wrap(
                              spacing: 6,
                              runSpacing: 6,
                              children: [
                                for (final saved in _saved)
                                  ActionChip(
                                    avatar: const Icon(Icons.place_rounded, size: 18, color: Brand.navy),
                                    label: Text('${saved['label'] ?? ''}', overflow: TextOverflow.ellipsis),
                                    onPressed: () => _useSaved(saved),
                                  ),
                              ],
                            ),
                          ],
                          if (_locNote != null)
                            Padding(
                              padding: const EdgeInsets.only(top: 6),
                              child: Text(
                                _locNote!,
                                style: TextStyle(fontSize: 13, color: _locError ? Brand.sale : Colors.green.shade800),
                              ),
                            ),
                        ],
                      ),
                    ),
                    _field(_street, 'checkout.street', validator: _required),
                    Padding(
                      padding: const EdgeInsets.only(bottom: 4),
                      child: Align(
                        alignment: AlignmentDirectional.centerStart,
                        child: Text(context.t('na.title'), style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w600)),
                      ),
                    ),
                    Row(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Expanded(
                          child: Padding(
                            padding: const EdgeInsets.only(bottom: 10),
                            child: TextFormField(
                              controller: _shortAddress,
                              textCapitalization: TextCapitalization.characters,
                              maxLength: 8,
                              decoration: InputDecoration(
                                labelText: context.t('na.short'),
                                hintText: 'RRRD2929',
                                counterText: '',
                              ),
                              onFieldSubmitted: (_) => _findShort(),
                            ),
                          ),
                        ),
                        const SizedBox(width: 8),
                        Padding(
                          padding: const EdgeInsets.only(top: 6),
                          child: OutlinedButton(onPressed: _findingShort ? null : _findShort, child: Text(context.t('na.find'))),
                        ),
                      ],
                    ),
                    Row(
                      children: [
                        Expanded(child: _field(_building, 'na.building', keyboard: TextInputType.number)),
                        const SizedBox(width: 8),
                        Expanded(child: _field(_additional, 'na.additional', keyboard: TextInputType.number)),
                      ],
                    ),
                    Padding(
                      padding: const EdgeInsets.only(bottom: 10),
                      child: DropdownButtonFormField<String>(
                        key: ValueKey('region-$_fillTick'),
                        initialValue: _region,
                        isExpanded: true,
                        decoration: InputDecoration(labelText: context.t('checkout.region')),
                        items: saudiRegions
                            .map((r) => DropdownMenuItem(value: r.code, child: Text(r.label(app.locale))))
                            .toList(),
                        onChanged: (v) => setState(() => _region = v),
                        validator: _required,
                      ),
                    ),
                    Autocomplete<String>(
                      key: ValueKey('city-$_fillTick'),
                      optionsBuilder: (value) =>
                          (region?.cities ?? const <String>[]).where((c) => c.toLowerCase().contains(value.text.toLowerCase())),
                      onSelected: (v) => _city.text = v,
                      fieldViewBuilder: (context, controller, focus, onSubmit) {
                        if (controller.text != _city.text && _city.text.isNotEmpty && controller.text.isEmpty) {
                          controller.text = _city.text;
                        }
                        return Padding(
                          padding: const EdgeInsets.only(bottom: 10),
                          child: TextFormField(
                            controller: controller,
                            focusNode: focus,
                            decoration: InputDecoration(labelText: context.t('checkout.city')),
                            onChanged: (v) => _city.text = v,
                            validator: _required,
                          ),
                        );
                      },
                    ),
                    _field(
                      _postcode,
                      'checkout.postcode',
                      keyboard: TextInputType.number,
                      validator: (v) {
                        if (_required(v) != null) return _required(v);
                        return RegExp(r'^\d{5}$').hasMatch(normalisePhone(v!)) ? null : context.tr('checkout.bad.postcode');
                      },
                    ),
                    _field(
                      _phone,
                      'checkout.phone',
                      keyboard: TextInputType.phone,
                      validator: (v) {
                        if (_required(v) != null) return _required(v);
                        return _phonePattern.hasMatch(normalisePhone(v!)) ? null : context.tr('checkout.bad.phone');
                      },
                    ),
                    const SizedBox(height: 6),
                    FilledButton(onPressed: _busy ? null : _saveAddress, child: Text(context.t('checkout.continue'))),
                  ],
                ),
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
                                  ? Icon(Icons.account_balance_wallet_rounded, color: _walletShort ? Brand.grey : Brand.navy)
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

  Widget _field(TextEditingController c, String label, {TextInputType? keyboard, String? Function(String?)? validator}) =>
      Padding(
        padding: const EdgeInsets.only(bottom: 10),
        child: TextFormField(
          controller: c,
          keyboardType: keyboard,
          decoration: InputDecoration(labelText: context.t(label)),
          validator: validator,
        ),
      );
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
          ? ApplePayConfig(merchantId: AppConfig.applePayMerchantId, label: 'HarbourEdge', manual: false, saveCard: false)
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
        Navigator.of(
          context,
        ).pushAndRemoveUntil(MaterialPageRoute(builder: (_) => OrderSuccessScreen(orderId: orderId)), (route) => route.isFirst);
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
                children: [const CircularProgressIndicator(), const SizedBox(height: 16), Text(context.t('pay.verifying'))],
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
