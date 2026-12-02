import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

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
    return Scaffold(
      appBar: AppBar(title: Text(context.t('cart.title'))),
      body: cart == null || cart.isEmpty
          ? Center(
              child: _busy
                  ? const CircularProgressIndicator()
                  : Column(mainAxisSize: MainAxisSize.min, children: [
                      const Icon(Icons.shopping_cart_outlined, size: 64, color: Brand.grey),
                      const SizedBox(height: 12),
                      Text(context.t('cart.empty')),
                      const SizedBox(height: 12),
                      TextButton(
                        onPressed: widget.standalone ? () => Navigator.of(context).popUntil((r) => r.isFirst) : widget.onShop,
                        child: Text(context.t('cart.shop')),
                      ),
                    ]),
            )
          : Stack(children: [
              ListView(padding: const EdgeInsets.all(12), children: [
                ...cart.items.map((item) => _CartLine(item: item, busy: _busy, run: _run)),
                const SizedBox(height: 8),
                CartTotals(cart),
                const SizedBox(height: 16),
                FilledButton(
                  onPressed: _busy
                      ? null
                      : () => Navigator.of(context).push(MaterialPageRoute(builder: (_) => const CheckoutScreen())),
                  child: Text(context.t('cart.checkout')),
                ),
                const SizedBox(height: 10),
                OutlinedButton.icon(
                  onPressed: _busy ? null : () => _requestQuote(context),
                  icon: const Icon(Icons.request_quote_outlined),
                  label: Text(context.t('cart.quote')),
                ),
              ]),
              if (_busy) const LinearProgressIndicator(),
            ]),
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
    return Card(
      child: Padding(
        padding: const EdgeInsets.all(10),
        child: Row(children: [
          SizedBox(width: 72, height: 72, child: NetImage(item.imageUrl)),
          const SizedBox(width: 12),
          Expanded(
            child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
              Text(item.name, maxLines: 2, overflow: TextOverflow.ellipsis, style: const TextStyle(fontWeight: FontWeight.w600)),
              const SizedBox(height: 4),
              Text(item.formattedPrice, style: const TextStyle(color: Brand.grey)),
              if (context.watch<AppState>().savings?.items[item.id] case final saving?)
                Padding(
                  padding: const EdgeInsets.only(top: 4),
                  child: Wrap(spacing: 8, runSpacing: 4, crossAxisAlignment: WrapCrossAlignment.center, children: [
                    Text(saving.formattedRegularPrice,
                        style: const TextStyle(color: Brand.grey, decoration: TextDecoration.lineThrough)),
                    Container(
                      padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 2),
                      decoration: BoxDecoration(color: const Color(0xFFDCFCE7), borderRadius: BorderRadius.circular(20)),
                      child: Text(
                        context
                            .t('cart.itemSaving')
                            .replaceAll('{amount}', saving.formattedSaving)
                            .replaceAll('{percent}', '${saving.percent}'),
                        style: const TextStyle(color: Color(0xFF15803D), fontWeight: FontWeight.w600, fontSize: 12),
                      ),
                    ),
                  ]),
                ),
              Row(children: [
                IconButton(
                  onPressed: busy
                      ? null
                      : () => run(() =>
                          item.quantity > 1 ? app.updateItem(item.id, item.quantity - 1) : app.removeItem(item.id)),
                  icon: const Icon(Icons.remove_circle_outline),
                ),
                Text('${item.quantity}', style: const TextStyle(fontWeight: FontWeight.bold)),
                IconButton(
                  onPressed: busy ? null : () => run(() => app.updateItem(item.id, item.quantity + 1)),
                  icon: const Icon(Icons.add_circle_outline),
                ),
                const Spacer(),
                Text(item.formattedTotal, style: const TextStyle(fontWeight: FontWeight.bold)),
              ]),
            ]),
          ),
          IconButton(
            onPressed: busy ? null : () => run(() => app.removeItem(item.id)),
            icon: const Icon(Icons.delete_outline, color: Brand.sale),
          ),
        ]),
      ),
    );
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
    return Card(
      child: Padding(
        padding: const EdgeInsets.all(14),
        child: Column(children: [
          row(context.t('cart.subtotal'), cart.formattedSubtotal),
          if (cart.formattedShipping.isNotEmpty) row(context.t('cart.shipping'), cart.formattedShipping),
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
