import 'package:flutter/material.dart';
import 'package:intl/intl.dart';
import 'package:provider/provider.dart';

import '../config.dart';
import '../l10n/strings.dart';
import '../models/models.dart';
import '../state/app_state.dart';
import '../theme.dart';
import '../widgets/common.dart';
import '../widgets/whatsapp.dart';

class AccountScreen extends StatelessWidget {
  const AccountScreen({super.key});

  @override
  Widget build(BuildContext context) {
    final app = context.watch<AppState>();
    void push(Widget page) => Navigator.of(context).push(MaterialPageRoute(builder: (_) => page));
    return Scaffold(
      appBar: AppBar(title: Text(context.t('account.title'))),
      body: ListView(padding: const EdgeInsets.all(12), children: [
        Card(
          child: Padding(
            padding: const EdgeInsets.all(16),
            child: app.signedIn && app.customer != null
                ? ListTile(
                    contentPadding: EdgeInsets.zero,
                    leading: const CircleAvatar(backgroundColor: Brand.amberSoft, child: Icon(Icons.person, color: Brand.navy)),
                    title: Text(app.customer!.name, style: const TextStyle(fontWeight: FontWeight.bold)),
                    subtitle: Text(app.customer!.email),
                  )
                : Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
                    Text(context.t('account.guest')),
                    const SizedBox(height: 12),
                    FilledButton(onPressed: () => push(const LoginScreen()), child: Text(context.t('account.login'))),
                    const SizedBox(height: 8),
                    OutlinedButton(onPressed: () => push(const RegisterScreen()), child: Text(context.t('account.register'))),
                  ]),
          ),
        ),
        if (app.signedIn) ...[
          _tile(Icons.receipt_long_outlined, context.t('account.orders'), () => push(const OrdersScreen())),
          _tile(Icons.request_quote_outlined, context.t('account.quotes'), () => push(const QuotesScreen())),
        ],
        _tile(Icons.language, context.t('account.language'), () => app.setLocale(app.locale == 'ar' ? 'en' : 'ar')),
        _tile(Icons.support_agent, context.t('account.contact'), () => showModalBottomSheet(
              context: context,
              builder: (sheet) => SafeArea(
                child: Column(mainAxisSize: MainAxisSize.min, children: [
                  ListTile(
                    leading: const Icon(Icons.chat, color: whatsappGreen),
                    title: Text(context.t('whatsapp.button')),
                    subtitle: Text('+${AppConfig.whatsapp}'),
                    onTap: () {
                      Navigator.of(sheet).pop();
                      openWhatsApp(context, message: context.tr('whatsapp.hello'));
                    },
                  ),
                  ListTile(
                    leading: const Icon(Icons.phone, color: Brand.navy),
                    title: Text(context.t('contact.call')),
                    subtitle: const Text(AppConfig.phone),
                    onTap: () => openExternal(context, Uri(scheme: 'tel', path: AppConfig.phone)),
                  ),
                  ListTile(
                    leading: const Icon(Icons.email_outlined, color: Brand.navy),
                    title: Text(context.t('contact.email')),
                    subtitle: const Text(AppConfig.email),
                    onTap: () => openExternal(context, Uri(scheme: 'mailto', path: AppConfig.email)),
                  ),
                  const ListTile(
                    leading: Icon(Icons.place_outlined, color: Brand.navy),
                    title: Text('Building 7830, Al Usul St, Al Safat, Jubail 35514'),
                  ),
                ]),
              ),
            )),
        if (app.signedIn)
          _tile(Icons.logout, context.t('account.logout'), () => app.logout(), color: Brand.sale),
      ]),
    );
  }

  Widget _tile(IconData icon, String title, VoidCallback onTap, {Color? color}) => Card(
        child: ListTile(
          leading: Icon(icon, color: color ?? Brand.navy),
          title: Text(title, style: TextStyle(color: color)),
          trailing: const Icon(Icons.chevron_right),
          onTap: onTap,
        ),
      );
}

class LoginScreen extends StatefulWidget {
  const LoginScreen({super.key});

  @override
  State<LoginScreen> createState() => _LoginScreenState();
}

class _LoginScreenState extends State<LoginScreen> {
  final _email = TextEditingController();
  final _password = TextEditingController();
  bool _busy = false;

  Future<void> _login() async {
    setState(() => _busy = true);
    try {
      await context.read<AppState>().login(_email.text.trim(), _password.text);
      if (mounted) Navigator.of(context).pop();
    } catch (e) {
      if (mounted) showError(context, e);
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  Future<void> _forgot() async {
    if (_email.text.trim().isEmpty) return;
    try {
      await context.read<AppState>().forgotPassword(_email.text.trim());
    } catch (_) {}
    if (mounted) ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(context.tr('login.reset.sent'))));
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: Text(context.t('account.login'))),
      body: ListView(padding: const EdgeInsets.all(20), children: [
        TextField(
          controller: _email,
          keyboardType: TextInputType.emailAddress,
          decoration: InputDecoration(labelText: context.t('checkout.email')),
        ),
        const SizedBox(height: 12),
        TextField(
          controller: _password,
          obscureText: true,
          decoration: InputDecoration(labelText: context.t('login.password')),
          onSubmitted: (_) => _login(),
        ),
        Align(
          alignment: AlignmentDirectional.centerEnd,
          child: TextButton(onPressed: _forgot, child: Text(context.t('login.forgot'))),
        ),
        FilledButton(onPressed: _busy ? null : _login, child: Text(context.t('account.login'))),
        const SizedBox(height: 12),
        TextButton(
          onPressed: () => Navigator.of(context).pushReplacement(MaterialPageRoute(builder: (_) => const RegisterScreen())),
          child: Text(context.t('login.no.account')),
        ),
      ]),
    );
  }
}

class RegisterScreen extends StatefulWidget {
  const RegisterScreen({super.key});

  @override
  State<RegisterScreen> createState() => _RegisterScreenState();
}

class _RegisterScreenState extends State<RegisterScreen> {
  final _form = GlobalKey<FormState>();
  final _first = TextEditingController();
  final _last = TextEditingController();
  final _email = TextEditingController();
  final _phone = TextEditingController();
  final _password = TextEditingController();
  final _confirm = TextEditingController();
  bool _busy = false;

  Future<void> _register() async {
    if (!_form.currentState!.validate()) return;
    setState(() => _busy = true);
    try {
      await context.read<AppState>().register(
            firstName: _first.text.trim(),
            lastName: _last.text.trim(),
            email: _email.text.trim(),
            phone: _phone.text.trim(),
            password: _password.text,
          );
      if (mounted) Navigator.of(context).pop();
    } catch (e) {
      if (mounted) showError(context, e);
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    String? req(String? v) => (v == null || v.trim().isEmpty) ? context.tr('checkout.required') : null;
    Widget field(TextEditingController c, String label, {bool secret = false, TextInputType? type, String? Function(String?)? v}) =>
        Padding(
          padding: const EdgeInsets.only(bottom: 12),
          child: TextFormField(
            controller: c,
            obscureText: secret,
            keyboardType: type,
            decoration: InputDecoration(labelText: context.t(label)),
            validator: v ?? req,
          ),
        );
    return Scaffold(
      appBar: AppBar(title: Text(context.t('account.register'))),
      body: Form(
        key: _form,
        child: ListView(padding: const EdgeInsets.all(20), children: [
          field(_first, 'checkout.first'),
          field(_last, 'checkout.last'),
          field(_email, 'checkout.email', type: TextInputType.emailAddress),
          field(_phone, 'checkout.phone', type: TextInputType.phone),
          field(_password, 'login.password', secret: true, v: (v) => (v == null || v.length < 8) ? '8+' : null),
          field(_confirm, 'login.confirm', secret: true, v: (v) => v != _password.text ? '≠' : null),
          FilledButton(onPressed: _busy ? null : _register, child: Text(context.t('account.register'))),
        ]),
      ),
    );
  }
}

class OrdersScreen extends StatefulWidget {
  const OrdersScreen({super.key});

  @override
  State<OrdersScreen> createState() => _OrdersScreenState();
}

class _OrdersScreenState extends State<OrdersScreen> {
  late Future<List<OrderSummary>> _future = _load();

  Future<List<OrderSummary>> _load() async => (await context.read<AppState>().orders()).items;

  @override
  Widget build(BuildContext context) {
    final date = DateFormat.yMMMd(context.watch<AppState>().locale);
    return Scaffold(
      appBar: AppBar(title: Text(context.t('account.orders'))),
      body: AsyncView<List<OrderSummary>>(
        future: _future,
        onRetry: () => setState(() => _future = _load()),
        builder: (context, orders) => orders.isEmpty
            ? Center(child: Text(context.t('orders.empty')))
            : ListView.separated(
                padding: const EdgeInsets.all(12),
                itemCount: orders.length,
                separatorBuilder: (_, _) => const SizedBox(height: 8),
                itemBuilder: (_, i) {
                  final o = orders[i];
                  return Card(
                    child: ListTile(
                      onTap: () => Navigator.of(context).push(MaterialPageRoute(builder: (_) => OrderDetailScreen(orderId: o.id))),
                      title: Text('#${o.incrementId}', style: const TextStyle(fontWeight: FontWeight.bold)),
                      subtitle: Text([
                        if (o.createdAt != null) date.format(o.createdAt!),
                        context.t('orderStatus.${o.status}') == 'orderStatus.${o.status}' ? o.status : context.t('orderStatus.${o.status}'),
                      ].join(' · ')),
                      trailing: Row(mainAxisSize: MainAxisSize.min, children: [
                        Text(o.formattedGrandTotal, style: const TextStyle(fontWeight: FontWeight.bold)),
                        const Icon(Icons.chevron_right),
                      ]),
                    ),
                  );
                },
              ),
      ),
    );
  }
}

class OrderDetailScreen extends StatefulWidget {
  const OrderDetailScreen({super.key, required this.orderId});

  final int orderId;

  @override
  State<OrderDetailScreen> createState() => _OrderDetailScreenState();
}

class _OrderDetailScreenState extends State<OrderDetailScreen> {
  late Future<OrderDetail> _future = context.read<AppState>().order(widget.orderId);

  (Color, Color) _badge(String status) => switch (status) {
        'delivered' => (const Color(0xFFDCFCE7), const Color(0xFF15803D)),
        'shipped' => (const Color(0xFFDBEAFE), const Color(0xFF1D4ED8)),
        'confirmed' => (const Color(0xFFE0E7FF), const Color(0xFF4338CA)),
        'canceled' || 'refunded' => (const Color(0xFFFEE2E2), const Color(0xFFB91C1C)),
        _ => (const Color(0xFFFEF3C7), const Color(0xFFB45309)),
      };

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: Text(context.t('orderDetail.title'))),
      body: AsyncView<OrderDetail>(
        future: _future,
        onRetry: () => setState(() => _future = context.read<AppState>().order(widget.orderId)),
        builder: (context, order) {
          final (bg, fg) = _badge(order.status);
          return RefreshIndicator(
            onRefresh: () async {
              final next = context.read<AppState>().order(widget.orderId);
              setState(() => _future = next);
              await next;
            },
            child: ListView(padding: const EdgeInsets.all(14), children: [
              Card(
                child: Padding(
                  padding: const EdgeInsets.all(14),
                  child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                    Row(children: [
                      Text('#${order.incrementId}', style: const TextStyle(fontSize: 18, fontWeight: FontWeight.bold)),
                      const Spacer(),
                      Container(
                        padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                        decoration: BoxDecoration(color: bg, borderRadius: BorderRadius.circular(20)),
                        child: Text(order.statusLabel, style: TextStyle(color: fg, fontWeight: FontWeight.w600)),
                      ),
                    ]),
                    const SizedBox(height: 14),
                    for (final (i, step) in order.steps.indexed)
                      Padding(
                        padding: const EdgeInsets.only(bottom: 12),
                        child: Row(crossAxisAlignment: CrossAxisAlignment.start, children: [
                          CircleAvatar(
                            radius: 14,
                            backgroundColor: step.done ? Brand.navy : const Color(0xFFF4F4F5),
                            child: step.done
                                ? const Icon(Icons.check, size: 16, color: Colors.white)
                                : Text('${i + 1}', style: const TextStyle(fontSize: 12, color: Brand.grey)),
                          ),
                          const SizedBox(width: 12),
                          Expanded(
                            child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                              Text(step.label,
                                  style: TextStyle(fontWeight: FontWeight.w600, color: step.done ? null : Brand.grey)),
                              if (step.date != null) Text(step.date!, style: const TextStyle(fontSize: 12, color: Brand.grey)),
                            ]),
                          ),
                        ]),
                      ),
                    for (final s in order.shipments)
                      Container(
                        width: double.infinity,
                        margin: const EdgeInsets.only(top: 4),
                        padding: const EdgeInsets.all(12),
                        decoration: BoxDecoration(color: const Color(0xFFF8FAFC), borderRadius: BorderRadius.circular(10)),
                        child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                          Text(context.t('orderDetail.shipment'), style: const TextStyle(fontWeight: FontWeight.bold)),
                          if (s.carrier != null) Text('${context.t('orderDetail.carrier')}: ${s.carrier}'),
                          if (s.trackNumber != null)
                            SelectableText('${context.t('orderDetail.tracking')}: ${s.trackNumber}',
                                style: const TextStyle(fontWeight: FontWeight.w600)),
                          if (s.date != null) Text(s.date!, style: const TextStyle(fontSize: 12, color: Brand.grey)),
                        ]),
                      ),
                  ]),
                ),
              ),
              Card(
                child: Padding(
                  padding: const EdgeInsets.all(14),
                  child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                    for (final item in order.items)
                      Padding(
                        padding: const EdgeInsets.only(bottom: 8),
                        child: Row(children: [
                          Expanded(child: Text('${item.qty} × ${item.name}')),
                          Text(item.formattedTotal),
                        ]),
                      ),
                    const Divider(),
                    Row(children: [
                      Text(context.t('cart.total'), style: const TextStyle(fontWeight: FontWeight.bold)),
                      const Spacer(),
                      Text(order.formattedGrandTotal, style: const TextStyle(fontWeight: FontWeight.bold)),
                    ]),
                    if (order.paymentTitle.isNotEmpty) ...[
                      const SizedBox(height: 8),
                      Text('${context.t('orderDetail.payment')}: ${order.paymentTitle}', style: const TextStyle(color: Brand.grey)),
                    ],
                    if (order.shippingTitle.isNotEmpty)
                      Text('${context.t('orderDetail.delivery')}: ${order.shippingTitle}', style: const TextStyle(color: Brand.grey)),
                    if (order.note != null && order.note!.isNotEmpty) ...[
                      const SizedBox(height: 8),
                      Text('${context.t('orderDetail.note')}: ${order.note}'),
                    ],
                  ]),
                ),
              ),
            ]),
          );
        },
      ),
    );
  }
}

class QuotesScreen extends StatefulWidget {
  const QuotesScreen({super.key});

  @override
  State<QuotesScreen> createState() => _QuotesScreenState();
}

class _QuotesScreenState extends State<QuotesScreen> {
  late Future<List<Quote>> _future = context.read<AppState>().quotes();

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: Text(context.t('account.quotes'))),
      body: AsyncView<List<Quote>>(
        future: _future,
        onRetry: () => setState(() => _future = context.read<AppState>().quotes()),
        builder: (context, quotes) => quotes.isEmpty
            ? Center(child: Text(context.t('quotes.empty')))
            : ListView.separated(
                padding: const EdgeInsets.all(12),
                itemCount: quotes.length,
                separatorBuilder: (_, _) => const SizedBox(height: 8),
                itemBuilder: (_, i) {
                  final q = quotes[i];
                  return Card(
                    child: ListTile(
                      title: Text(q.name, style: const TextStyle(fontWeight: FontWeight.bold)),
                      subtitle: Text('${q.number} · ${q.status}'),
                      trailing: Text('SAR ${(q.negotiatedTotal ?? q.total).toStringAsFixed(2)}'),
                    ),
                  );
                },
              ),
      ),
    );
  }
}

class QuoteRequestScreen extends StatefulWidget {
  const QuoteRequestScreen({super.key});

  @override
  State<QuoteRequestScreen> createState() => _QuoteRequestScreenState();
}

class _QuoteRequestScreenState extends State<QuoteRequestScreen> {
  final _name = TextEditingController();
  final _description = TextEditingController();
  bool _busy = false;

  Future<void> _send() async {
    if (_name.text.trim().isEmpty || _description.text.trim().isEmpty) return;
    setState(() => _busy = true);
    try {
      await context.read<AppState>().requestQuote(_name.text.trim(), _description.text.trim());
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(context.tr('quote.sent'))));
      Navigator.of(context).popUntil((r) => r.isFirst);
    } catch (e) {
      if (!mounted) return;
      final forbidden = e.toString().isNotEmpty && (e as dynamic).status == 403;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(forbidden ? context.tr('quote.company') : errorText(context, e))),
      );
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: Text(context.t('product.quote'))),
      body: ListView(padding: const EdgeInsets.all(20), children: [
        TextField(controller: _name, decoration: InputDecoration(labelText: context.t('quote.name'))),
        const SizedBox(height: 12),
        TextField(
          controller: _description,
          maxLines: 5,
          maxLength: 1000,
          decoration: InputDecoration(labelText: context.t('quote.description'), alignLabelWithHint: true),
        ),
        const SizedBox(height: 8),
        FilledButton(onPressed: _busy ? null : _send, child: Text(context.t('quote.send'))),
      ]),
    );
  }
}
