import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:provider/provider.dart';

import '../api/api_client.dart';
import '../l10n/strings.dart';
import '../models/models.dart';
import '../state/app_state.dart';
import '../theme.dart';
import '../widgets/common.dart';
import 'account_screens.dart';
import 'checkout_screen.dart';

class CartScreen extends StatefulWidget {
  const CartScreen({super.key, this.standalone = false, this.onShop});

  /// Opened from a product page (has a back button) rather than the bottom bar.
  final bool standalone;
  final VoidCallback? onShop;

  @override
  State<CartScreen> createState() => _CartScreenState();
}

class _CartScreenState extends State<CartScreen> {
  bool _busy = false;

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) => _run(() => context.read<AppState>().loadCart()));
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

  @override
  Widget build(BuildContext context) {
    final app = context.watch<AppState>();
    final cart = app.cart;
    final empty = cart == null || cart.isEmpty;
    return Scaffold(
      backgroundColor: Brand.surface,
      appBar: AppBar(
        title: Text(context.t('cart.title')),
        bottom: _busy ? const PreferredSize(preferredSize: Size.fromHeight(2), child: LinearProgressIndicator(minHeight: 2)) : null,
      ),
      body: empty
          ? (_busy
              ? const Center(child: CircularProgressIndicator())
              : EmptyState(
                  icon: Icons.shopping_bag_rounded,
                  title: context.t('cart.empty'),
                  subtitle: context.t('cart.empty.sub'),
                  action: context.t('cart.shop'),
                  onAction: widget.standalone ? () => Navigator.of(context).popUntil((r) => r.isFirst) : widget.onShop,
                ))
          : RefreshIndicator(
              onRefresh: () => _run(() => app.loadCart()),
              child: ListView(padding: const EdgeInsets.fromLTRB(16, 12, 16, 24), children: [
                Padding(
                  padding: const EdgeInsets.only(bottom: 10, left: 4, right: 4),
                  child: Row(children: [
                    Text(context.t('cart.items', {'n': '${cart.itemsQty}'}),
                        style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 16)),
                    const Spacer(),
                    Text(context.t('cart.swipe'), style: const TextStyle(color: Brand.grey, fontSize: 12)),
                  ]),
                ),
                ...cart.items.map((item) => _CartLine(item: item, busy: _busy, run: _run)),
                const SizedBox(height: 6),
                TextButton.icon(
                  onPressed: widget.standalone ? () => Navigator.of(context).popUntil((r) => r.isFirst) : widget.onShop,
                  icon: const Icon(Icons.add_rounded),
                  label: Text(context.t('cart.addMore')),
                ),
                const SizedBox(height: 6),
                CouponBox(run: _run),
                const SizedBox(height: 12),
                CartTotals(cart),
                const SizedBox(height: 14),
                InkWell(
                  borderRadius: BorderRadius.circular(16),
                  onTap: _busy ? null : () => _requestQuote(context),
                  child: Container(
                    padding: const EdgeInsets.all(14),
                    decoration: BoxDecoration(
                      color: Brand.amberSoft,
                      border: Border.all(color: Brand.amber, width: 1.4),
                      borderRadius: BorderRadius.circular(16),
                    ),
                    child: Row(children: [
                      const Icon(Icons.request_quote_rounded),
                      const SizedBox(width: 12),
                      Expanded(
                        child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                          Text(context.t('cart.quote'), style: const TextStyle(fontWeight: FontWeight.w800)),
                          Text(context.t('cart.quote.sub'), style: const TextStyle(color: Brand.grey, fontSize: 12.5)),
                        ]),
                      ),
                      const Icon(Icons.chevron_right_rounded),
                    ]),
                  ),
                ),
                const SizedBox(height: 14),
                Row(mainAxisAlignment: MainAxisAlignment.center, children: [
                  const Icon(Icons.lock_rounded, size: 15, color: Brand.grey),
                  const SizedBox(width: 6),
                  Text(context.t('cart.secure'), style: const TextStyle(color: Brand.grey, fontSize: 12.5)),
                ]),
              ]),
            ),
      bottomNavigationBar: empty
          ? null
          : Container(
              decoration: const BoxDecoration(color: Colors.white, boxShadow: [BoxShadow(color: Color(0x1A000000), blurRadius: 16)]),
              padding: EdgeInsets.fromLTRB(16, 12, 16, 12 + (widget.standalone ? MediaQuery.paddingOf(context).bottom : 0)),
              child: FilledButton(
                style: FilledButton.styleFrom(backgroundColor: Brand.amber, foregroundColor: Brand.navy),
                onPressed: _busy
                    ? null
                    : () => Navigator.of(context).push(MaterialPageRoute(builder: (_) => const CheckoutScreen())),
                child: Row(children: [
                  Text(context.t('cart.checkout'), style: const TextStyle(fontWeight: FontWeight.w900, fontSize: 16)),
                  const Spacer(),
                  Text(cart.formattedGrandTotal, style: const TextStyle(fontWeight: FontWeight.w900, fontSize: 16)),
                  const SizedBox(width: 4),
                  const Icon(Icons.arrow_forward_rounded, size: 20),
                ]),
              ),
            ),
    );
  }

  Future<void> _requestQuote(BuildContext context) async {
    final app = context.read<AppState>();
    if (!app.signedIn) {
      await Navigator.of(context).push(MaterialPageRoute(builder: (_) => const LoginScreen()));
      if (!mounted || !app.signedIn) return;
    }
    if (!context.mounted) return;
    Navigator.of(context).push(MaterialPageRoute(builder: (_) => const QuoteRequestScreen()));
  }
}

class _CartLine extends StatelessWidget {
  const _CartLine({required this.item, required this.busy, required this.run});

  final CartItem item;
  final bool busy;
  final Future<void> Function(Future<void> Function()) run;

  @override
  Widget build(BuildContext context) {
    final app = context.read<AppState>();
    final saving = context.watch<AppState>().savings?.items[item.id];
    return Padding(
      padding: const EdgeInsets.only(bottom: 10),
      child: Dismissible(
        key: ValueKey('cart-${item.id}'),
        direction: busy ? DismissDirection.none : DismissDirection.endToStart,
        background: Container(
          alignment: AlignmentDirectional.centerEnd,
          padding: const EdgeInsets.symmetric(horizontal: 24),
          decoration: BoxDecoration(color: Brand.sale, borderRadius: BorderRadius.circular(18)),
          child: const Icon(Icons.delete_rounded, color: Colors.white),
        ),
        onDismissed: (_) {
          HapticFeedback.mediumImpact();
          run(() => app.removeItem(item.id));
        },
        child: Container(
          padding: const EdgeInsets.all(12),
          decoration: BoxDecoration(color: Colors.white, borderRadius: BorderRadius.circular(18), border: Border.all(color: Brand.line)),
          child: Row(crossAxisAlignment: CrossAxisAlignment.start, children: [
            Container(
              width: 82,
              height: 82,
              padding: const EdgeInsets.all(6),
              decoration: BoxDecoration(color: const Color(0xFFF7F8FA), borderRadius: BorderRadius.circular(14)),
              child: NetImage(item.imageUrl),
            ),
            const SizedBox(width: 12),
            Expanded(
              child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                Text(item.name,
                    maxLines: 2, overflow: TextOverflow.ellipsis, style: const TextStyle(fontWeight: FontWeight.w700, height: 1.25)),
                const SizedBox(height: 4),
                Wrap(spacing: 8, crossAxisAlignment: WrapCrossAlignment.center, children: [
                  Text(item.formattedPrice, style: const TextStyle(color: Brand.grey, fontSize: 13)),
                  if (saving != null)
                    Text(saving.formattedRegularPrice,
                        style: const TextStyle(color: Brand.grey, fontSize: 12, decoration: TextDecoration.lineThrough)),
                ]),
                if (saving != null)
                  Container(
                    margin: const EdgeInsets.only(top: 4),
                    padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 2),
                    decoration: BoxDecoration(color: Brand.greenSoft, borderRadius: BorderRadius.circular(20)),
                    child: Text(
                      context.t('cart.itemSaving', {'amount': saving.formattedSaving, 'percent': '${saving.percent}'}),
                      style: const TextStyle(color: Brand.green, fontWeight: FontWeight.w700, fontSize: 11.5),
                    ),
                  ),
                const SizedBox(height: 8),
                Row(children: [
                  Text(item.formattedTotal, style: const TextStyle(fontWeight: FontWeight.w900, fontSize: 15)),
                  const Spacer(),
                  Container(
                    decoration: BoxDecoration(color: Brand.surface, borderRadius: BorderRadius.circular(22)),
                    child: Row(mainAxisSize: MainAxisSize.min, children: [
                      _StepBtn(
                        icon: item.quantity > 1 ? Icons.remove_rounded : Icons.delete_outline_rounded,
                        color: item.quantity > 1 ? Brand.navy : Brand.sale,
                        onTap: busy
                            ? null
                            : () => run(() =>
                                item.quantity > 1 ? app.updateItem(item.id, item.quantity - 1) : app.removeItem(item.id)),
                      ),
                      SizedBox(
                        width: 26,
                        child: Text('${item.quantity}',
                            textAlign: TextAlign.center, style: const TextStyle(fontWeight: FontWeight.w900, fontSize: 15)),
                      ),
                      _StepBtn(
                        icon: Icons.add_rounded,
                        color: Brand.navy,
                        onTap: busy ? null : () => run(() => app.updateItem(item.id, item.quantity + 1)),
                      ),
                    ]),
                  ),
                ]),
              ]),
            ),
          ]),
        ),
      ),
    );
  }
}

class _StepBtn extends StatelessWidget {
  const _StepBtn({required this.icon, required this.color, required this.onTap});

  final IconData icon;
  final Color color;
  final VoidCallback? onTap;

  @override
  Widget build(BuildContext context) => InkWell(
        customBorder: const CircleBorder(),
        onTap: onTap == null
            ? null
            : () {
                HapticFeedback.selectionClick();
                onTap!();
              },
        child: Padding(padding: const EdgeInsets.all(8), child: Icon(icon, size: 20, color: color)),
      );
}

/// Whether a formatted amount such as "SAR 12.50" is more than zero.
bool _hasAmount(String formatted) => RegExp(r'[1-9]').hasMatch(formatted);

/// Coupon code box: apply a code, or show the applied one with a remove button.
class CouponBox extends StatefulWidget {
  const CouponBox({super.key, required this.run});

  final Future<void> Function(Future<void> Function()) run;

  @override
  State<CouponBox> createState() => _CouponBoxState();
}

class _CouponBoxState extends State<CouponBox> {
  final _code = TextEditingController();

  @override
  void dispose() {
    _code.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final app = context.watch<AppState>();
    final applied = app.cart?.couponCode;
    return Container(
      padding: const EdgeInsets.all(12),
      decoration: BoxDecoration(color: Colors.white, borderRadius: BorderRadius.circular(18), border: Border.all(color: Brand.line)),
      child: applied != null && applied.isNotEmpty
          ? Row(children: [
              const Icon(Icons.local_offer_rounded, color: Brand.green),
              const SizedBox(width: 10),
              Expanded(
                child: Text(context.t('coupon.applied', {'code': applied}),
                    style: const TextStyle(fontWeight: FontWeight.w800, color: Brand.green)),
              ),
              TextButton(onPressed: () => widget.run(app.removeCoupon), child: Text(context.t('coupon.remove'))),
            ])
          : Row(children: [
              Expanded(
                child: TextField(
                  controller: _code,
                  textCapitalization: TextCapitalization.characters,
                  textInputAction: TextInputAction.done,
                  onSubmitted: (_) => _apply(app),
                  decoration: InputDecoration(
                    hintText: context.t('coupon.hint'),
                    prefixIcon: const Icon(Icons.confirmation_number_outlined),
                    isDense: true,
                  ),
                ),
              ),
              const SizedBox(width: 10),
              FilledButton(
                style: FilledButton.styleFrom(minimumSize: const Size(0, 48), padding: const EdgeInsets.symmetric(horizontal: 18)),
                onPressed: () => _apply(app),
                child: Text(context.t('coupon.apply')),
              ),
            ]),
    );
  }

  Future<void> _apply(AppState app) async {
    final code = _code.text.trim();
    if (code.isEmpty) return;
    FocusScope.of(context).unfocus();
    final invalid = context.tr('coupon.invalid');
    await widget.run(() async {
      await app.applyCoupon(code);
      if (app.cart?.couponCode == null || app.cart!.couponCode!.isEmpty) {
        throw ApiException(invalid, status: 422);
      }
    });
    if (app.cart?.couponCode != null) _code.clear();
  }
}

class CartTotals extends StatelessWidget {
  const CartTotals(this.cart, {super.key});

  final Cart cart;

  @override
  Widget build(BuildContext context) {
    Widget row(String label, String value, {bool bold = false}) => Padding(
          padding: const EdgeInsets.symmetric(vertical: 4),
          child: Row(children: [
            Text(label, style: TextStyle(fontWeight: bold ? FontWeight.bold : FontWeight.normal, fontSize: bold ? 17 : 14)),
            const Spacer(),
            Text(value, style: TextStyle(fontWeight: bold ? FontWeight.bold : FontWeight.w500, fontSize: bold ? 17 : 14)),
          ]),
        );
    return Container(
      decoration: BoxDecoration(color: Colors.white, borderRadius: BorderRadius.circular(18), border: Border.all(color: Brand.line)),
      child: Padding(
        padding: const EdgeInsets.all(16),
        child: Column(children: [
          row(context.t('cart.subtotal'), cart.formattedSubtotal),
          if (cart.formattedShipping.isNotEmpty) row(context.t('cart.shipping'), cart.formattedShipping),
          if (_hasAmount(cart.formattedDiscount))
            row(
              cart.couponCode == null ? context.t('cart.discount') : context.t('coupon.discount', {'code': cart.couponCode!}),
              '- ${cart.formattedDiscount.replaceFirst('-', '')}',
            ),
          row(context.t('cart.vat'), cart.formattedTax),
          const Divider(),
          row(context.t('cart.total'), cart.formattedGrandTotal, bold: true),
          if (context.watch<AppState>().savings case final savings? when savings.total > 0)
            Container(
              margin: const EdgeInsets.only(top: 8),
              padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 8),
              decoration: BoxDecoration(color: const Color(0xFFF0FDF4), borderRadius: BorderRadius.circular(8)),
              child: Row(children: [
                Text(context.t('cart.youSave'),
                    style: const TextStyle(color: Color(0xFF15803D), fontWeight: FontWeight.bold)),
                const Spacer(),
                Text(savings.formattedTotal,
                    style: const TextStyle(color: Color(0xFF15803D), fontWeight: FontWeight.bold)),
              ]),
            ),
        ]),
      ),
    );
  }
}
