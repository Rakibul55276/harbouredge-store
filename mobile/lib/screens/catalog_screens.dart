import 'dart:async';

import 'package:cached_network_image/cached_network_image.dart';
import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:provider/provider.dart';

import '../l10n/strings.dart';
import '../models/models.dart';
import '../state/app_state.dart';
import '../theme.dart';
import '../widgets/common.dart';
import '../widgets/whatsapp.dart';
import 'account_screens.dart';
import 'cart_screen.dart';

/// Lets any screen switch the bottom-bar tab (0 home, 1 categories, 2 saved, 3 cart, 4 account).
final shellTab = ValueNotifier<int>(0);

/// Material icon for each HarbourEdge category (by name, so it survives id changes).
IconData categoryIcon(String name) {
  final n = name.toLowerCase();
  if (n.contains('foot') || n.contains('قدم')) return Icons.hiking_rounded;
  if (n.contains('cloth') ||
      n.contains('ملابس') ||
      n.contains('uniform') ||
      n.contains('work') ||
      n.contains('coverall') ||
      n.contains('shirt') ||
      n.contains('عمل') ||
      n.contains('زي'))
    return Icons.checkroom_rounded;
  if (n.contains('eye') || n.contains('عين')) return Icons.visibility_rounded;
  if (n.contains('head') || n.contains('رأس')) return Icons.construction_rounded;
  if (n.contains('hand') || n.contains('يد')) return Icons.back_hand_rounded;
  if (n.contains('hearing') || n.contains('سمع')) return Icons.hearing_rounded;
  if (n.contains('respir') || n.contains('تنفس')) return Icons.masks_rounded;
  if (n.contains('fall') || n.contains('سقوط')) return Icons.height_rounded;
  if (n.contains('visib') || n.contains('رؤية')) return Icons.traffic_rounded;
  if (n.contains('weld') || n.contains('لحام')) return Icons.local_fire_department_rounded;
  if (n.contains('first') || n.contains('إسعاف')) return Icons.medical_services_rounded;
  if (n.contains('fire') || n.contains('حريق')) return Icons.fire_extinguisher_rounded;
  return Icons.shield_rounded;
}

void openProduct(BuildContext context, Product p) => Navigator.of(context).push(
  MaterialPageRoute(
    builder: (_) => ProductScreen(productId: p.id, title: p.name, preview: p),
  ),
);

void openProducts(BuildContext context, {String? title, int? categoryId, String? query, bool saleOnly = false}) =>
    Navigator.of(context).push(
      MaterialPageRoute(
        builder: (_) => ProductListScreen(title: title, categoryId: categoryId, query: query, saleOnly: saleOnly),
      ),
    );

void openSearch(BuildContext context) => Navigator.of(context).push(
  PageRouteBuilder(
    pageBuilder: (_, _, _) => const SearchScreen(),
    transitionsBuilder: (_, a, _, c) => FadeTransition(opacity: a, child: c),
  ),
);

/// Opens the cart: the cart tab from the main tabs, or a cart page from a pushed screen.
void openCart(BuildContext context) {
  final nav = Navigator.of(context);
  if (nav.canPop()) {
    nav.push(MaterialPageRoute(builder: (_) => const CartScreen(standalone: true)));
  } else {
    shellTab.value = 3;
  }
}

/// Rounded search pill; opens the search screen when tapped.
class SearchPill extends StatelessWidget {
  const SearchPill({super.key});

  @override
  Widget build(BuildContext context) {
    return Material(
      color: Colors.white,
      borderRadius: BorderRadius.circular(16),
      elevation: 0,
      child: InkWell(
        borderRadius: BorderRadius.circular(16),
        onTap: () => openSearch(context),
        child: Container(
          height: 52,
          padding: const EdgeInsets.symmetric(horizontal: 16),
          decoration: BoxDecoration(borderRadius: BorderRadius.circular(16), boxShadow: Brand.shadow),
          child: Row(
            children: [
              const Icon(Icons.search_rounded, color: Brand.navy),
              const SizedBox(width: 10),
              Expanded(
                child: Text(context.t('search.hint'), style: const TextStyle(color: Brand.grey, fontSize: 15)),
              ),
              Container(width: 1, height: 22, color: Brand.line),
              const SizedBox(width: 10),
              const Icon(Icons.tune_rounded, color: Brand.navy, size: 20),
            ],
          ),
        ),
      ),
    );
  }
}

// ======================================================================= HOME

class HomeData {
  HomeData(this.categories, this.featured, this.latest, [this.suggested = const []]);

  final List<Category> categories;
  final List<Product> featured;
  final List<Product> latest;

  /// "Suggested for you", from what the customer bought, opened and searched for.
  final List<Product> suggested;

  List<Product> get deals => {
    for (final p in [...featured, ...latest])
      if (p.onSale) p.id: p,
  }.values.toList();
}

class HomeScreen extends StatefulWidget {
  const HomeScreen({super.key});

  @override
  State<HomeScreen> createState() => _HomeScreenState();
}

class _HomeScreenState extends State<HomeScreen> with LiveRefresh {
  @override
  void onLiveRefresh() => swapWhenLoaded<HomeData>(this, _load(), (f) => _future = f);

  late Future<HomeData> _future;
  String? _locale;

  @override
  void didChangeDependencies() {
    super.didChangeDependencies();
    final locale = context.watch<AppState>().locale;
    if (locale != _locale) {
      _locale = locale;
      _future = _load();
    }
  }

  Future<HomeData> _load() async {
    final app = context.read<AppState>();
    final suggested = app.suggestions().catchError((_) => <Product>[]);
    final results = await Future.wait([app.categories(), app.products(featured: true), app.products()]);
    return HomeData(
      results[0] as List<Category>,
      (results[1] as dynamic).items as List<Product>,
      (results[2] as dynamic).items as List<Product>,
      await suggested,
    );
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: Colors.white,
      body: RefreshIndicator(
        color: Brand.navy,
        onRefresh: () async {
          final f = _load();
          setState(() => _future = f);
          await f.catchError((_) => HomeData([], [], []));
        },
        child: CustomScrollView(
          slivers: [
            const _HomeHeader(),
            SliverToBoxAdapter(
              child: AsyncView<HomeData>(
                future: _future,
                loading: const _HomeSkeleton(),
                onRetry: () => setState(() => _future = _load()),
                builder: (context, data) => _HomeBody(data),
              ),
            ),
          ],
        ),
      ),
    );
  }
}

class _HomeHeader extends StatelessWidget {
  const _HomeHeader();

  @override
  Widget build(BuildContext context) {
    final app = context.watch<AppState>();
    final hour = DateTime.now().hour;
    final greet = context.t(hour < 12 ? 'home.morning' : (hour < 18 ? 'home.afternoon' : 'home.evening'));
    final name = app.customer?.firstName ?? '';
    return SliverAppBar(
      pinned: true,
      floating: false,
      expandedHeight: 178,
      collapsedHeight: 76,
      toolbarHeight: 76,
      backgroundColor: Brand.amber,
      surfaceTintColor: Brand.amber,
      automaticallyImplyLeading: false,
      systemOverlayStyle: SystemUiOverlayStyle.dark,
      shape: const RoundedRectangleBorder(borderRadius: BorderRadius.vertical(bottom: Radius.circular(26))),
      flexibleSpace: LayoutBuilder(
        builder: (context, box) {
          final t = ((box.maxHeight - 76 - MediaQuery.paddingOf(context).top) / (178 - 76)).clamp(0.0, 1.0);
          return ClipRRect(
            borderRadius: const BorderRadius.vertical(bottom: Radius.circular(26)),
            child: Stack(
              children: [
                PositionedDirectional(
                  end: -40,
                  top: -30,
                  child: Container(
                    width: 170,
                    height: 170,
                    decoration: BoxDecoration(color: Colors.white.withValues(alpha: 0.18), shape: BoxShape.circle),
                  ),
                ),
                SafeArea(
                  bottom: false,
                  child: Padding(
                    padding: const EdgeInsets.fromLTRB(16, 8, 8, 12),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        if (t > 0.05)
                          Opacity(
                            opacity: t,
                            child: SizedBox(
                              height: 102 * t,
                              child: ClipRect(
                                child: Column(
                                  crossAxisAlignment: CrossAxisAlignment.start,
                                  children: [
                                    Row(
                                      children: [
                                        const Icon(Icons.location_on_rounded, size: 18, color: Brand.navy),
                                        const SizedBox(width: 4),
                                        Flexible(
                                          child: Text(
                                            context.t('home.deliverTo'),
                                            overflow: TextOverflow.ellipsis,
                                            style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 13),
                                          ),
                                        ),
                                        const Spacer(),
                                        _HeaderIcon(
                                          icon: Icons.translate_rounded,
                                          onTap: () => app.setLocale(app.locale == 'ar' ? 'en' : 'ar'),
                                        ),
                                        const SizedBox(width: 6),
                                        _HeaderIcon(
                                          icon: Icons.chat_rounded,
                                          onTap: () => openWhatsApp(context, message: context.tr('whatsapp.hello')),
                                        ),
                                      ],
                                    ),
                                    const SizedBox(height: 8),
                                    Text(
                                      name.isEmpty ? greet : '$greet, $name',
                                      style: const TextStyle(fontSize: 14, fontWeight: FontWeight.w600),
                                    ),
                                    Text(
                                      context.t('home.headline'),
                                      maxLines: 1,
                                      overflow: TextOverflow.ellipsis,
                                      style: const TextStyle(fontSize: 23, fontWeight: FontWeight.w900, height: 1.2),
                                    ),
                                  ],
                                ),
                              ),
                            ),
                          ),
                        const Spacer(),
                        const Padding(padding: EdgeInsetsDirectional.only(end: 8), child: SearchPill()),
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

class _HeaderIcon extends StatelessWidget {
  const _HeaderIcon({required this.icon, required this.onTap});

  final IconData icon;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) => Material(
    color: Colors.white.withValues(alpha: 0.55),
    shape: const CircleBorder(),
    child: InkWell(
      customBorder: const CircleBorder(),
      onTap: onTap,
      child: Padding(
        padding: const EdgeInsets.all(8),
        child: Icon(icon, size: 20, color: Brand.navy),
      ),
    ),
  );
}

class _HomeBody extends StatelessWidget {
  const _HomeBody(this.data);

  final HomeData data;

  @override
  Widget build(BuildContext context) {
    final deals = data.deals;
    final featured = data.featured.isNotEmpty ? data.featured : data.latest;
    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        const SizedBox(height: 16),
        const PromoCarousel(),
        if (data.categories.isNotEmpty) ...[
          SectionHeader(context.t('home.categories'), onSeeAll: () => shellTab.value = 1),
          _CategoryStrip(data.categories),
        ],
        if (data.suggested.isNotEmpty) ...[
          SectionHeader(context.t('home.suggested'), subtitle: context.t('home.suggested.sub')),
          _ProductRail(data.suggested),
        ],
        if (deals.isNotEmpty) ...[
          SectionHeader(
            context.t('home.deals'),
            subtitle: context.t('home.deals.sub'),
            badge: _soonestDealTimer(context, deals),
            onSeeAll: () => openProducts(context, title: context.tr('home.deals'), saleOnly: true),
          ),
          _ProductRail(deals, autoScroll: true),
        ],
        if (featured.isNotEmpty) ...[
          SectionHeader(context.t('home.featured'), onSeeAll: () => openProducts(context, title: context.tr('home.featured'))),
          _ProductRail(featured),
        ],
        const _TrustStrip(),
        if (data.latest.isNotEmpty) ...[
          SectionHeader(context.t('home.explore'), onSeeAll: () => openProducts(context, title: context.tr('home.explore'))),
          ProductGrid(products: data.latest.take(10).toList(), shrinkWrap: true, onTap: (p) => openProduct(context, p)),
          Padding(
            padding: const EdgeInsets.fromLTRB(16, 0, 16, 8),
            child: OutlinedButton(
              onPressed: () => openProducts(context, title: context.tr('home.explore')),
              child: Text(context.t('home.viewAll')),
            ),
          ),
        ],
        const _QuoteBanner(),
        const SizedBox(height: 90),
      ],
    );
  }
}

/// Countdown to the first of [deals] to end, or null when none has a dated end.
Widget? _soonestDealTimer(BuildContext context, List<Product> deals) {
  final app = context.watch<AppState>();
  DateTime? soonest;
  for (final p in deals) {
    final ends = app.extraFor(p.id)?.dealEndsAt;
    if (ends != null && ends.isAfter(DateTime.now()) && (soonest == null || ends.isBefore(soonest))) soonest = ends;
  }
  return soonest == null ? null : DealCountdown(soonest);
}

/// Auto-scrolling promotional banners.
class PromoCarousel extends StatefulWidget {
  const PromoCarousel({super.key});

  @override
  State<PromoCarousel> createState() => _PromoCarouselState();
}

class _PromoCarouselState extends State<PromoCarousel> with LiveRefresh {
  final _controller = PageController(viewportFraction: 0.9);
  int _page = 0;
  int _count = 3;
  Timer? _timer;
  List<HomeBanner> _photos = const [];
  String? _locale;

  @override
  void initState() {
    super.initState();
    _timer = Timer.periodic(const Duration(seconds: 5), (_) {
      if (!_controller.hasClients || _count < 2) return;
      _controller.animateToPage((_page + 1) % _count, duration: const Duration(milliseconds: 450), curve: Curves.easeOutCubic);
    });
  }

  @override
  void didChangeDependencies() {
    super.didChangeDependencies();
    final locale = context.select<AppState, String>((a) => a.locale);
    if (locale != _locale) {
      _locale = locale;
      onLiveRefresh();
    }
  }

  @override
  void onLiveRefresh() {
    context
        .read<AppState>()
        .homeBanners()
        .then((b) {
          if (mounted) setState(() => _photos = b);
        })
        .catchError((_) {});
  }

  @override
  void dispose() {
    _timer?.cancel();
    _controller.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final photoBanners = [
      for (final b in _photos)
        Material(
          borderRadius: BorderRadius.circular(22),
          clipBehavior: Clip.antiAlias,
          color: const Color(0xFFE6EAF0),
          child: InkWell(
            onTap: () => openProducts(context, title: b.title.isEmpty ? context.tr('home.explore') : b.title),
            child: Stack(
              fit: StackFit.expand,
              children: [
                NetImage(b.imageUrl, fit: BoxFit.cover),
                if (b.title.isNotEmpty)
                  const DecoratedBox(
                    decoration: BoxDecoration(
                      gradient: LinearGradient(
                        begin: Alignment.topCenter,
                        end: Alignment.bottomCenter,
                        colors: [Color(0x00000000), Color(0x00000000), Color(0x99000000)],
                      ),
                    ),
                  ),
                if (b.title.isNotEmpty)
                  PositionedDirectional(
                    start: 16,
                    end: 16,
                    bottom: 12,
                    child: Text(
                      b.title,
                      maxLines: 2,
                      overflow: TextOverflow.ellipsis,
                      style: const TextStyle(color: Colors.white, fontSize: 17, fontWeight: FontWeight.w900),
                    ),
                  ),
              ],
            ),
          ),
        ),
    ];
    final banners = photoBanners.isNotEmpty
        ? photoBanners
        : [
            _Promo(
              colors: const [Color(0xFF14161F), Color(0xFF3A3F52)],
              icon: Icons.verified_user_rounded,
              title: context.t('promo1.title'),
              text: context.t('promo1.text'),
              cta: context.t('promo1.cta'),
              onTap: () => openProducts(context, title: context.tr('home.explore')),
              dark: true,
            ),
            _Promo(
              colors: const [Color(0xFFFF6B35), Color(0xFFFF9F1C)],
              icon: Icons.local_offer_rounded,
              title: context.t('promo2.title'),
              text: context.t('promo2.text'),
              cta: context.t('promo2.cta'),
              onTap: () => openProducts(context, title: context.tr('home.deals'), saleOnly: true),
              dark: true,
            ),
            _Promo(
              colors: const [Color(0xFF0E9F6E), Color(0xFF34D399)],
              icon: Icons.request_quote_rounded,
              title: context.t('promo3.title'),
              text: context.t('promo3.text'),
              cta: context.t('promo3.cta'),
              onTap: () => openWhatsApp(context, message: context.tr('whatsapp.bulk')),
              dark: true,
            ),
          ];
    _count = banners.length;
    return Column(
      children: [
        SizedBox(
          height: photoBanners.isNotEmpty ? (MediaQuery.sizeOf(context).width * 0.9 - 10) * 9 / 21 : 150,
          child: PageView.builder(
            controller: _controller,
            itemCount: banners.length,
            onPageChanged: (i) => setState(() => _page = i),
            itemBuilder: (_, i) => Padding(padding: const EdgeInsets.symmetric(horizontal: 5), child: banners[i]),
          ),
        ),
        const SizedBox(height: 10),
        Row(
          mainAxisAlignment: MainAxisAlignment.center,
          children: List.generate(
            banners.length,
            (i) => AnimatedContainer(
              duration: const Duration(milliseconds: 250),
              margin: const EdgeInsets.symmetric(horizontal: 3),
              width: i == _page ? 22 : 7,
              height: 7,
              decoration: BoxDecoration(color: i == _page ? Brand.navy : Brand.line, borderRadius: BorderRadius.circular(4)),
            ),
          ),
        ),
      ],
    );
  }
}

class _Promo extends StatelessWidget {
  const _Promo({
    required this.colors,
    required this.icon,
    required this.title,
    required this.text,
    required this.cta,
    required this.onTap,
    this.dark = false,
  });

  final List<Color> colors;
  final IconData icon;
  final String title;
  final String text;
  final String cta;
  final VoidCallback onTap;
  final bool dark;

  @override
  Widget build(BuildContext context) {
    final fg = dark ? Colors.white : Brand.navy;
    return Material(
      borderRadius: BorderRadius.circular(22),
      clipBehavior: Clip.antiAlias,
      child: InkWell(
        onTap: onTap,
        child: Ink(
          decoration: BoxDecoration(
            gradient: LinearGradient(colors: colors, begin: Alignment.topLeft, end: Alignment.bottomRight),
          ),
          child: Stack(
            children: [
              PositionedDirectional(
                end: -18,
                bottom: -22,
                child: Icon(icon, size: 140, color: Colors.white.withValues(alpha: 0.16)),
              ),
              Padding(
                padding: const EdgeInsets.all(18),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      title,
                      maxLines: 2,
                      style: TextStyle(color: fg, fontSize: 20, fontWeight: FontWeight.w900, height: 1.15),
                    ),
                    const SizedBox(height: 6),
                    SizedBox(
                      width: 230,
                      child: Text(
                        text,
                        maxLines: 2,
                        overflow: TextOverflow.ellipsis,
                        style: TextStyle(color: fg.withValues(alpha: 0.85), fontSize: 13, height: 1.3),
                      ),
                    ),
                    const Spacer(),
                    Container(
                      padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 7),
                      decoration: BoxDecoration(color: Brand.amber, borderRadius: BorderRadius.circular(20)),
                      child: Text(
                        cta,
                        style: const TextStyle(color: Brand.navy, fontWeight: FontWeight.w800, fontSize: 13),
                      ),
                    ),
                  ],
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}

class _CategoryStrip extends StatelessWidget {
  const _CategoryStrip(this.categories);

  final List<Category> categories;

  @override
  Widget build(BuildContext context) {
    return SizedBox(
      height: 112,
      child: ListView.separated(
        scrollDirection: Axis.horizontal,
        padding: const EdgeInsets.symmetric(horizontal: 16),
        itemCount: categories.length,
        separatorBuilder: (_, _) => const SizedBox(width: 14),
        itemBuilder: (_, i) {
          final c = categories[i];
          return InkWell(
            borderRadius: BorderRadius.circular(16),
            onTap: () => openProducts(context, title: c.name, categoryId: c.id),
            child: SizedBox(
              width: 76,
              child: Column(
                children: [
                  Container(
                    width: 68,
                    height: 68,
                    clipBehavior: Clip.antiAlias,
                    decoration: BoxDecoration(
                      color: Brand.tileColors[i % Brand.tileColors.length],
                      borderRadius: BorderRadius.circular(22),
                    ),
                    child: CategoryThumb(c, iconSize: 32),
                  ),
                  const SizedBox(height: 7),
                  Text(
                    c.name,
                    maxLines: 2,
                    textAlign: TextAlign.center,
                    overflow: TextOverflow.ellipsis,
                    style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w600, height: 1.15),
                  ),
                ],
              ),
            ),
          );
        },
      ),
    );
  }
}

/// Horizontal product list. With [autoScroll] it moves on by one card every few seconds,
/// returns to the start after the last card, and holds still while the customer touches it,
/// while the screen is hidden, or when the device asks for reduced motion.
class _ProductRail extends StatefulWidget {
  const _ProductRail(this.products, {this.autoScroll = false});

  final List<Product> products;
  final bool autoScroll;

  @override
  State<_ProductRail> createState() => _ProductRailState();
}

class _ProductRailState extends State<_ProductRail> {
  static const _cardWidth = 168.0;
  static const _gap = 12.0;
  static const _interval = Duration(seconds: 3);
  static const _resumeAfter = Duration(seconds: 6);

  final _controller = ScrollController();
  Timer? _timer;
  DateTime _pausedUntil = DateTime.fromMillisecondsSinceEpoch(0);

  @override
  void initState() {
    super.initState();
    if (widget.autoScroll) _timer = Timer.periodic(_interval, (_) => _advance());
  }

  @override
  void dispose() {
    _timer?.cancel();
    _controller.dispose();
    super.dispose();
  }

  void _pause() => _pausedUntil = DateTime.now().add(_resumeAfter);

  void _advance() {
    if (!mounted || !_controller.hasClients || widget.products.length < 2) return;
    if (DateTime.now().isBefore(_pausedUntil)) return;
    if (MediaQuery.of(context).disableAnimations || !TickerMode.valuesOf(context).enabled) return;
    final position = _controller.position;
    if (position.isScrollingNotifier.value || position.maxScrollExtent <= 0) return;
    final atEnd = position.pixels >= position.maxScrollExtent - 1;
    final target = atEnd ? 0.0 : (position.pixels + _cardWidth + _gap).clamp(0.0, position.maxScrollExtent);
    _controller.animateTo(
      target,
      duration: Duration(milliseconds: atEnd ? 900 : 600),
      curve: Curves.easeInOutCubic,
    );
  }

  @override
  Widget build(BuildContext context) {
    requestExtras(context, widget.products);
    return Listener(
      onPointerDown: (_) => _pause(),
      onPointerUp: (_) => _pause(),
      child: SizedBox(
        height: 290,
        child: ListView.separated(
          controller: _controller,
          scrollDirection: Axis.horizontal,
          padding: const EdgeInsets.symmetric(horizontal: 16),
          itemCount: widget.products.length,
          separatorBuilder: (_, _) => const SizedBox(width: _gap),
          itemBuilder: (_, i) =>
              ProductCard(widget.products[i], width: _cardWidth, onTap: () => openProduct(context, widget.products[i])),
        ),
      ),
    );
  }
}

class _TrustStrip extends StatelessWidget {
  const _TrustStrip();

  @override
  Widget build(BuildContext context) {
    Widget item(IconData icon, String title, String sub) => Expanded(
      child: Column(
        children: [
          Icon(icon, color: Brand.navy, size: 26),
          const SizedBox(height: 6),
          Text(
            title,
            textAlign: TextAlign.center,
            style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 12.5),
          ),
          Text(
            sub,
            textAlign: TextAlign.center,
            style: const TextStyle(color: Brand.grey, fontSize: 11),
          ),
        ],
      ),
    );
    return Container(
      margin: const EdgeInsets.fromLTRB(16, 22, 16, 0),
      padding: const EdgeInsets.symmetric(vertical: 16, horizontal: 8),
      decoration: BoxDecoration(color: Brand.amberSoft, borderRadius: BorderRadius.circular(20)),
      child: Row(
        children: [
          item(Icons.local_shipping_rounded, context.t('trust.delivery'), context.t('trust.delivery.sub')),
          item(Icons.verified_rounded, context.t('trust.certified'), context.t('trust.certified.sub')),
          item(Icons.lock_rounded, context.t('trust.secure'), context.t('trust.secure.sub')),
        ],
      ),
    );
  }
}

class _QuoteBanner extends StatelessWidget {
  const _QuoteBanner();

  @override
  Widget build(BuildContext context) {
    return Container(
      margin: const EdgeInsets.fromLTRB(16, 20, 16, 0),
      padding: const EdgeInsets.all(18),
      decoration: BoxDecoration(color: Brand.navy, borderRadius: BorderRadius.circular(22)),
      child: Row(
        children: [
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  context.t('quoteBanner.title'),
                  style: const TextStyle(color: Colors.white, fontSize: 17, fontWeight: FontWeight.w900),
                ),
                const SizedBox(height: 4),
                Text(context.t('quoteBanner.text'), style: const TextStyle(color: Color(0xFFCBD5E1), fontSize: 13, height: 1.3)),
              ],
            ),
          ),
          const SizedBox(width: 12),
          FilledButton(
            style: FilledButton.styleFrom(
              backgroundColor: Brand.amber,
              foregroundColor: Brand.navy,
              minimumSize: const Size(0, 44),
              padding: const EdgeInsets.symmetric(horizontal: 16),
            ),
            onPressed: () => openWhatsApp(context, message: context.tr('whatsapp.bulk')),
            child: Text(context.t('quoteBanner.cta')),
          ),
        ],
      ),
    );
  }
}

class _HomeSkeleton extends StatelessWidget {
  const _HomeSkeleton();

  @override
  Widget build(BuildContext context) => Padding(
    padding: const EdgeInsets.only(top: 16),
    child: Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        const Padding(padding: EdgeInsets.symmetric(horizontal: 16), child: Skeleton(height: 150, radius: 22)),
        const SizedBox(height: 28),
        SizedBox(
          height: 90,
          child: ListView.separated(
            scrollDirection: Axis.horizontal,
            padding: const EdgeInsets.symmetric(horizontal: 16),
            itemCount: 6,
            separatorBuilder: (_, _) => const SizedBox(width: 14),
            itemBuilder: (_, _) => const Skeleton(width: 68, height: 68, radius: 22),
          ),
        ),
        const Padding(padding: EdgeInsets.fromLTRB(16, 10, 16, 0), child: Skeleton(width: 160, height: 20)),
        const GridSkeleton(count: 4, shrinkWrap: true),
      ],
    ),
  );
}

// ======================================================================= CATEGORIES

class CategoriesScreen extends StatefulWidget {
  const CategoriesScreen({super.key});

  @override
  State<CategoriesScreen> createState() => _CategoriesScreenState();
}

class _CategoriesScreenState extends State<CategoriesScreen> with LiveRefresh {
  @override
  void onLiveRefresh() => swapWhenLoaded<List<Category>>(this, context.read<AppState>().categories(), (f) => _future = f);

  late Future<List<Category>> _future;
  String? _locale;

  @override
  void didChangeDependencies() {
    super.didChangeDependencies();
    final locale = context.watch<AppState>().locale;
    if (locale != _locale) {
      _locale = locale;
      _future = context.read<AppState>().categories();
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: Colors.white,
      appBar: AppBar(
        title: Text(context.t('nav.categories')),
        bottom: const PreferredSize(
          preferredSize: Size.fromHeight(64),
          child: Padding(padding: EdgeInsets.fromLTRB(16, 0, 16, 12), child: SearchPill()),
        ),
      ),
      body: AsyncView<List<Category>>(
        future: _future,
        loading: GridView.count(
          crossAxisCount: 2,
          padding: const EdgeInsets.all(16),
          mainAxisSpacing: 12,
          crossAxisSpacing: 12,
          childAspectRatio: 1.25,
          children: List.generate(8, (_) => const Skeleton(radius: 22)),
        ),
        onRetry: () => setState(() => _future = context.read<AppState>().categories()),
        builder: (context, categories) => GridView.builder(
          padding: const EdgeInsets.fromLTRB(16, 4, 16, 100),
          gridDelegate: const SliverGridDelegateWithFixedCrossAxisCount(
            crossAxisCount: 2,
            mainAxisSpacing: 12,
            crossAxisSpacing: 12,
            childAspectRatio: 1.25,
          ),
          itemCount: categories.length,
          itemBuilder: (_, i) {
            final c = categories[i];
            if (c.imageUrl != null) return _PhotoCategoryTile(c);
            return Material(
              color: Brand.tileColors[i % Brand.tileColors.length],
              borderRadius: BorderRadius.circular(22),
              clipBehavior: Clip.antiAlias,
              child: InkWell(
                onTap: () => openProducts(context, title: c.name, categoryId: c.id),
                child: Stack(
                  children: [
                    PositionedDirectional(
                      end: -14,
                      bottom: -14,
                      child: Icon(categoryIcon(c.name), size: 96, color: Colors.white.withValues(alpha: 0.65)),
                    ),
                    Padding(
                      padding: const EdgeInsets.all(14),
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Container(
                            padding: const EdgeInsets.all(8),
                            decoration: BoxDecoration(color: Colors.white, borderRadius: BorderRadius.circular(12)),
                            child: Icon(categoryIcon(c.name), color: Brand.navy, size: 22),
                          ),
                          const Spacer(),
                          Text(
                            c.name,
                            maxLines: 2,
                            overflow: TextOverflow.ellipsis,
                            style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 15, height: 1.15),
                          ),
                        ],
                      ),
                    ),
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

/// Category photo from the store admin, or a matching icon when none is uploaded.
class CategoryThumb extends StatelessWidget {
  const CategoryThumb(this.category, {super.key, this.iconSize = 28});

  final Category category;
  final double iconSize;

  @override
  Widget build(BuildContext context) {
    final icon = Center(
      child: Icon(categoryIcon(category.name), color: Brand.navy, size: iconSize),
    );
    final url = category.imageUrl;
    if (url == null) return icon;
    return SizedBox.expand(
      child: CachedNetworkImage(
        imageUrl: url,
        fit: BoxFit.cover,
        fadeInDuration: const Duration(milliseconds: 200),
        placeholder: (_, _) => icon,
        errorWidget: (_, _, _) => icon,
      ),
    );
  }
}

/// Categories-tab tile for a category with an uploaded photo: full photo with the name on a dark fade.
class _PhotoCategoryTile extends StatelessWidget {
  const _PhotoCategoryTile(this.category);

  final Category category;

  @override
  Widget build(BuildContext context) {
    return Material(
      color: Brand.surface,
      borderRadius: BorderRadius.circular(22),
      clipBehavior: Clip.antiAlias,
      child: InkWell(
        onTap: () => openProducts(context, title: category.name, categoryId: category.id),
        child: Stack(
          fit: StackFit.expand,
          children: [
            CachedNetworkImage(
              imageUrl: category.bannerUrl ?? category.logoUrl!,
              fit: BoxFit.cover,
              placeholder: (_, _) => const ColoredBox(color: Color(0xFFE6EAF0)),
              errorWidget: (_, _, _) => Center(child: Icon(categoryIcon(category.name), size: 40, color: Brand.navy)),
            ),
            const DecoratedBox(
              decoration: BoxDecoration(
                gradient: LinearGradient(
                  begin: Alignment.topCenter,
                  end: Alignment.bottomCenter,
                  colors: [Color(0x00000000), Color(0x00000000), Color(0xB3000000)],
                ),
              ),
            ),
            PositionedDirectional(
              start: 14,
              end: 14,
              bottom: 12,
              child: Text(
                category.name,
                maxLines: 2,
                overflow: TextOverflow.ellipsis,
                style: const TextStyle(color: Colors.white, fontWeight: FontWeight.w800, fontSize: 15, height: 1.15),
              ),
            ),
          ],
        ),
      ),
    );
  }
}

// ======================================================================= PRODUCT LIST

enum _Sort { recommended, priceLow, priceHigh, discount }

class ProductListScreen extends StatefulWidget {
  const ProductListScreen({super.key, this.title, this.categoryId, this.query, this.saleOnly = false});

  final String? title;
  final int? categoryId;
  final String? query;
  final bool saleOnly;

  @override
  State<ProductListScreen> createState() => _ProductListScreenState();
}

class _ProductListScreenState extends State<ProductListScreen> with LiveRefresh {
  @override
  void onLiveRefresh() => _reload(quiet: true);

  /// Reloads the first page; when [quiet], the current list stays until the new one arrives.
  Future<void> _reload({bool quiet = false}) async {
    try {
      final page = await context.read<AppState>().products(query: widget.query, categoryId: widget.categoryId, page: 1);
      if (!mounted) return;
      setState(() {
        _products
          ..clear()
          ..addAll(page.items);
        _page = page.page;
        _hasMore = page.hasMore && page.items.isNotEmpty;
        _error = null;
      });
    } catch (e) {
      if (mounted && !quiet) showError(context, e);
    }
  }

  final _products = <Product>[];
  final _scroll = ScrollController();
  int _page = 0;
  bool _hasMore = true;
  bool _loading = false;
  Object? _error;
  _Sort _sort = _Sort.recommended;
  late bool _saleOnly = widget.saleOnly;

  @override
  void initState() {
    super.initState();
    _scroll.addListener(() {
      if (_scroll.position.pixels > _scroll.position.maxScrollExtent - 500) _loadMore();
    });
    _loadMore();
  }

  @override
  void dispose() {
    _scroll.dispose();
    super.dispose();
  }

  Future<void> _loadMore() async {
    if (_loading || !_hasMore) return;
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final page = await context.read<AppState>().products(query: widget.query, categoryId: widget.categoryId, page: _page + 1);
      if (!mounted) return;
      setState(() {
        _products.addAll(page.items);
        _page = page.page;
        _hasMore = page.hasMore && page.items.isNotEmpty;
      });
      if (_saleOnly && _visible.length < 6 && _hasMore) {
        _loading = false;
        await _loadMore();
      }
    } catch (e) {
      if (mounted) setState(() => _error = e);
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  double _price(Product p) => p.onSale ? p.specialPrice! : p.price;

  List<Product> get _visible {
    final list = _saleOnly ? _products.where((p) => p.onSale).toList() : [..._products];
    switch (_sort) {
      case _Sort.priceLow:
        list.sort((a, b) => _price(a).compareTo(_price(b)));
      case _Sort.priceHigh:
        list.sort((a, b) => _price(b).compareTo(_price(a)));
      case _Sort.discount:
        list.sort((a, b) => b.discountPercent.compareTo(a.discountPercent));
      case _Sort.recommended:
        break;
    }
    return list;
  }

  void _pickSort() {
    showModalBottomSheet<void>(
      context: context,
      builder: (sheet) => SafeArea(
        child: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Padding(
              padding: const EdgeInsets.fromLTRB(20, 0, 20, 8),
              child: Text(context.t('sort.title'), style: const TextStyle(fontSize: 18, fontWeight: FontWeight.w800)),
            ),
            RadioGroup<_Sort>(
              groupValue: _sort,
              onChanged: (v) {
                setState(() => _sort = v!);
                Navigator.of(sheet).pop();
              },
              child: Column(
                mainAxisSize: MainAxisSize.min,
                children: [
                  for (final s in _Sort.values)
                    RadioListTile<_Sort>(value: s, activeColor: Brand.navy, title: Text(context.t('sort.${s.name}'))),
                ],
              ),
            ),
            const SizedBox(height: 8),
          ],
        ),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final visible = _visible;
    Widget body;
    if (_products.isEmpty && _loading) {
      body = const GridSkeleton();
    } else if (_products.isEmpty && _error != null) {
      body = EmptyState(
        icon: Icons.wifi_off_rounded,
        title: errorText(context, _error!),
        action: context.t('retry'),
        onAction: _loadMore,
      );
    } else if (visible.isEmpty && !_loading) {
      body = EmptyState(
        icon: Icons.search_off_rounded,
        title: context.t('products.empty'),
        subtitle: context.t('products.empty.sub'),
        action: context.t('whatsapp.ask'),
        onAction: () => openWhatsApp(context, message: context.tr('whatsapp.find', {'q': widget.query ?? widget.title ?? ''})),
      );
    } else {
      body = RefreshIndicator(
        color: Brand.navy,
        onRefresh: _reload,
        child: ProductGrid(
          products: visible,
          controller: _scroll,
          onTap: (p) => openProduct(context, p),
          footer: Padding(
            padding: const EdgeInsets.only(bottom: 100),
            child: _loading
                ? const Center(
                    child: Padding(padding: EdgeInsets.all(16), child: CircularProgressIndicator()),
                  )
                : null,
          ),
        ),
      );
    }
    return Scaffold(
      backgroundColor: Colors.white,
      appBar: AppBar(
        title: Text(widget.title ?? context.t('app.title')),
        actions: [IconButton(onPressed: () => openSearch(context), icon: const Icon(Icons.search_rounded))],
        bottom: PreferredSize(
          preferredSize: const Size.fromHeight(52),
          child: SizedBox(
            height: 52,
            child: ListView(
              scrollDirection: Axis.horizontal,
              padding: const EdgeInsets.fromLTRB(16, 4, 16, 10),
              children: [
                ActionChip(
                  avatar: const Icon(Icons.swap_vert_rounded, size: 18),
                  label: Text(context.t('sort.${_sort.name}')),
                  onPressed: _pickSort,
                ),
                const SizedBox(width: 8),
                FilterChip(
                  selected: _saleOnly,
                  showCheckmark: false,
                  avatar: Icon(Icons.local_offer_rounded, size: 16, color: _saleOnly ? Colors.white : Brand.sale),
                  label: Text(context.t('filter.sale'), style: TextStyle(color: _saleOnly ? Colors.white : Brand.navy)),
                  onSelected: (v) {
                    setState(() => _saleOnly = v);
                    if (v && _visible.length < 6) _loadMore();
                  },
                ),
              ],
            ),
          ),
        ),
      ),
      body: body,
      bottomNavigationBar: SafeArea(child: CartBar(onTap: () => openCart(context))),
    );
  }
}

// ======================================================================= SEARCH

class SearchScreen extends StatefulWidget {
  const SearchScreen({super.key});

  @override
  State<SearchScreen> createState() => _SearchScreenState();
}

class _SearchScreenState extends State<SearchScreen> {
  final _text = TextEditingController();
  Timer? _debounce;
  String _query = '';
  Future<List<Product>>? _results;
  late final Future<List<Category>> _categories = context.read<AppState>().categories();

  @override
  void dispose() {
    _debounce?.cancel();
    _text.dispose();
    super.dispose();
  }

  void _onChanged(String value) {
    _debounce?.cancel();
    _debounce = Timer(const Duration(milliseconds: 450), () => _search(value, save: false));
  }

  void _search(String value, {bool save = true}) {
    final q = value.trim();
    if (q != _text.text) {
      _text.text = q;
      _text.selection = TextSelection.collapsed(offset: q.length);
    }
    setState(() {
      _query = q;
      _results = q.length < 2 ? null : context.read<AppState>().products(query: q).then((p) => p.items);
    });
    if (save && q.length >= 2) {
      context.read<AppState>()
        ..addRecentSearch(q)
        ..recordSearch(q);
    }
  }

  @override
  Widget build(BuildContext context) {
    final app = context.watch<AppState>();
    return Scaffold(
      backgroundColor: Colors.white,
      appBar: AppBar(
        titleSpacing: 0,
        title: Padding(
          padding: const EdgeInsetsDirectional.only(end: 16),
          child: TextField(
            controller: _text,
            autofocus: true,
            textInputAction: TextInputAction.search,
            onChanged: _onChanged,
            onSubmitted: _search,
            decoration: InputDecoration(
              hintText: context.t('search.hint'),
              prefixIcon: const Icon(Icons.search_rounded),
              fillColor: Brand.surface,
              border: OutlineInputBorder(borderRadius: BorderRadius.circular(14), borderSide: BorderSide.none),
              enabledBorder: OutlineInputBorder(borderRadius: BorderRadius.circular(14), borderSide: BorderSide.none),
              contentPadding: const EdgeInsets.symmetric(vertical: 12),
              suffixIcon: _query.isEmpty
                  ? null
                  : IconButton(icon: const Icon(Icons.close_rounded), onPressed: () => _search('', save: false)),
            ),
          ),
        ),
      ),
      body: _results == null ? _suggestions(app) : _resultsView(),
      bottomNavigationBar: SafeArea(child: CartBar(onTap: () => openCart(context))),
    );
  }

  Widget _suggestions(AppState app) {
    return ListView(
      padding: const EdgeInsets.fromLTRB(16, 8, 16, 24),
      children: [
        if (app.recentSearches.isNotEmpty) ...[
          Row(
            children: [
              Text(context.t('search.recent'), style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w800)),
              const Spacer(),
              TextButton(onPressed: app.clearRecentSearches, child: Text(context.t('search.clear'))),
            ],
          ),
          Wrap(
            spacing: 8,
            runSpacing: 8,
            children: [
              for (final q in app.recentSearches)
                ActionChip(avatar: const Icon(Icons.history_rounded, size: 18), label: Text(q), onPressed: () => _search(q)),
            ],
          ),
          const SizedBox(height: 20),
        ],
        Text(context.t('search.popular'), style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w800)),
        const SizedBox(height: 10),
        Wrap(
          spacing: 8,
          runSpacing: 8,
          children: [
            for (final q in context.t('search.popularTerms').split(','))
              ActionChip(
                avatar: const Icon(Icons.trending_up_rounded, size: 18, color: Brand.amberDeep),
                label: Text(q.trim()),
                onPressed: () => _search(q.trim()),
              ),
          ],
        ),
        const SizedBox(height: 22),
        Text(context.t('home.categories'), style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w800)),
        const SizedBox(height: 4),
        FutureBuilder<List<Category>>(
          future: _categories,
          builder: (context, snap) => Column(
            children: [
              for (final (i, c) in (snap.data ?? const <Category>[]).indexed)
                ListTile(
                  contentPadding: EdgeInsets.zero,
                  leading: Container(
                    width: 42,
                    height: 42,
                    clipBehavior: Clip.antiAlias,
                    decoration: BoxDecoration(
                      color: Brand.tileColors[i % Brand.tileColors.length],
                      borderRadius: BorderRadius.circular(12),
                    ),
                    child: CategoryThumb(c, iconSize: 22),
                  ),
                  title: Text(c.name, style: const TextStyle(fontWeight: FontWeight.w600)),
                  trailing: const Icon(Icons.chevron_right_rounded),
                  onTap: () => openProducts(context, title: c.name, categoryId: c.id),
                ),
            ],
          ),
        ),
      ],
    );
  }

  Widget _resultsView() {
    return AsyncView<List<Product>>(
      key: ValueKey(_query),
      future: _results!,
      loading: const GridSkeleton(count: 4),
      onRetry: () => _search(_query, save: false),
      builder: (context, items) => items.isEmpty
          ? EmptyState(
              icon: Icons.search_off_rounded,
              title: context.t('search.none', {'q': _query}),
              subtitle: context.t('products.empty.sub'),
              action: context.t('whatsapp.ask'),
              onAction: () => openWhatsApp(context, message: context.tr('whatsapp.find', {'q': _query})),
            )
          : Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Padding(
                  padding: const EdgeInsets.fromLTRB(16, 8, 16, 0),
                  child: Text(
                    context.t('search.count', {'n': '${items.length}', 'q': _query}),
                    style: const TextStyle(color: Brand.grey, fontWeight: FontWeight.w600),
                  ),
                ),
                Expanded(
                  child: ProductGrid(
                    products: items,
                    onTap: (p) {
                      context.read<AppState>()
                        ..addRecentSearch(_query)
                        ..recordSearch(_query);
                      openProduct(context, p);
                    },
                  ),
                ),
              ],
            ),
    );
  }
}

// ======================================================================= FAVOURITES

class FavouritesScreen extends StatefulWidget {
  const FavouritesScreen({super.key});

  @override
  State<FavouritesScreen> createState() => _FavouritesScreenState();
}

class _FavouritesScreenState extends State<FavouritesScreen> with LiveRefresh {
  @override
  void onLiveRefresh() {
    if (_future != null) swapWhenLoaded<List<Product>>(this, context.read<AppState>().favouriteProducts(), (f) => _future = f);
  }

  Future<List<Product>>? _future;
  List<int> _loadedFor = const [];

  @override
  Widget build(BuildContext context) {
    final app = context.watch<AppState>();
    if (_future == null || !_sameIds(app.favourites)) {
      _loadedFor = [...app.favourites];
      _future = app.favouriteProducts();
    }
    return Scaffold(
      backgroundColor: Colors.white,
      appBar: AppBar(title: Text(context.t('nav.saved'))),
      body: app.favourites.isEmpty
          ? EmptyState(
              icon: Icons.favorite_rounded,
              title: context.t('fav.empty'),
              subtitle: context.t('fav.empty.sub'),
              action: context.t('cart.shop'),
              onAction: () => shellTab.value = 0,
            )
          : AsyncView<List<Product>>(
              future: _future!,
              loading: const GridSkeleton(count: 4),
              onRetry: () => setState(() => _future = app.favouriteProducts()),
              builder: (context, items) => ProductGrid(
                products: items.where((p) => app.isFavourite(p.id)).toList(),
                onTap: (p) => openProduct(context, p),
                footer: const SizedBox(height: 90),
              ),
            ),
    );
  }

  /// Reload only when a product was added; removing just hides it from the list.
  bool _sameIds(List<int> ids) => ids.every(_loadedFor.contains);
}

// ======================================================================= PRODUCT

class ProductScreen extends StatefulWidget {
  const ProductScreen({super.key, required this.productId, required this.title, this.preview});

  final int productId;
  final String title;

  /// The card's product, shown at once while the full details load.
  final Product? preview;

  @override
  State<ProductScreen> createState() => _ProductScreenState();
}

class _ProductScreenState extends State<ProductScreen> with LiveRefresh {
  @override
  void onLiveRefresh() {
    final app = context.read<AppState>();
    swapWhenLoaded<Product>(this, app.product(widget.productId), (f) => _future = f);
    app.loadExtras([widget.productId]);
  }

  late Future<Product> _future = context.read<AppState>().product(widget.productId);
  final _pager = PageController();
  int _image = 0;
  int _qty = 1;
  bool _busy = false;

  /// Chosen size/colour: attribute code -> option id.
  final Map<String, int> _chosen = {};
  bool _showPickHint = false;
  late final Future<List<Review>> _reviews = context.read<AppState>().reviews(widget.productId);

  @override
  void initState() {
    super.initState();
    context.read<AppState>()
      ..loadExtras([widget.productId])
      ..recordView(widget.productId);
  }

  @override
  void dispose() {
    _pager.dispose();
    super.dispose();
  }

  Future<void> _add(Product p) async {
    ProductVariant? variant;
    if (p.hasOptions) {
      variant = p.variantFor(_chosen);
      if (variant == null) {
        setState(() => _showPickHint = true);
        HapticFeedback.heavyImpact();
        return;
      }
    }
    HapticFeedback.mediumImpact();
    setState(() => _busy = true);
    try {
      await context.read<AppState>().addToCart(
        widget.productId,
        _qty,
        variant: variant?.id,
        superAttribute: variant == null ? null : {for (final o in p.options) o.id: _chosen[o.code]!},
      );
      if (!mounted) return;
      ScaffoldMessenger.of(context)
        ..hideCurrentSnackBar()
        ..showSnackBar(
          SnackBar(
            content: Row(
              children: [
                const Icon(Icons.check_circle_rounded, color: Brand.amber),
                const SizedBox(width: 10),
                Expanded(child: Text(context.tr('product.addedQty', {'n': '$_qty'}))),
              ],
            ),
            action: SnackBarAction(label: context.tr('cart.view'), textColor: Brand.amber, onPressed: () => openCart(context)),
          ),
        );
      setState(() => _qty = 1);
    } catch (e) {
      if (mounted) showError(context, e);
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  Future<void> _quote() async {
    final app = context.read<AppState>();
    if (!app.signedIn) {
      await Navigator.of(context).push(MaterialPageRoute(builder: (_) => const LoginScreen()));
      if (!mounted || !app.signedIn) return;
    }
    if (!mounted) return;
    Navigator.of(context).push(MaterialPageRoute(builder: (_) => const QuoteRequestScreen()));
  }

  @override
  Widget build(BuildContext context) {
    return FutureBuilder<Product>(
      future: _future,
      builder: (context, snap) {
        final p = snap.data ?? widget.preview;
        if (p == null) {
          return Scaffold(
            appBar: AppBar(),
            body: snap.hasError
                ? EmptyState(
                    icon: Icons.wifi_off_rounded,
                    title: errorText(context, snap.error!),
                    action: context.t('retry'),
                    onAction: () => setState(() => _future = context.read<AppState>().product(widget.productId)),
                  )
                : const Center(child: CircularProgressIndicator()),
          );
        }
        final loadingDetails = snap.connectionState != ConnectionState.done;
        return Scaffold(
          backgroundColor: Colors.white,
          body: CustomScrollView(
            slivers: [
              _gallery(p),
              SliverToBoxAdapter(child: _details(p, loadingDetails)),
            ],
          ),
          bottomNavigationBar: _bottomBar(p),
        );
      },
    );
  }

  Widget _gallery(Product p) {
    final images = p.images.isEmpty ? [p.imageUrl] : p.images;
    Widget roundBtn(Widget child) => Padding(padding: const EdgeInsets.all(6), child: child);
    return SliverAppBar(
      pinned: true,
      expandedHeight: MediaQuery.sizeOf(context).width * 0.92,
      backgroundColor: Colors.white,
      leading: roundBtn(
        Material(
          color: Colors.white,
          shape: const CircleBorder(),
          elevation: 1.5,
          child: IconButton(icon: const BackButtonIcon(), color: Brand.navy, onPressed: () => Navigator.of(context).maybePop()),
        ),
      ),
      actions: [
        roundBtn(FavouriteButton(p.id, size: 22)),
        roundBtn(
          Material(
            color: Colors.white,
            shape: const CircleBorder(),
            elevation: 1.5,
            child: IconButton(
              icon: const Icon(Icons.chat_rounded, color: whatsappGreen),
              onPressed: () => openWhatsApp(context, message: context.tr('whatsapp.product', {'name': p.name, 'sku': p.sku})),
            ),
          ),
        ),
        const SizedBox(width: 6),
      ],
      flexibleSpace: FlexibleSpaceBar(
        background: Container(
          color: const Color(0xFFF7F8FA),
          child: Stack(
            children: [
              PageView.builder(
                controller: _pager,
                itemCount: images.length,
                onPageChanged: (i) => setState(() => _image = i),
                itemBuilder: (_, i) => Padding(padding: const EdgeInsets.fromLTRB(28, 90, 28, 40), child: NetImage(images[i])),
              ),
              if (p.onSale) PositionedDirectional(bottom: 18, start: 16, child: DiscountBadge(p.discountPercent)),
              if (images.length > 1)
                Positioned(
                  bottom: 18,
                  left: 0,
                  right: 0,
                  child: Row(
                    mainAxisAlignment: MainAxisAlignment.center,
                    children: List.generate(
                      images.length,
                      (i) => AnimatedContainer(
                        duration: const Duration(milliseconds: 200),
                        margin: const EdgeInsets.symmetric(horizontal: 3),
                        width: i == _image ? 18 : 7,
                        height: 7,
                        decoration: BoxDecoration(
                          color: i == _image ? Brand.navy : const Color(0xFFCBD2DC),
                          borderRadius: BorderRadius.circular(4),
                        ),
                      ),
                    ),
                  ),
                ),
            ],
          ),
        ),
      ),
    );
  }

  Widget _details(Product p, bool loading) {
    final app = context.watch<AppState>();
    final inCart = app.qtyInCart(p.id);
    final extra = app.extraFor(p.id);
    final variant = p.hasOptions ? p.variantFor(_chosen) : null;
    return Padding(
      padding: const EdgeInsets.fromLTRB(18, 18, 18, 24),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(p.name, style: const TextStyle(fontSize: 22, fontWeight: FontWeight.w900, height: 1.2)),
          if (extra != null && extra.reviews > 0)
            Padding(
              padding: const EdgeInsets.only(top: 6),
              child: Row(
                children: [
                  StarRating(extra.rating, size: 17),
                  const SizedBox(width: 6),
                  Text(extra.rating.toStringAsFixed(1), style: const TextStyle(fontWeight: FontWeight.w800)),
                  const SizedBox(width: 4),
                  Text(
                    context.t('reviews.count', {'n': '${extra.reviews}'}),
                    style: const TextStyle(color: Brand.grey, fontSize: 13),
                  ),
                ],
              ),
            ),
          const SizedBox(height: 6),
          Row(
            children: [
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                decoration: BoxDecoration(color: Brand.surface, borderRadius: BorderRadius.circular(8)),
                child: Text(
                  'SKU ${p.sku}',
                  style: const TextStyle(color: Brand.grey, fontSize: 12, fontWeight: FontWeight.w600),
                ),
              ),
              const SizedBox(width: 8),
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                decoration: BoxDecoration(
                  color: p.saleable ? Brand.greenSoft : const Color(0xFFFEE2E2),
                  borderRadius: BorderRadius.circular(8),
                ),
                child: Text(
                  context.t(p.saleable ? 'product.inStock' : 'product.soldOut'),
                  style: TextStyle(color: p.saleable ? Brand.green : Brand.sale, fontSize: 12, fontWeight: FontWeight.w700),
                ),
              ),
            ],
          ),
          const SizedBox(height: 14),
          if (variant != null)
            Text(variant.formattedPrice, style: const TextStyle(fontSize: 24, fontWeight: FontWeight.w800))
          else if (p.hasOptions && p.variants.isNotEmpty)
            Text(
              context.t('product.from', {'price': _cheapest(p).formattedPrice}),
              style: const TextStyle(fontSize: 22, fontWeight: FontWeight.w800),
            )
          else
            PriceText(p, large: true),
          const SizedBox(height: 2),
          Text(context.t('product.vat'), style: const TextStyle(color: Brand.grey, fontSize: 12)),
          if (extra?.dealEndsAt != null)
            Padding(padding: const EdgeInsets.only(top: 10), child: DealCountdown(extra!.dealEndsAt!)),
          if (p.hasOptions) ...p.options.map((o) => _optionPicker(p, o)),
          if (p.onSale)
            Container(
              margin: const EdgeInsets.only(top: 10),
              padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
              decoration: BoxDecoration(color: const Color(0xFFFFF1F2), borderRadius: BorderRadius.circular(12)),
              child: Row(
                children: [
                  const Icon(Icons.local_offer_rounded, color: Brand.sale, size: 18),
                  const SizedBox(width: 8),
                  Text(
                    context.t('product.saveBadge', {'percent': '${p.discountPercent}'}),
                    style: const TextStyle(color: Brand.sale, fontWeight: FontWeight.w700),
                  ),
                ],
              ),
            ),
          if (inCart > 0)
            Container(
              margin: const EdgeInsets.only(top: 10),
              padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
              decoration: BoxDecoration(color: Brand.greenSoft, borderRadius: BorderRadius.circular(12)),
              child: Row(
                children: [
                  const Icon(Icons.shopping_bag_rounded, color: Brand.green, size: 18),
                  const SizedBox(width: 8),
                  Expanded(
                    child: Text(
                      context.t('product.inCart', {'n': '$inCart'}),
                      style: const TextStyle(color: Brand.green, fontWeight: FontWeight.w700),
                    ),
                  ),
                  GestureDetector(
                    onTap: () => openCart(context),
                    child: Text(
                      context.t('cart.view'),
                      style: const TextStyle(
                        color: Brand.green,
                        fontWeight: FontWeight.w800,
                        decoration: TextDecoration.underline,
                      ),
                    ),
                  ),
                ],
              ),
            ),
          if (p.shortDescription.isNotEmpty) ...[
            const SizedBox(height: 16),
            Text(p.shortDescription, style: const TextStyle(height: 1.5, fontSize: 15)),
          ],
          const SizedBox(height: 18),
          Row(
            children: [
              _Perk(Icons.local_shipping_rounded, context.t('trust.delivery')),
              _Perk(Icons.verified_rounded, context.t('trust.certified')),
              _Perk(Icons.receipt_long_rounded, context.t('perk.invoice')),
            ],
          ),
          const SizedBox(height: 18),
          InkWell(
            onTap: _quote,
            borderRadius: BorderRadius.circular(16),
            child: Container(
              padding: const EdgeInsets.all(14),
              decoration: BoxDecoration(
                border: Border.all(color: Brand.amber, width: 1.4),
                color: Brand.amberSoft,
                borderRadius: BorderRadius.circular(16),
              ),
              child: Row(
                children: [
                  const Icon(Icons.request_quote_rounded, color: Brand.navy),
                  const SizedBox(width: 12),
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(context.t('product.quote'), style: const TextStyle(fontWeight: FontWeight.w800)),
                        Text(context.t('product.quote.info'), style: const TextStyle(color: Brand.grey, fontSize: 12.5)),
                      ],
                    ),
                  ),
                  const Icon(Icons.chevron_right_rounded),
                ],
              ),
            ),
          ),
          if (loading)
            const Padding(padding: EdgeInsets.only(top: 20), child: LinearProgressIndicator(minHeight: 2))
          else if (p.description.isNotEmpty) ...[
            const SizedBox(height: 22),
            Text(context.t('product.details'), style: const TextStyle(fontSize: 18, fontWeight: FontWeight.w800)),
            const SizedBox(height: 8),
            Text(p.description, style: const TextStyle(height: 1.6, color: Color(0xFF3B4252))),
          ],
          const SizedBox(height: 26),
          _reviewsSection(p, extra),
        ],
      ),
    );
  }

  ProductVariant _cheapest(Product p) {
    final sellable = p.variants.where((v) => v.saleable).toList();
    final list = sellable.isEmpty ? p.variants : sellable;
    return list.reduce((a, b) => a.price <= b.price ? a : b);
  }

  Color? _swatchColour(String? hex) {
    if (hex == null) return null;
    final h = hex.replaceAll('#', '').trim();
    if (h.length != 6) return null;
    final v = int.tryParse(h, radix: 16);
    return v == null ? null : Color(0xFF000000 | v);
  }

  /// Size / colour chips; choices with no sellable combination are crossed out.
  Widget _optionPicker(Product p, ProductOption o) {
    final picked = _chosen[o.code];
    final known = {'color': 'option.colour', 'colour': 'option.colour', 'size': 'option.size'}[o.code.toLowerCase()];
    final label = known == null ? o.label : context.t(known);
    final pickedLabel = o.choices.where((c) => c.id == picked).map((c) => c.label).firstOrNull;
    final missing = _showPickHint && picked == null;
    return Padding(
      padding: const EdgeInsets.only(top: 18),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Text(label, style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w800)),
              if (pickedLabel != null)
                Text(
                  ':  $pickedLabel',
                  style: const TextStyle(color: Brand.grey, fontWeight: FontWeight.w600),
                ),
              if (missing) ...[
                const SizedBox(width: 8),
                Text(
                  context.t('product.pick', {'option': label}),
                  style: const TextStyle(color: Brand.sale, fontWeight: FontWeight.w700, fontSize: 12.5),
                ),
              ],
            ],
          ),
          const SizedBox(height: 10),
          Wrap(
            spacing: 10,
            runSpacing: 10,
            children: [
              for (final c in o.choices)
                Builder(
                  builder: (context) {
                    final selected = picked == c.id;
                    final available = p.optionAvailable(o.code, c.id, {..._chosen}..remove(o.code));
                    final swatch = o.isColour ? _swatchColour(c.swatch) : null;
                    void pick() {
                      HapticFeedback.selectionClick();
                      setState(() {
                        selected ? _chosen.remove(o.code) : _chosen[o.code] = c.id;
                        _showPickHint = false;
                        final v = p.variantFor(_chosen);
                        final img = v?.imageUrl;
                        if (img != null && _pager.hasClients) _pager.jumpToPage(0);
                      });
                    }

                    if (swatch != null) {
                      return Tooltip(
                        message: c.label,
                        child: InkWell(
                          customBorder: const CircleBorder(),
                          onTap: pick,
                          child: Container(
                            width: 40,
                            height: 40,
                            padding: const EdgeInsets.all(3),
                            decoration: BoxDecoration(
                              shape: BoxShape.circle,
                              border: Border.all(
                                color: selected ? Brand.navy : (missing ? Brand.sale : Brand.line),
                                width: selected ? 2.4 : 1.4,
                              ),
                            ),
                            child: Container(
                              decoration: BoxDecoration(
                                color: swatch,
                                shape: BoxShape.circle,
                                border: Border.all(color: Brand.line),
                              ),
                              child: available ? null : const Icon(Icons.close_rounded, size: 18, color: Brand.grey),
                            ),
                          ),
                        ),
                      );
                    }
                    return InkWell(
                      borderRadius: BorderRadius.circular(12),
                      onTap: pick,
                      child: AnimatedContainer(
                        duration: const Duration(milliseconds: 150),
                        constraints: const BoxConstraints(minWidth: 52),
                        padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 10),
                        decoration: BoxDecoration(
                          color: selected ? Brand.navy : Colors.white,
                          borderRadius: BorderRadius.circular(12),
                          border: Border.all(color: selected ? Brand.navy : (missing ? Brand.sale : Brand.line), width: 1.4),
                        ),
                        child: Text(
                          c.label,
                          textAlign: TextAlign.center,
                          style: TextStyle(
                            fontWeight: FontWeight.w700,
                            color: selected ? Colors.white : (available ? Brand.navy : Brand.grey),
                            decoration: available ? null : TextDecoration.lineThrough,
                          ),
                        ),
                      ),
                    );
                  },
                ),
            ],
          ),
        ],
      ),
    );
  }

  Future<void> _writeReview(Product p) async {
    final app = context.read<AppState>();
    if (!app.signedIn) {
      await Navigator.of(context).push(MaterialPageRoute(builder: (_) => const LoginScreen()));
      if (!mounted || !app.signedIn) return;
    }
    if (!mounted) return;
    final sent = await showModalBottomSheet<bool>(
      context: context,
      isScrollControlled: true,
      builder: (_) => _ReviewSheet(productId: p.id),
    );
    if (sent == true && mounted) {
      ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(context.tr('reviews.thanks'))));
    }
  }

  Widget _reviewsSection(Product p, ProductExtra? extra) {
    return FutureBuilder<List<Review>>(
      future: _reviews,
      builder: (context, snap) {
        final reviews = snap.data ?? const <Review>[];
        final count = reviews.length;
        final avg = count == 0 ? 0.0 : reviews.fold<int>(0, (a, r) => a + r.rating) / count;
        return Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              children: [
                Expanded(
                  child: Text(context.t('reviews.title'), style: const TextStyle(fontSize: 18, fontWeight: FontWeight.w800)),
                ),
                TextButton.icon(
                  onPressed: () => _writeReview(p),
                  icon: const Icon(Icons.rate_review_outlined, size: 18),
                  label: Text(context.t('reviews.write')),
                ),
              ],
            ),
            if (snap.connectionState != ConnectionState.done)
              const Padding(padding: EdgeInsets.all(12), child: LinearProgressIndicator(minHeight: 2))
            else if (count == 0)
              Container(
                width: double.infinity,
                padding: const EdgeInsets.all(16),
                decoration: BoxDecoration(color: Brand.surface, borderRadius: BorderRadius.circular(16)),
                child: Text(context.t('reviews.none'), style: const TextStyle(color: Brand.grey)),
              )
            else ...[
              Container(
                padding: const EdgeInsets.all(16),
                decoration: BoxDecoration(color: Brand.surface, borderRadius: BorderRadius.circular(16)),
                child: Row(
                  children: [
                    Column(
                      children: [
                        Text(avg.toStringAsFixed(1), style: const TextStyle(fontSize: 34, fontWeight: FontWeight.w900)),
                        StarRating(avg, size: 16),
                        const SizedBox(height: 4),
                        Text(
                          context.t('reviews.count', {'n': '$count'}),
                          style: const TextStyle(color: Brand.grey, fontSize: 12),
                        ),
                      ],
                    ),
                    const SizedBox(width: 18),
                    Expanded(
                      child: Column(
                        children: [
                          for (var star = 5; star >= 1; star--)
                            Padding(
                              padding: const EdgeInsets.symmetric(vertical: 2),
                              child: Row(
                                children: [
                                  SizedBox(
                                    width: 14,
                                    child: Text('$star', style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w700)),
                                  ),
                                  const Icon(Icons.star_rounded, size: 13, color: Brand.amberDeep),
                                  const SizedBox(width: 6),
                                  Expanded(
                                    child: ClipRRect(
                                      borderRadius: BorderRadius.circular(4),
                                      child: LinearProgressIndicator(
                                        value: reviews.where((r) => r.rating == star).length / count,
                                        minHeight: 7,
                                        backgroundColor: Colors.white,
                                        color: Brand.amberDeep,
                                      ),
                                    ),
                                  ),
                                ],
                              ),
                            ),
                        ],
                      ),
                    ),
                  ],
                ),
              ),
              const SizedBox(height: 8),
              for (final r in reviews.take(5)) _ReviewTile(r),
              if (count > 5)
                TextButton(
                  onPressed: () => Navigator.of(context).push(
                    MaterialPageRoute(
                      builder: (_) => Scaffold(
                        backgroundColor: Colors.white,
                        appBar: AppBar(title: Text(context.t('reviews.title'))),
                        body: ListView(padding: const EdgeInsets.all(16), children: [for (final r in reviews) _ReviewTile(r)]),
                      ),
                    ),
                  ),
                  child: Text(context.t('reviews.seeAll', {'n': '$count'})),
                ),
            ],
          ],
        );
      },
    );
  }

  Widget _bottomBar(Product p) {
    return Container(
      decoration: const BoxDecoration(
        color: Colors.white,
        boxShadow: [BoxShadow(color: Color(0x1A000000), blurRadius: 16)],
      ),
      padding: EdgeInsets.fromLTRB(16, 12, 16, 12 + MediaQuery.paddingOf(context).bottom),
      child: Row(
        children: [
          Container(
            height: 54,
            decoration: BoxDecoration(color: Brand.surface, borderRadius: BorderRadius.circular(16)),
            child: Row(
              children: [
                IconButton(onPressed: _qty > 1 ? () => setState(() => _qty--) : null, icon: const Icon(Icons.remove_rounded)),
                SizedBox(
                  width: 28,
                  child: Text(
                    '$_qty',
                    textAlign: TextAlign.center,
                    style: const TextStyle(fontSize: 18, fontWeight: FontWeight.w900),
                  ),
                ),
                IconButton(onPressed: () => setState(() => _qty++), icon: const Icon(Icons.add_rounded)),
              ],
            ),
          ),
          const SizedBox(width: 12),
          Expanded(
            child: FilledButton(
              style: FilledButton.styleFrom(backgroundColor: Brand.amber, foregroundColor: Brand.navy),
              onPressed: _busy || !p.saleable ? null : () => _add(p),
              child: _busy
                  ? const SizedBox(width: 22, height: 22, child: CircularProgressIndicator(strokeWidth: 2.4, color: Brand.navy))
                  : Text(
                      context.t(p.saleable ? 'product.add' : 'product.soldOut'),
                      style: const TextStyle(fontWeight: FontWeight.w900),
                    ),
            ),
          ),
        ],
      ),
    );
  }
}

class _ReviewTile extends StatelessWidget {
  const _ReviewTile(this.review);

  final Review review;

  @override
  Widget build(BuildContext context) {
    final d = review.createdAt;
    return Container(
      margin: const EdgeInsets.only(top: 10),
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(
        borderRadius: BorderRadius.circular(16),
        border: Border.all(color: Brand.line),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              CircleAvatar(
                radius: 15,
                backgroundColor: Brand.amberSoft,
                child: Text(
                  review.name.isEmpty ? '?' : review.name.characters.first.toUpperCase(),
                  style: const TextStyle(fontWeight: FontWeight.w800, color: Brand.navy),
                ),
              ),
              const SizedBox(width: 10),
              Expanded(
                child: Text(
                  review.name.isEmpty ? context.t('reviews.customer') : review.name,
                  style: const TextStyle(fontWeight: FontWeight.w700),
                ),
              ),
              if (d != null)
                Text(
                  '${d.day.toString().padLeft(2, '0')}/${d.month.toString().padLeft(2, '0')}/${d.year}',
                  style: const TextStyle(color: Brand.grey, fontSize: 12),
                ),
            ],
          ),
          const SizedBox(height: 8),
          StarRating(review.rating.toDouble(), size: 15),
          if (review.title.isNotEmpty) ...[
            const SizedBox(height: 6),
            Text(review.title, style: const TextStyle(fontWeight: FontWeight.w800)),
          ],
          if (review.comment.isNotEmpty) ...[
            const SizedBox(height: 4),
            Text(review.comment, style: const TextStyle(height: 1.45, color: Color(0xFF3B4252))),
          ],
        ],
      ),
    );
  }
}

/// Bottom sheet to rate a product and write a review.
class _ReviewSheet extends StatefulWidget {
  const _ReviewSheet({required this.productId});

  final int productId;

  @override
  State<_ReviewSheet> createState() => _ReviewSheetState();
}

class _ReviewSheetState extends State<_ReviewSheet> {
  final _title = TextEditingController();
  final _comment = TextEditingController();
  int _rating = 0;
  bool _busy = false;
  String? _error;

  @override
  void dispose() {
    _title.dispose();
    _comment.dispose();
    super.dispose();
  }

  Future<void> _send() async {
    if (_rating == 0 || _comment.text.trim().isEmpty) {
      setState(() => _error = context.tr('reviews.required'));
      return;
    }
    setState(() {
      _busy = true;
      _error = null;
    });
    try {
      await context.read<AppState>().submitReview(
        productId: widget.productId,
        rating: _rating,
        title: _title.text.trim().isEmpty ? context.tr('reviews.stars.$_rating') : _title.text,
        comment: _comment.text,
      );
      if (mounted) Navigator.of(context).pop(true);
    } catch (e) {
      if (mounted) setState(() => _error = errorText(context, e));
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: EdgeInsets.fromLTRB(20, 0, 20, 20 + MediaQuery.viewInsetsOf(context).bottom),
      child: Column(
        mainAxisSize: MainAxisSize.min,
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(context.t('reviews.write'), style: const TextStyle(fontSize: 20, fontWeight: FontWeight.w900)),
          const SizedBox(height: 14),
          Center(
            child: Row(
              mainAxisSize: MainAxisSize.min,
              children: [
                for (var i = 1; i <= 5; i++)
                  IconButton(
                    iconSize: 38,
                    onPressed: () {
                      HapticFeedback.selectionClick();
                      setState(() => _rating = i);
                    },
                    icon: Icon(i <= _rating ? Icons.star_rounded : Icons.star_outline_rounded, color: Brand.amberDeep),
                  ),
              ],
            ),
          ),
          if (_rating > 0)
            Center(
              child: Text(context.t('reviews.stars.$_rating'), style: const TextStyle(fontWeight: FontWeight.w700)),
            ),
          const SizedBox(height: 14),
          TextField(
            controller: _title,
            decoration: InputDecoration(labelText: context.t('reviews.titleField')),
          ),
          const SizedBox(height: 12),
          TextField(
            controller: _comment,
            minLines: 3,
            maxLines: 6,
            decoration: InputDecoration(labelText: context.t('reviews.comment'), alignLabelWithHint: true),
          ),
          if (_error != null)
            Padding(
              padding: const EdgeInsets.only(top: 10),
              child: Text(_error!, style: const TextStyle(color: Brand.sale)),
            ),
          const SizedBox(height: 8),
          Text(context.t('reviews.moderated'), style: const TextStyle(color: Brand.grey, fontSize: 12)),
          const SizedBox(height: 14),
          FilledButton(
            style: FilledButton.styleFrom(backgroundColor: Brand.amber, foregroundColor: Brand.navy),
            onPressed: _busy ? null : _send,
            child: _busy
                ? const SizedBox(width: 22, height: 22, child: CircularProgressIndicator(strokeWidth: 2.4, color: Brand.navy))
                : Text(context.t('reviews.send')),
          ),
        ],
      ),
    );
  }
}

class _Perk extends StatelessWidget {
  const _Perk(this.icon, this.label);

  final IconData icon;
  final String label;

  @override
  Widget build(BuildContext context) => Expanded(
    child: Column(
      children: [
        Container(
          padding: const EdgeInsets.all(10),
          decoration: BoxDecoration(color: Brand.surface, borderRadius: BorderRadius.circular(14)),
          child: Icon(icon, color: Brand.navy, size: 22),
        ),
        const SizedBox(height: 6),
        Text(
          label,
          textAlign: TextAlign.center,
          style: const TextStyle(fontSize: 11.5, fontWeight: FontWeight.w700),
        ),
      ],
    ),
  );
}
