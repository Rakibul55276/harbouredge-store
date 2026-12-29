import 'dart:async';

import 'package:cached_network_image/cached_network_image.dart';
import 'package:flutter/foundation.dart';
import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:provider/provider.dart';

import '../api/api_client.dart';
import '../l10n/strings.dart';
import '../models/models.dart';
import '../state/app_state.dart';
import '../theme.dart';

/// Lets a screen reload quietly whenever the app asks for fresh data (app reopened, or every few minutes).
mixin LiveRefresh<T extends StatefulWidget> on State<T> {
  int? _seenTick;

  /// Called when fresh data is wanted; reload without showing a loading state.
  void onLiveRefresh();

  @override
  void didChangeDependencies() {
    super.didChangeDependencies();
    final tick = context.select<AppState, int>((a) => a.liveTick);
    if (_seenTick != null && tick != _seenTick) {
      WidgetsBinding.instance.addPostFrameCallback((_) {
        if (mounted) onLiveRefresh();
      });
    }
    _seenTick = tick;
  }
}

/// Swaps a screen's future for new data only once it arrives, so a quiet refresh never flashes a skeleton.
void swapWhenLoaded<D>(State state, Future<D> next, void Function(Future<D>) assign) {
  next.then((data) {
    if (state.mounted) {
      // ignore: invalid_use_of_protected_member
      state.setState(() => assign(SynchronousFuture<D>(data)));
    }
  }).catchError((_) {});
}

/// Customer-facing text for an error from the API.
String errorText(BuildContext context, Object error) {
  if (error is ApiException) {
    if (error.status == 0) return context.tr('error.network');
    if (error.errors.isNotEmpty) return error.errors.values.first.first;
    if (error.message.isNotEmpty && error.message != 'error') return error.message;
  }
  return context.tr('error.generic');
}

void showError(BuildContext context, Object error) {
  ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(errorText(context, error))));
}

/// Shows a loading placeholder, an error with retry, or the built content for a future.
class AsyncView<T> extends StatelessWidget {
  const AsyncView({super.key, required this.future, required this.builder, required this.onRetry, this.loading});

  final Future<T> future;
  final Widget Function(BuildContext, T) builder;
  final VoidCallback onRetry;

  /// Placeholder while loading (a skeleton); a spinner when null.
  final Widget? loading;

  @override
  Widget build(BuildContext context) {
    return FutureBuilder<T>(
      future: future,
      builder: (context, snap) {
        if (snap.connectionState != ConnectionState.done) {
          return loading ?? const Center(child: Padding(padding: EdgeInsets.all(32), child: CircularProgressIndicator()));
        }
        if (snap.hasError) {
          return EmptyState(
            icon: Icons.wifi_off_rounded,
            title: errorText(context, snap.error!),
            action: context.t('retry'),
            onAction: onRetry,
          );
        }
        return builder(context, snap.data as T);
      },
    );
  }
}

/// Friendly empty / error screen with an illustration-style icon and one action.
class EmptyState extends StatelessWidget {
  const EmptyState({super.key, required this.icon, required this.title, this.subtitle, this.action, this.onAction});

  final IconData icon;
  final String title;
  final String? subtitle;
  final String? action;
  final VoidCallback? onAction;

  @override
  Widget build(BuildContext context) {
    return Center(
      child: SingleChildScrollView(
        padding: const EdgeInsets.all(32),
        child: Column(mainAxisSize: MainAxisSize.min, children: [
          Container(
            width: 112,
            height: 112,
            decoration: const BoxDecoration(color: Brand.amberSoft, shape: BoxShape.circle),
            child: Icon(icon, size: 52, color: Brand.amberDeep),
          ),
          const SizedBox(height: 20),
          Text(title, textAlign: TextAlign.center, style: const TextStyle(fontSize: 18, fontWeight: FontWeight.w800)),
          if (subtitle != null) ...[
            const SizedBox(height: 8),
            Text(subtitle!, textAlign: TextAlign.center, style: const TextStyle(color: Brand.grey, height: 1.4)),
          ],
          if (action != null) ...[
            const SizedBox(height: 22),
            SizedBox(width: 220, child: FilledButton(onPressed: onAction, child: Text(action!))),
          ],
        ]),
      ),
    );
  }
}

class NetImage extends StatelessWidget {
  const NetImage(this.url, {super.key, this.fit = BoxFit.contain});

  final String? url;
  final BoxFit fit;

  @override
  Widget build(BuildContext context) {
    if (url == null || url!.isEmpty) {
      return const ColoredBox(color: Color(0xFFF1F5F9), child: Center(child: Icon(Icons.inventory_2_outlined, color: Brand.grey)));
    }
    return CachedNetworkImage(
      imageUrl: url!,
      fit: fit,
      fadeInDuration: const Duration(milliseconds: 200),
      placeholder: (_, _) => const ColoredBox(color: Color(0xFFF7F8FA)),
      errorWidget: (_, _, _) => const ColoredBox(color: Color(0xFFF1F5F9), child: Icon(Icons.broken_image_outlined)),
    );
  }
}

class PriceText extends StatelessWidget {
  const PriceText(this.product, {super.key, this.large = false});

  final Product product;
  final bool large;

  @override
  Widget build(BuildContext context) {
    final style = TextStyle(
      fontSize: large ? 24 : 15,
      fontWeight: FontWeight.w800,
      color: product.onSale ? Brand.sale : Brand.navy,
    );
    return Wrap(crossAxisAlignment: WrapCrossAlignment.center, spacing: 6, children: [
      Text(product.displayPrice, style: style),
      if (product.onSale)
        Text(
          product.formattedPrice,
          style: TextStyle(fontSize: large ? 15 : 11.5, color: Brand.grey, decoration: TextDecoration.lineThrough),
        ),
    ]);
  }
}

class DiscountBadge extends StatelessWidget {
  const DiscountBadge(this.percent, {super.key});

  final int percent;

  @override
  Widget build(BuildContext context) => Container(
        padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
        decoration: BoxDecoration(color: Brand.sale, borderRadius: BorderRadius.circular(8)),
        child: Text('-$percent%', style: const TextStyle(color: Colors.white, fontWeight: FontWeight.w800, fontSize: 11.5)),
      );
}

/// Heart toggle that saves a product on this phone.
class FavouriteButton extends StatelessWidget {
  const FavouriteButton(this.productId, {super.key, this.size = 20});

  final int productId;
  final double size;

  @override
  Widget build(BuildContext context) {
    final app = context.watch<AppState>();
    final on = app.isFavourite(productId);
    return Material(
      color: Colors.white,
      shape: const CircleBorder(),
      elevation: 1.5,
      shadowColor: const Color(0x330F1B2D),
      child: InkWell(
        customBorder: const CircleBorder(),
        onTap: () {
          HapticFeedback.selectionClick();
          app.toggleFavourite(productId);
          ScaffoldMessenger.of(context)
            ..hideCurrentSnackBar()
            ..showSnackBar(SnackBar(
              duration: const Duration(milliseconds: 1400),
              content: Text(context.tr(on ? 'fav.removed' : 'fav.added')),
            ));
        },
        child: Padding(
          padding: const EdgeInsets.all(7),
          child: AnimatedSwitcher(
            duration: const Duration(milliseconds: 200),
            transitionBuilder: (c, a) => ScaleTransition(scale: a, child: c),
            child: Icon(
              on ? Icons.favorite_rounded : Icons.favorite_border_rounded,
              key: ValueKey(on),
              size: size,
              color: on ? Brand.sale : Brand.navy,
            ),
          ),
        ),
      ),
    );
  }
}

/// Delivery-app style "+" button that turns into a − 2 + stepper once the product is in the cart.
class QuickAddButton extends StatelessWidget {
  const QuickAddButton(this.product, {super.key, this.large = false, this.onChoose});

  final Product product;
  final bool large;

  /// Opens the product to pick a size or colour (configurable products cannot be quick-added).
  final VoidCallback? onChoose;

  Future<void> _do(BuildContext context, Future<void> Function() action) async {
    HapticFeedback.lightImpact();
    try {
      await action();
    } catch (e) {
      if (context.mounted) showError(context, e);
    }
  }

  @override
  Widget build(BuildContext context) {
    final app = context.watch<AppState>();
    final qty = app.qtyInCart(product.id);
    final busy = app.busyProducts.contains(product.id);
    final h = large ? 48.0 : 34.0;
    if (product.type == 'configurable') {
      return Material(
        color: Brand.amber,
        borderRadius: BorderRadius.circular(h / 2),
        elevation: 0,
        child: InkWell(
          borderRadius: BorderRadius.circular(h / 2),
          onTap: onChoose,
          child: Container(
            height: h,
            padding: const EdgeInsets.symmetric(horizontal: 12),
            alignment: Alignment.center,
            child: Text(context.t('product.choose'),
                style: const TextStyle(color: Brand.navy, fontWeight: FontWeight.w800, fontSize: 12.5)),
          ),
        ),
      );
    }
    if (!product.saleable) {
      return Container(
        height: h,
        padding: const EdgeInsets.symmetric(horizontal: 10),
        alignment: Alignment.center,
        decoration: BoxDecoration(color: Brand.surface, borderRadius: BorderRadius.circular(h / 2)),
        child: Text(context.t('product.soldOut'), style: const TextStyle(color: Brand.grey, fontSize: 12, fontWeight: FontWeight.w700)),
      );
    }
    return AnimatedContainer(
      duration: const Duration(milliseconds: 220),
      curve: Curves.easeOut,
      height: h,
      decoration: BoxDecoration(
        color: qty > 0 ? Brand.navy : Brand.amber,
        borderRadius: BorderRadius.circular(h / 2),
        boxShadow: Brand.shadow,
      ),
      child: qty == 0
          ? _round(h, busy ? null : () => _do(context, () => app.increment(product.id)),
              busy ? _spinner(Brand.navy) : const Icon(Icons.add_rounded, color: Brand.navy))
          : Row(mainAxisSize: MainAxisSize.min, children: [
              _round(h, busy ? null : () => _do(context, () => app.decrement(product.id)),
                  Icon(qty == 1 ? Icons.delete_outline_rounded : Icons.remove_rounded, color: Colors.white, size: large ? 22 : 18)),
              SizedBox(
                width: large ? 30 : 20,
                child: busy
                    ? Center(child: _spinner(Colors.white))
                    : Text('$qty',
                        textAlign: TextAlign.center,
                        style: TextStyle(color: Colors.white, fontWeight: FontWeight.w800, fontSize: large ? 17 : 14)),
              ),
              _round(h, busy ? null : () => _do(context, () => app.increment(product.id)),
                  Icon(Icons.add_rounded, color: Colors.white, size: large ? 22 : 18)),
            ]),
    );
  }

  Widget _spinner(Color c) => SizedBox(width: 14, height: 14, child: CircularProgressIndicator(strokeWidth: 2, color: c));

  Widget _round(double h, VoidCallback? onTap, Widget child) => InkWell(
        borderRadius: BorderRadius.circular(h / 2),
        onTap: onTap,
        child: SizedBox(width: h, height: h, child: Center(child: child)),
      );
}

class ProductCard extends StatelessWidget {
  const ProductCard(this.product, {super.key, required this.onTap, this.width});

  final Product product;
  final VoidCallback onTap;
  final double? width;

  @override
  Widget build(BuildContext context) {
    final card = Container(
      decoration: BoxDecoration(color: Colors.white, borderRadius: BorderRadius.circular(18), border: Border.all(color: Brand.line)),
      clipBehavior: Clip.antiAlias,
      child: Material(
        color: Colors.transparent,
        child: InkWell(
          onTap: onTap,
          child: Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
            Expanded(
              child: Stack(children: [
                Positioned.fill(
                  child: Container(
                    color: const Color(0xFFFAFBFC),
                    padding: const EdgeInsets.all(12),
                    child: NetImage(product.imageUrl),
                  ),
                ),
                if (product.onSale) PositionedDirectional(top: 8, start: 8, child: DiscountBadge(product.discountPercent)),
                PositionedDirectional(top: 6, end: 6, child: FavouriteButton(product.id, size: 18)),
                PositionedDirectional(bottom: 8, end: 8, child: QuickAddButton(product, onChoose: onTap)),
              ]),
            ),
            Padding(
              padding: const EdgeInsets.fromLTRB(12, 8, 12, 12),
              child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                Text(product.name,
                    maxLines: 2,
                    overflow: TextOverflow.ellipsis,
                    style: const TextStyle(fontWeight: FontWeight.w600, fontSize: 13.5, height: 1.25)),
                const SizedBox(height: 4),
                _CardRating(product.id),
                PriceText(product),
                _CardDeal(product.id),
              ]),
            ),
          ]),
        ),
      ),
    );
    return width == null ? card : SizedBox(width: width, child: card);
  }
}

/// Two-column grid of product cards.
class ProductGrid extends StatelessWidget {
  const ProductGrid({super.key, required this.products, required this.onTap, this.shrinkWrap = false, this.controller, this.footer});

  final List<Product> products;
  final void Function(Product) onTap;
  final bool shrinkWrap;
  final ScrollController? controller;
  final Widget? footer;

  @override
  Widget build(BuildContext context) {
    requestExtras(context, products);
    final grid = SliverPadding(
      padding: const EdgeInsets.fromLTRB(16, 8, 16, 16),
      sliver: SliverGrid.builder(
        gridDelegate: productGridDelegate,
        itemCount: products.length,
        itemBuilder: (_, i) => ProductCard(products[i], onTap: () => onTap(products[i])),
      ),
    );
    return CustomScrollView(
      controller: controller,
      shrinkWrap: shrinkWrap,
      physics: shrinkWrap ? const NeverScrollableScrollPhysics() : const AlwaysScrollableScrollPhysics(),
      slivers: [grid, if (footer != null) SliverToBoxAdapter(child: footer)],
    );
  }
}

const productGridDelegate = SliverGridDelegateWithFixedCrossAxisCount(
  crossAxisCount: 2,
  childAspectRatio: 0.6,
  crossAxisSpacing: 12,
  mainAxisSpacing: 12,
);

/// Asks for stars and deal timers of [products] once the frame is drawn (cached, so repeat calls are cheap).
void requestExtras(BuildContext context, List<Product> products) {
  if (products.isEmpty) return;
  final app = context.read<AppState>();
  WidgetsBinding.instance.addPostFrameCallback((_) => app.loadExtras(products.map((p) => p.id)));
}

/// Section title with an optional "See all" link.
class SectionHeader extends StatelessWidget {
  const SectionHeader(this.title, {super.key, this.subtitle, this.onSeeAll, this.badge});

  final String title;
  final String? subtitle;
  final VoidCallback? onSeeAll;

  /// Shown under the title instead of [subtitle] when set (e.g. a deal timer).
  final Widget? badge;

  @override
  Widget build(BuildContext context) => Padding(
        padding: const EdgeInsets.fromLTRB(16, 22, 8, 10),
        child: Row(crossAxisAlignment: CrossAxisAlignment.end, children: [
          Expanded(
            child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
              Text(title, style: const TextStyle(fontSize: 19, fontWeight: FontWeight.w800)),
              if (badge != null)
                Padding(padding: const EdgeInsets.only(top: 4), child: badge)
              else if (subtitle != null)
                Padding(
                  padding: const EdgeInsets.only(top: 2),
                  child: Text(subtitle!, style: const TextStyle(color: Brand.grey, fontSize: 13)),
                ),
            ]),
          ),
          if (onSeeAll != null)
            TextButton(
              onPressed: onSeeAll,
              child: Row(mainAxisSize: MainAxisSize.min, children: [
                Text(context.t('home.seeAll')),
                const Icon(Icons.chevron_right_rounded, size: 20),
              ]),
            ),
        ]),
      );
}

/// Grey pulsing box used to sketch content while it loads.
class Skeleton extends StatefulWidget {
  const Skeleton({super.key, this.width, this.height, this.radius = 14});

  final double? width;
  final double? height;
  final double radius;

  @override
  State<Skeleton> createState() => _SkeletonState();
}

class _SkeletonState extends State<Skeleton> with SingleTickerProviderStateMixin {
  late final _c = AnimationController(vsync: this, duration: const Duration(milliseconds: 900))..repeat(reverse: true);

  @override
  void dispose() {
    _c.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) => FadeTransition(
        opacity: Tween(begin: 0.45, end: 1.0).animate(_c),
        child: Container(
          width: widget.width,
          height: widget.height,
          decoration: BoxDecoration(color: const Color(0xFFE6EAF0), borderRadius: BorderRadius.circular(widget.radius)),
        ),
      );
}

/// Skeleton for a two-column product grid.
class GridSkeleton extends StatelessWidget {
  const GridSkeleton({super.key, this.count = 6, this.shrinkWrap = false});

  final int count;
  final bool shrinkWrap;

  @override
  Widget build(BuildContext context) => GridView.builder(
        shrinkWrap: shrinkWrap,
        physics: shrinkWrap ? const NeverScrollableScrollPhysics() : null,
        padding: const EdgeInsets.fromLTRB(16, 8, 16, 16),
        gridDelegate: productGridDelegate,
        itemCount: count,
        itemBuilder: (_, _) => const Skeleton(radius: 18),
      );
}

/// Floating "View cart" bar shown above the bottom navigation while the cart has items.
class CartBar extends StatelessWidget {
  const CartBar({super.key, required this.onTap});

  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    final cart = context.watch<AppState>().cart;
    final show = cart != null && !cart.isEmpty;
    return AnimatedSwitcher(
      duration: const Duration(milliseconds: 250),
      transitionBuilder: (c, a) => SizeTransition(sizeFactor: a, child: FadeTransition(opacity: a, child: c)),
      child: !show
          ? const SizedBox.shrink()
          : Padding(
              key: const ValueKey('bar'),
              padding: const EdgeInsets.fromLTRB(12, 0, 12, 10),
              child: Material(
                color: Brand.navy,
                borderRadius: BorderRadius.circular(18),
                elevation: 6,
                shadowColor: const Color(0x550F1B2D),
                child: InkWell(
                  borderRadius: BorderRadius.circular(18),
                  onTap: onTap,
                  child: Padding(
                    padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 12),
                    child: Row(children: [
                      Container(
                        padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 5),
                        decoration: BoxDecoration(color: Brand.amber, borderRadius: BorderRadius.circular(10)),
                        child: Text('${cart.itemsQty}', style: const TextStyle(color: Brand.navy, fontWeight: FontWeight.w900)),
                      ),
                      const SizedBox(width: 12),
                      Text(context.t('cart.view'),
                          style: const TextStyle(color: Colors.white, fontWeight: FontWeight.w800, fontSize: 16)),
                      const Spacer(),
                      Text(cart.formattedGrandTotal,
                          style: const TextStyle(color: Colors.white, fontWeight: FontWeight.w800, fontSize: 16)),
                      const SizedBox(width: 4),
                      const Icon(Icons.chevron_right_rounded, color: Brand.amber),
                    ]),
                  ),
                ),
              ),
            ),
    );
  }
}


/// Stars and review count under a card's name, when the product has reviews.
class _CardRating extends StatelessWidget {
  const _CardRating(this.productId);

  final int productId;

  @override
  Widget build(BuildContext context) {
    final extra = context.select<AppState, ProductExtra?>((a) => a.extraFor(productId));
    if (extra == null || extra.reviews == 0) return const SizedBox(height: 2);
    return Padding(
      padding: const EdgeInsets.only(bottom: 3),
      child: Row(children: [
        const Icon(Icons.star_rounded, size: 15, color: Brand.amberDeep),
        const SizedBox(width: 2),
        Text(extra.rating.toStringAsFixed(1), style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 12)),
        const SizedBox(width: 3),
        Text('(${extra.reviews})', style: const TextStyle(color: Brand.grey, fontSize: 11.5)),
      ]),
    );
  }
}

/// "Ends in …" timer under a card's price while a dated sale runs.
class _CardDeal extends StatelessWidget {
  const _CardDeal(this.productId);

  final int productId;

  @override
  Widget build(BuildContext context) {
    final ends = context.select<AppState, DateTime?>((a) => a.extraFor(productId)?.dealEndsAt);
    if (ends == null) return const SizedBox.shrink();
    return Padding(padding: const EdgeInsets.only(top: 5), child: DealCountdown(ends, compact: true));
  }
}

/// Five stars, filled up to [rating] (halves shown).
class StarRating extends StatelessWidget {
  const StarRating(this.rating, {super.key, this.size = 18});

  final double rating;
  final double size;

  @override
  Widget build(BuildContext context) => Row(
        mainAxisSize: MainAxisSize.min,
        children: List.generate(5, (i) {
          final fill = rating - i;
          final icon = fill >= 0.75 ? Icons.star_rounded : (fill >= 0.25 ? Icons.star_half_rounded : Icons.star_outline_rounded);
          return Icon(icon, size: size, color: Brand.amberDeep);
        }),
      );
}

/// Live countdown to the end of a sale: "Ends in 2d 04:12:09".
class DealCountdown extends StatefulWidget {
  const DealCountdown(this.endsAt, {super.key, this.compact = false, this.onDark = false});

  final DateTime endsAt;
  final bool compact;
  final bool onDark;

  @override
  State<DealCountdown> createState() => _DealCountdownState();
}

class _DealCountdownState extends State<DealCountdown> {
  Timer? _timer;

  @override
  void initState() {
    super.initState();
    _timer = Timer.periodic(const Duration(seconds: 1), (_) {
      if (mounted) setState(() {});
    });
  }

  @override
  void dispose() {
    _timer?.cancel();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final left = widget.endsAt.difference(DateTime.now());
    if (left.isNegative) return const SizedBox.shrink();
    String two(int n) => n.toString().padLeft(2, '0');
    final clock = '${two(left.inHours % 24)}:${two(left.inMinutes % 60)}:${two(left.inSeconds % 60)}';
    final time = left.inDays > 0 ? '${context.t('deal.days', {'n': '${left.inDays}'})} $clock' : clock;
    final fg = widget.onDark ? Colors.white : Brand.sale;
    return Container(
      padding: EdgeInsets.symmetric(horizontal: widget.compact ? 6 : 10, vertical: widget.compact ? 2 : 5),
      decoration: BoxDecoration(
        color: widget.onDark ? Colors.white.withValues(alpha: 0.18) : const Color(0xFFFFF1F2),
        borderRadius: BorderRadius.circular(8),
      ),
      child: Row(mainAxisSize: MainAxisSize.min, children: [
        Icon(Icons.timer_outlined, size: widget.compact ? 13 : 16, color: fg),
        const SizedBox(width: 4),
        Flexible(
          child: Text(
            widget.compact ? time : context.t('deal.endsIn', {'time': time}),
            maxLines: 1,
            overflow: TextOverflow.ellipsis,
            style: TextStyle(
              color: fg,
              fontWeight: FontWeight.w800,
              fontSize: widget.compact ? 11 : 13,
              fontFeatures: const [FontFeature.tabularFigures()],
            ),
          ),
        ),
      ]),
    );
  }
}
