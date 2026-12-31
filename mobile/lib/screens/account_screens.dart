import 'dart:async';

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
import 'address_book.dart';
import 'catalog_screens.dart' show shellTab;

class AccountScreen extends StatelessWidget {
  const AccountScreen({super.key});

  void _contactSheet(BuildContext context) => showModalBottomSheet(
    context: context,
    builder: (sheet) => SafeArea(
      child: Column(
        mainAxisSize: MainAxisSize.min,
        children: [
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
        ],
      ),
    ),
  );

  @override
  Widget build(BuildContext context) {
    final app = context.watch<AppState>();
    void push(Widget page) => Navigator.of(context).push(MaterialPageRoute(builder: (_) => page));
    final signedIn = app.signedIn && app.customer != null;
    final name = signedIn ? app.customer!.name : '';
    final initials = name.trim().isEmpty
        ? '?'
        : name.trim().split(RegExp(r'\s+')).take(2).map((w) => w.characters.first.toUpperCase()).join();

    void needsSignIn(Widget page) => push(signedIn ? page : const LoginScreen());

    return Scaffold(
      backgroundColor: Brand.surface,
      body: CustomScrollView(
        slivers: [
          SliverToBoxAdapter(
            child: Container(
              decoration: const BoxDecoration(
                color: Brand.amber,
                borderRadius: BorderRadius.vertical(bottom: Radius.circular(28)),
              ),
              padding: EdgeInsets.fromLTRB(18, MediaQuery.paddingOf(context).top + 16, 18, 22),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Row(
                    children: [
                      Text(
                        context.t('account.title'),
                        style: const TextStyle(fontSize: 24, fontWeight: FontWeight.w900),
                      ),
                      const Spacer(),
                      _Pill(
                        icon: Icons.translate_rounded,
                        label: app.locale == 'ar' ? 'English' : 'العربية',
                        onTap: () => app.setLocale(app.locale == 'ar' ? 'en' : 'ar'),
                      ),
                    ],
                  ),
                  const SizedBox(height: 18),
                  if (signedIn)
                    Row(
                      children: [
                        CircleAvatar(
                          radius: 30,
                          backgroundColor: Brand.navy,
                          child: Text(
                            initials,
                            style: const TextStyle(color: Colors.white, fontSize: 20, fontWeight: FontWeight.w900),
                          ),
                        ),
                        const SizedBox(width: 14),
                        Expanded(
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Text(
                                context.t('account.hello', {'name': app.customer!.firstName}),
                                style: const TextStyle(fontSize: 20, fontWeight: FontWeight.w900),
                              ),
                              const SizedBox(height: 2),
                              Text(app.customer!.email, style: const TextStyle(color: Brand.navySoft)),
                            ],
                          ),
                        ),
                      ],
                    )
                  else ...[
                    Text(
                      context.t('account.welcome'),
                      style: const TextStyle(fontSize: 20, fontWeight: FontWeight.w900),
                    ),
                    const SizedBox(height: 4),
                    Text(context.t('account.guest'), style: const TextStyle(color: Brand.navySoft)),
                    const SizedBox(height: 14),
                    Row(
                      children: [
                        Expanded(
                          child: FilledButton(
                            style: FilledButton.styleFrom(minimumSize: const Size.fromHeight(48)),
                            onPressed: () => push(const LoginScreen()),
                            child: Text(context.t('account.login')),
                          ),
                        ),
                        const SizedBox(width: 10),
                        Expanded(
                          child: FilledButton(
                            style: FilledButton.styleFrom(
                              minimumSize: const Size.fromHeight(48),
                              backgroundColor: Colors.white,
                              foregroundColor: Brand.navy,
                            ),
                            onPressed: () => push(const RegisterScreen()),
                            child: Text(context.t('account.register')),
                          ),
                        ),
                      ],
                    ),
                  ],
                ],
              ),
            ),
          ),
          SliverPadding(
            padding: const EdgeInsets.fromLTRB(16, 16, 16, 0),
            sliver: SliverGrid.count(
              crossAxisCount: 4,
              mainAxisSpacing: 10,
              crossAxisSpacing: 10,
              childAspectRatio: 0.82,
              children: [
                _QuickTile(
                  Icons.receipt_long_rounded,
                  context.t('account.orders'),
                  () => needsSignIn(const OrdersScreen()),
                ),
                _QuickTile(
                  Icons.request_quote_rounded,
                  context.t('account.quotes'),
                  () => needsSignIn(const QuotesScreen()),
                ),
                _QuickTile(
                  Icons.favorite_rounded,
                  context.t('nav.saved'),
                  () => shellTab.value = 2,
                  badge: app.favourites.isEmpty ? null : '${app.favourites.length}',
                ),
                _QuickTile(
                  Icons.account_balance_wallet_rounded,
                  context.t('wallet.title'),
                  () => needsSignIn(const WalletScreen()),
                ),
              ],
            ),
          ),
          SliverToBoxAdapter(
            child: Padding(
              padding: const EdgeInsets.fromLTRB(16, 14, 16, 0),
              child: Material(
                color: Colors.white,
                shape: RoundedRectangleBorder(
                  borderRadius: BorderRadius.circular(18),
                  side: const BorderSide(color: Brand.line),
                ),
                child: ListTile(
                  shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(18)),
                  leading: const Icon(Icons.location_on_rounded, color: Brand.navy),
                  title: Text(context.t('ab.myAddresses'), style: const TextStyle(fontWeight: FontWeight.w700)),
                  subtitle: Text(context.t('ab.myAddressesSub')),
                  trailing: const Icon(Icons.chevron_right_rounded),
                  onTap: () => Navigator.of(context).push(MaterialPageRoute(builder: (_) => const AddressBookScreen())),
                ),
              ),
            ),
          ),
          SliverToBoxAdapter(
            child: Padding(
              padding: const EdgeInsets.fromLTRB(16, 14, 16, 0),
              child: Material(
                color: whatsappGreen,
                borderRadius: BorderRadius.circular(18),
                child: InkWell(
                  borderRadius: BorderRadius.circular(18),
                  onTap: () => openWhatsApp(context, message: context.tr('whatsapp.hello')),
                  child: Padding(
                    padding: const EdgeInsets.all(16),
                    child: Row(
                      children: [
                        const Icon(Icons.chat_rounded, color: Colors.white, size: 28),
                        const SizedBox(width: 12),
                        Expanded(
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Text(
                                context.t('account.helpTitle'),
                                style: const TextStyle(color: Colors.white, fontWeight: FontWeight.w900, fontSize: 16),
                              ),
                              Text(
                                context.t('account.helpText'),
                                style: const TextStyle(color: Color(0xE6FFFFFF), fontSize: 12.5),
                              ),
                            ],
                          ),
                        ),
                        const Icon(Icons.chevron_right_rounded, color: Colors.white),
                      ],
                    ),
                  ),
                ),
              ),
            ),
          ),
          SliverToBoxAdapter(
            child: _Section(
              title: context.t('account.settings'),
              children: [
                _Row(
                  Icons.translate_rounded,
                  context.t('account.languageLabel'),
                  () => app.setLocale(app.locale == 'ar' ? 'en' : 'ar'),
                  value: app.locale == 'ar' ? 'العربية' : 'English',
                ),
                _Row(Icons.support_agent_rounded, context.t('account.contact'), () => _contactSheet(context)),
                _Row(
                  Icons.local_shipping_rounded,
                  context.t('account.delivery'),
                  () => _contactSheet(context),
                  value: context.t('trust.delivery'),
                ),
              ],
            ),
          ),
          if (signedIn)
            SliverToBoxAdapter(
              child: _Section(
                children: [
                  _Row(Icons.logout_rounded, context.t('account.logout'), () => app.logout(), color: Brand.sale),
                ],
              ),
            ),
          const SliverToBoxAdapter(child: SizedBox(height: 110)),
        ],
      ),
    );
  }
}

class _Pill extends StatelessWidget {
  const _Pill({required this.icon, required this.label, required this.onTap});

  final IconData icon;
  final String label;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) => Material(
    color: Colors.white.withValues(alpha: 0.6),
    borderRadius: BorderRadius.circular(20),
    child: InkWell(
      borderRadius: BorderRadius.circular(20),
      onTap: onTap,
      child: Padding(
        padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 7),
        child: Row(
          mainAxisSize: MainAxisSize.min,
          children: [
            Icon(icon, size: 16, color: Brand.navy),
            const SizedBox(width: 6),
            Text(label, style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 13)),
          ],
        ),
      ),
    ),
  );
}

class _QuickTile extends StatelessWidget {
  const _QuickTile(this.icon, this.label, this.onTap, {this.badge});

  final IconData icon;
  final String label;
  final VoidCallback onTap;
  final String? badge;

  @override
  Widget build(BuildContext context) => Material(
    color: Colors.white,
    borderRadius: BorderRadius.circular(18),
    child: InkWell(
      borderRadius: BorderRadius.circular(18),
      onTap: onTap,
      child: Column(
        mainAxisAlignment: MainAxisAlignment.center,
        children: [
          Badge(
            isLabelVisible: badge != null,
            label: Text(badge ?? ''),
            backgroundColor: Brand.sale,
            child: Container(
              padding: const EdgeInsets.all(10),
              decoration: BoxDecoration(color: Brand.amberSoft, borderRadius: BorderRadius.circular(14)),
              child: Icon(icon, color: Brand.navy),
            ),
          ),
          const SizedBox(height: 8),
          Text(
            label,
            textAlign: TextAlign.center,
            maxLines: 2,
            overflow: TextOverflow.ellipsis,
            style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w700, height: 1.15),
          ),
        ],
      ),
    ),
  );
}

class _Section extends StatelessWidget {
  const _Section({this.title, required this.children});

  final String? title;
  final List<Widget> children;

  @override
  Widget build(BuildContext context) => Padding(
    padding: const EdgeInsets.fromLTRB(16, 18, 16, 0),
    child: Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        if (title != null)
          Padding(
            padding: const EdgeInsetsDirectional.only(start: 4, bottom: 8),
            child: Text(
              title!,
              style: const TextStyle(color: Brand.grey, fontWeight: FontWeight.w800, fontSize: 13),
            ),
          ),
        Container(
          decoration: BoxDecoration(color: Colors.white, borderRadius: BorderRadius.circular(18)),
          clipBehavior: Clip.antiAlias,
          child: Column(
            children: [
              for (var i = 0; i < children.length; i++) ...[
                if (i > 0) const Divider(indent: 56, height: 1),
                children[i],
              ],
            ],
          ),
        ),
      ],
    ),
  );
}

class _Row extends StatelessWidget {
  const _Row(this.icon, this.title, this.onTap, {this.value, this.color});

  final IconData icon;
  final String title;
  final VoidCallback onTap;
  final String? value;
  final Color? color;

  @override
  Widget build(BuildContext context) => ListTile(
    onTap: onTap,
    leading: Icon(icon, color: color ?? Brand.navy),
    title: Text(
      title,
      style: TextStyle(fontWeight: FontWeight.w700, color: color),
    ),
    trailing: Row(
      mainAxisSize: MainAxisSize.min,
      children: [
        if (value != null) Text(value!, style: const TextStyle(color: Brand.grey, fontSize: 13)),
        const Icon(Icons.chevron_right_rounded, color: Brand.grey),
      ],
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
      body: ListView(
        padding: const EdgeInsets.all(20),
        children: [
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
            onPressed: () =>
                Navigator.of(context).pushReplacement(MaterialPageRoute(builder: (_) => const RegisterScreen())),
            child: Text(context.t('login.no.account')),
          ),
        ],
      ),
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
  final _code = TextEditingController();
  bool _busy = false;

  /// Whether a one-time code is needed, and how it is sent.
  bool _otp = false;
  String _otpChannel = 'sms';
  bool _sending = false;
  bool _sent = false;
  int _wait = 0;
  String? _otpNote;
  bool _otpError = false;
  Timer? _timer;

  @override
  void initState() {
    super.initState();
    context.read<AppState>().otpSettings().then((s) {
      if (mounted) {
        setState(() {
          _otp = s.enabled;
          _otpChannel = s.channel;
        });
      }
    });
  }

  @override
  void dispose() {
    _timer?.cancel();
    for (final c in [_first, _last, _email, _phone, _password, _confirm, _code]) {
      c.dispose();
    }
    super.dispose();
  }

  Future<void> _sendCode() async {
    setState(() => _sending = true);
    try {
      final note = await context.read<AppState>().sendOtp(phone: _phone.text.trim(), email: _email.text.trim());
      if (!mounted) return;
      _timer?.cancel();
      setState(() {
        _sent = true;
        _otpError = false;
        _otpNote = note;
        _wait = 60;
      });
      _timer = Timer.periodic(const Duration(seconds: 1), (t) {
        if (!mounted) return t.cancel();
        setState(() => _wait = _wait > 0 ? _wait - 1 : 0);
        if (_wait == 0) t.cancel();
      });
    } catch (e) {
      if (mounted) {
        setState(() {
          _otpError = true;
          _otpNote = '$e';
        });
      }
    } finally {
      if (mounted) setState(() => _sending = false);
    }
  }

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
        otpCode: _otp ? _code.text.trim() : null,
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
    Widget field(
      TextEditingController c,
      String label, {
      bool secret = false,
      TextInputType? type,
      String? Function(String?)? v,
    }) => Padding(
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
        child: ListView(
          padding: const EdgeInsets.all(20),
          children: [
            field(_first, 'checkout.first'),
            field(_last, 'checkout.last'),
            field(_email, 'checkout.email', type: TextInputType.emailAddress),
            field(_phone, 'checkout.phone', type: TextInputType.phone),
            field(_password, 'login.password', secret: true, v: (v) => (v == null || v.length < 8) ? '8+' : null),
            field(_confirm, 'login.confirm', secret: true, v: (v) => v != _password.text ? '≠' : null),
            if (_otp) ...[
              Row(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Expanded(
                    child: TextFormField(
                      controller: _code,
                      keyboardType: TextInputType.number,
                      maxLength: 6,
                      autofillHints: const [AutofillHints.oneTimeCode],
                      decoration: InputDecoration(labelText: context.t('otp.code'), counterText: ''),
                      validator: (v) => (v == null || v.trim().length != 6) ? context.tr('otp.codeNeeded') : null,
                    ),
                  ),
                  const SizedBox(width: 10),
                  Padding(
                    padding: const EdgeInsets.only(top: 6),
                    child: OutlinedButton(
                      style: OutlinedButton.styleFrom(minimumSize: const Size(0, 48)),
                      onPressed: _sending || _wait > 0 ? null : _sendCode,
                      child: Text(
                        _wait > 0
                            ? context.tr('otp.resendIn', {'s': '$_wait'})
                            : context.tr(_sent ? 'otp.resend' : 'otp.send'),
                      ),
                    ),
                  ),
                ],
              ),
              Padding(
                padding: const EdgeInsets.only(top: 6, bottom: 14),
                child: Text(
                  _otpNote ?? context.tr(_otpChannel == 'email' ? 'otp.helpEmail' : 'otp.helpSms'),
                  style: TextStyle(
                    fontSize: 13,
                    color: _otpError ? Brand.sale : (_otpNote != null ? Colors.green.shade700 : Brand.grey),
                  ),
                ),
              ),
            ],
            FilledButton(onPressed: _busy ? null : _register, child: Text(context.t('account.register'))),
          ],
        ),
      ),
    );
  }
}

class OrdersScreen extends StatefulWidget {
  const OrdersScreen({super.key});

  @override
  State<OrdersScreen> createState() => _OrdersScreenState();
}

class _OrdersScreenState extends State<OrdersScreen> with LiveRefresh {
  @override
  void onLiveRefresh() => swapWhenLoaded<List<OrderSummary>>(this, _load(), (f) => _future = f);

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
                      onTap: () => Navigator.of(
                        context,
                      ).push(MaterialPageRoute(builder: (_) => OrderDetailScreen(orderId: o.id))),
                      title: Text('#${o.incrementId}', style: const TextStyle(fontWeight: FontWeight.bold)),
                      subtitle: Text(
                        [
                          if (o.createdAt != null) date.format(o.createdAt!),
                          context.t('orderStatus.${o.status}') == 'orderStatus.${o.status}'
                              ? o.status
                              : context.t('orderStatus.${o.status}'),
                        ].join(' · '),
                      ),
                      trailing: Row(
                        mainAxisSize: MainAxisSize.min,
                        children: [
                          Text(o.formattedGrandTotal, style: const TextStyle(fontWeight: FontWeight.bold)),
                          const Icon(Icons.chevron_right),
                        ],
                      ),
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

class _OrderDetailScreenState extends State<OrderDetailScreen> with LiveRefresh {
  late Future<OrderDetail> _future = context.read<AppState>().order(widget.orderId);

  /// Checks the order status every 30 seconds while this screen is open.
  Timer? _poll;

  @override
  void initState() {
    super.initState();
    _poll = Timer.periodic(const Duration(seconds: 30), (_) => onLiveRefresh());
  }

  @override
  void dispose() {
    _poll?.cancel();
    super.dispose();
  }

  @override
  void onLiveRefresh() =>
      swapWhenLoaded<OrderDetail>(this, context.read<AppState>().order(widget.orderId), (f) => _future = f);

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
            child: ListView(
              padding: const EdgeInsets.all(14),
              children: [
                Card(
                  child: Padding(
                    padding: const EdgeInsets.all(14),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Row(
                          children: [
                            Text(
                              '#${order.incrementId}',
                              style: const TextStyle(fontSize: 18, fontWeight: FontWeight.bold),
                            ),
                            const Spacer(),
                            Container(
                              padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                              decoration: BoxDecoration(color: bg, borderRadius: BorderRadius.circular(20)),
                              child: Text(
                                order.statusLabel,
                                style: TextStyle(color: fg, fontWeight: FontWeight.w600),
                              ),
                            ),
                          ],
                        ),
                        const SizedBox(height: 14),
                        for (final (i, step) in order.steps.indexed)
                          Padding(
                            padding: const EdgeInsets.only(bottom: 12),
                            child: Row(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                CircleAvatar(
                                  radius: 14,
                                  backgroundColor: step.done ? Brand.navy : const Color(0xFFF4F4F5),
                                  child: step.done
                                      ? const Icon(Icons.check, size: 16, color: Colors.white)
                                      : Text('${i + 1}', style: const TextStyle(fontSize: 12, color: Brand.grey)),
                                ),
                                const SizedBox(width: 12),
                                Expanded(
                                  child: Column(
                                    crossAxisAlignment: CrossAxisAlignment.start,
                                    children: [
                                      Text(
                                        step.label,
                                        style: TextStyle(
                                          fontWeight: FontWeight.w600,
                                          color: step.done ? null : Brand.grey,
                                        ),
                                      ),
                                      if (step.date != null)
                                        Text(step.date!, style: const TextStyle(fontSize: 12, color: Brand.grey)),
                                    ],
                                  ),
                                ),
                              ],
                            ),
                          ),
                        for (final s in order.shipments)
                          Container(
                            width: double.infinity,
                            margin: const EdgeInsets.only(top: 4),
                            padding: const EdgeInsets.all(12),
                            decoration: BoxDecoration(
                              color: const Color(0xFFF8FAFC),
                              borderRadius: BorderRadius.circular(10),
                            ),
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                Text(
                                  context.t('orderDetail.shipment'),
                                  style: const TextStyle(fontWeight: FontWeight.bold),
                                ),
                                if (s.carrier != null) Text('${context.t('orderDetail.carrier')}: ${s.carrier}'),
                                if (s.trackNumber != null)
                                  SelectableText(
                                    '${context.t('orderDetail.tracking')}: ${s.trackNumber}',
                                    style: const TextStyle(fontWeight: FontWeight.w600),
                                  ),
                                if (s.date != null)
                                  Text(s.date!, style: const TextStyle(fontSize: 12, color: Brand.grey)),
                              ],
                            ),
                          ),
                      ],
                    ),
                  ),
                ),
                Card(
                  child: Padding(
                    padding: const EdgeInsets.all(14),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        for (final item in order.items)
                          Padding(
                            padding: const EdgeInsets.only(bottom: 8),
                            child: Row(
                              children: [
                                Expanded(child: Text('${item.qty} × ${item.name}')),
                                Text(item.formattedTotal),
                              ],
                            ),
                          ),
                        const Divider(),
                        Row(
                          children: [
                            Text(context.t('cart.total'), style: const TextStyle(fontWeight: FontWeight.bold)),
                            const Spacer(),
                            Text(order.formattedGrandTotal, style: const TextStyle(fontWeight: FontWeight.bold)),
                          ],
                        ),
                        if (order.paymentTitle.isNotEmpty) ...[
                          const SizedBox(height: 8),
                          Text(
                            '${context.t('orderDetail.payment')}: ${order.paymentTitle}',
                            style: const TextStyle(color: Brand.grey),
                          ),
                        ],
                        if (order.shippingTitle.isNotEmpty)
                          Text(
                            '${context.t('orderDetail.delivery')}: ${order.shippingTitle}',
                            style: const TextStyle(color: Brand.grey),
                          ),
                        if (order.note != null && order.note!.isNotEmpty) ...[
                          const SizedBox(height: 8),
                          Text('${context.t('orderDetail.note')}: ${order.note}'),
                        ],
                      ],
                    ),
                  ),
                ),
              ],
            ),
          );
        },
      ),
    );
  }
}

class WalletScreen extends StatefulWidget {
  const WalletScreen({super.key});

  @override
  State<WalletScreen> createState() => _WalletScreenState();
}

class _WalletScreenState extends State<WalletScreen> with LiveRefresh {
  late Future<WalletInfo> _future = context.read<AppState>().wallet();

  @override
  void onLiveRefresh() => swapWhenLoaded<WalletInfo>(this, context.read<AppState>().wallet(), (f) => _future = f);

  @override
  Widget build(BuildContext context) => Scaffold(
    backgroundColor: Brand.surface,
    appBar: AppBar(title: Text(context.t('wallet.title'))),
    body: AsyncView<WalletInfo>(
      future: _future,
      onRetry: () => setState(() => _future = context.read<AppState>().wallet()),
      builder: (context, wallet) {
        return RefreshIndicator(
          onRefresh: () async => onLiveRefresh(),
          child: ListView(
            padding: const EdgeInsets.all(16),
            children: [
              Container(
                padding: const EdgeInsets.all(22),
                decoration: BoxDecoration(
                  gradient: const LinearGradient(colors: [Brand.navy, Color(0xFF2B2F3F)]),
                  borderRadius: BorderRadius.circular(24),
                ),
                child: Row(
                  children: [
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(context.t('wallet.balance'), style: const TextStyle(color: Color(0xCCFFFFFF))),
                          const SizedBox(height: 6),
                          Text(
                            wallet.formattedBalance,
                            style: const TextStyle(color: Brand.amber, fontSize: 32, fontWeight: FontWeight.w900),
                          ),
                          const SizedBox(height: 4),
                          Text(
                            context.t('wallet.subtitle'),
                            style: const TextStyle(color: Color(0xB3FFFFFF), fontSize: 12.5),
                          ),
                        ],
                      ),
                    ),
                    const CircleAvatar(
                      radius: 28,
                      backgroundColor: Brand.amber,
                      child: Icon(Icons.account_balance_wallet_rounded, color: Brand.navy, size: 28),
                    ),
                  ],
                ),
              ),
              if (wallet.paymentEnabled) ...[
                const SizedBox(height: 12),
                Container(
                  padding: const EdgeInsets.all(14),
                  decoration: BoxDecoration(color: Colors.white, borderRadius: BorderRadius.circular(16)),
                  child: Row(
                    children: [
                      const Icon(Icons.info_outline_rounded, color: Brand.navy),
                      const SizedBox(width: 10),
                      Expanded(child: Text(context.t('wallet.how'), style: const TextStyle(fontSize: 13))),
                    ],
                  ),
                ),
              ],
              const SizedBox(height: 20),
              Text(context.t('wallet.history'), style: const TextStyle(fontSize: 18, fontWeight: FontWeight.w900)),
              const SizedBox(height: 8),
              if (wallet.entries.isEmpty)
                Padding(
                  padding: const EdgeInsets.symmetric(vertical: 28),
                  child: Column(
                    children: [
                      Text(
                        context.t('wallet.empty'),
                        textAlign: TextAlign.center,
                        style: const TextStyle(color: Brand.navySoft),
                      ),
                      const SizedBox(height: 14),
                      FilledButton(
                        onPressed: () {
                          Navigator.of(context).popUntil((r) => r.isFirst);
                          shellTab.value = 0;
                        },
                        child: Text(context.t('wallet.shop')),
                      ),
                    ],
                  ),
                )
              else
                Material(
                  color: Colors.white,
                  borderRadius: BorderRadius.circular(18),
                  clipBehavior: Clip.antiAlias,
                  child: Column(
                    children: [
                      for (final (i, e) in wallet.entries.indexed) ...[
                        if (i > 0) const Divider(height: 1, indent: 64),
                        ListTile(
                          leading: CircleAvatar(
                            backgroundColor: e.isCredit ? const Color(0xFFDCFCE7) : const Color(0xFFF4F4F5),
                            child: Icon(
                              e.isCredit ? Icons.south_west_rounded : Icons.north_east_rounded,
                              color: e.isCredit ? const Color(0xFF15803D) : Brand.navy,
                              size: 20,
                            ),
                          ),
                          title: Text(e.label, style: const TextStyle(fontWeight: FontWeight.w700)),
                          subtitle: Text(
                            [e.reason, e.date].where((v) => v.isNotEmpty).join(' · '),
                            maxLines: 2,
                            overflow: TextOverflow.ellipsis,
                          ),
                          trailing: Text(
                            e.formattedAmount,
                            style: TextStyle(
                              fontWeight: FontWeight.w900,
                              color: e.isCredit ? const Color(0xFF15803D) : Brand.navy,
                            ),
                          ),
                        ),
                      ],
                    ],
                  ),
                ),
            ],
          ),
        );
      },
    ),
  );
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
      ScaffoldMessenger.of(
        context,
      ).showSnackBar(SnackBar(content: Text(forbidden ? context.tr('quote.company') : errorText(context, e))));
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: Text(context.t('product.quote'))),
      body: ListView(
        padding: const EdgeInsets.all(20),
        children: [
          TextField(
            controller: _name,
            decoration: InputDecoration(labelText: context.t('quote.name')),
          ),
          const SizedBox(height: 12),
          TextField(
            controller: _description,
            maxLines: 5,
            maxLength: 1000,
            decoration: InputDecoration(labelText: context.t('quote.description'), alignLabelWithHint: true),
          ),
          const SizedBox(height: 8),
          FilledButton(onPressed: _busy ? null : _send, child: Text(context.t('quote.send'))),
        ],
      ),
    );
  }
}
