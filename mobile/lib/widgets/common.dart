import 'package:cached_network_image/cached_network_image.dart';
import 'package:flutter/material.dart';

import '../api/api_client.dart';
import '../l10n/strings.dart';
import '../models/models.dart';
import '../theme.dart';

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

/// Shows a spinner, an error with retry, or the built content for a future.
class AsyncView<T> extends StatelessWidget {
  const AsyncView({super.key, required this.future, required this.builder, required this.onRetry});

  final Future<T> future;
  final Widget Function(BuildContext, T) builder;
  final VoidCallback onRetry;

  @override
  Widget build(BuildContext context) {
    return FutureBuilder<T>(
      future: future,
      builder: (context, snap) {
        if (snap.connectionState != ConnectionState.done) {
          return const Center(child: Padding(padding: EdgeInsets.all(32), child: CircularProgressIndicator()));
        }
        if (snap.hasError) {
          return Center(
            child: Padding(
              padding: const EdgeInsets.all(24),
              child: Column(mainAxisSize: MainAxisSize.min, children: [
                Text(errorText(context, snap.error!), textAlign: TextAlign.center),
                const SizedBox(height: 12),
                TextButton(onPressed: onRetry, child: Text(context.t('retry'))),
              ]),
            ),
          );
        }
        return builder(context, snap.data as T);
      },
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
      placeholder: (_, _) => const ColoredBox(color: Color(0xFFF1F5F9)),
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
    final style = TextStyle(fontSize: large ? 22 : 15, fontWeight: FontWeight.w700, color: Brand.navy);
    return Wrap(crossAxisAlignment: WrapCrossAlignment.center, spacing: 6, children: [
      Text(product.displayPrice, style: style),
      if (product.onSale)
        Text(
          product.formattedPrice,
          style: TextStyle(fontSize: large ? 15 : 12, color: Brand.grey, decoration: TextDecoration.lineThrough),
        ),
    ]);
  }
}

class DiscountBadge extends StatelessWidget {
  const DiscountBadge(this.percent, {super.key});

  final int percent;

  @override
  Widget build(BuildContext context) => Container(
        padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
        decoration: BoxDecoration(color: Brand.sale, borderRadius: BorderRadius.circular(6)),
        child: Text('-$percent%', style: const TextStyle(color: Colors.white, fontWeight: FontWeight.bold, fontSize: 12)),
      );
}

class ProductCard extends StatelessWidget {
  const ProductCard(this.product, {super.key, required this.onTap});

  final Product product;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    return Card(
      clipBehavior: Clip.antiAlias,
      child: InkWell(
        onTap: onTap,
        child: Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
          Expanded(
            child: Stack(children: [
              Positioned.fill(child: Padding(padding: const EdgeInsets.all(8), child: NetImage(product.imageUrl))),
              if (product.onSale) PositionedDirectional(top: 8, start: 8, child: DiscountBadge(product.discountPercent)),
            ]),
          ),
          Padding(
            padding: const EdgeInsets.fromLTRB(10, 4, 10, 10),
            child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
              Text(product.name, maxLines: 2, overflow: TextOverflow.ellipsis, style: const TextStyle(fontWeight: FontWeight.w600)),
              const SizedBox(height: 4),
              PriceText(product),
            ]),
          ),
        ]),
      ),
    );
  }
}

/// Two-column grid of product cards.
class ProductGrid extends StatelessWidget {
  const ProductGrid({super.key, required this.products, required this.onTap, this.shrinkWrap = false, this.controller});

  final List<Product> products;
  final void Function(Product) onTap;
  final bool shrinkWrap;
  final ScrollController? controller;

  @override
  Widget build(BuildContext context) {
    return GridView.builder(
      controller: controller,
      shrinkWrap: shrinkWrap,
      physics: shrinkWrap ? const NeverScrollableScrollPhysics() : null,
      padding: const EdgeInsets.all(12),
      gridDelegate: const SliverGridDelegateWithFixedCrossAxisCount(
        crossAxisCount: 2,
        childAspectRatio: 0.66,
        crossAxisSpacing: 10,
        mainAxisSpacing: 10,
      ),
      itemCount: products.length,
      itemBuilder: (_, i) => ProductCard(products[i], onTap: () => onTap(products[i])),
    );
  }
}
