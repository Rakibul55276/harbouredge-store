import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../l10n/strings.dart';
import '../models/models.dart';
import '../state/app_state.dart';
import '../theme.dart';
import '../widgets/common.dart';
import '../widgets/whatsapp.dart';
import 'cart_screen.dart';

/// Material icon for each HarbourEdge category (by name, so it survives id changes).
IconData categoryIcon(String name) {
  final n = name.toLowerCase();
  if (n.contains('foot') || n.contains('قدم')) return Icons.hiking;
  if (n.contains('cloth') || n.contains('ملابس')) return Icons.checkroom;
  if (n.contains('eye') || n.contains('عين')) return Icons.visibility;
  if (n.contains('head') || n.contains('رأس')) return Icons.construction;
  if (n.contains('hand') || n.contains('يد')) return Icons.back_hand_outlined;
  if (n.contains('hearing') || n.contains('سمع')) return Icons.hearing;
  if (n.contains('respir') || n.contains('تنفس')) return Icons.masks_outlined;
  if (n.contains('fall') || n.contains('سقوط')) return Icons.height;
  if (n.contains('visib') || n.contains('رؤية')) return Icons.traffic;
  if (n.contains('weld') || n.contains('لحام')) return Icons.local_fire_department_outlined;
  return Icons.shield_outlined;
}

void openProduct(BuildContext context, Product p) =>
    Navigator.of(context).push(MaterialPageRoute(builder: (_) => ProductScreen(productId: p.id, title: p.name)));

void openProducts(BuildContext context, {String? title, int? categoryId, String? query}) => Navigator.of(context).push(
      MaterialPageRoute(builder: (_) => ProductListScreen(title: title, categoryId: categoryId, query: query)),
    );

class SearchField extends StatelessWidget {
  const SearchField({super.key});

  @override
  Widget build(BuildContext context) {
    return TextField(
      textInputAction: TextInputAction.search,
      decoration: InputDecoration(hintText: context.t('search.hint'), prefixIcon: const Icon(Icons.search)),
      onSubmitted: (q) {
        if (q.trim().isNotEmpty) openProducts(context, title: q.trim(), query: q.trim());
      },
    );
  }
}

class HomeScreen extends StatefulWidget {
  const HomeScreen({super.key});

  @override
  State<HomeScreen> createState() => _HomeScreenState();
}

class _HomeScreenState extends State<HomeScreen> {
  late Future<(List<Category>, List<Product>)> _future;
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

  Future<(List<Category>, List<Product>)> _load() async {
    final app = context.read<AppState>();
    final results = await Future.wait([app.categories(), app.products(featured: true)]);
    return (results[0] as List<Category>, (results[1] as dynamic).items as List<Product>);
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: Text(context.t('app.title'), style: const TextStyle(fontWeight: FontWeight.bold))),
      body: RefreshIndicator(
        onRefresh: () async => setState(() => _future = _load()),
        child: AsyncView<(List<Category>, List<Product>)>(
          future: _future,
          onRetry: () => setState(() => _future = _load()),
          builder: (context, data) => ListView(children: [
            Container(
              color: Brand.navy,
              padding: const EdgeInsets.fromLTRB(16, 4, 16, 20),
              child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                const SearchField(),
                const SizedBox(height: 16),
                Text(context.t('home.banner'),
                    style: const TextStyle(color: Colors.white, fontSize: 20, fontWeight: FontWeight.bold)),
                const SizedBox(height: 6),
                Text(context.t('home.banner.sub'), style: const TextStyle(color: Brand.amber)),
              ]),
            ),
            _Heading(context.t('home.categories')),
            SizedBox(
              height: 108,
              child: ListView.separated(
                scrollDirection: Axis.horizontal,
                padding: const EdgeInsets.symmetric(horizontal: 12),
                itemCount: data.$1.length,
                separatorBuilder: (_, _) => const SizedBox(width: 10),
                itemBuilder: (_, i) => _CategoryChip(data.$1[i]),
              ),
            ),
            _Heading(context.t('home.featured')),
            ProductGrid(products: data.$2, shrinkWrap: true, onTap: (p) => openProduct(context, p)),
          ]),
        ),
      ),
    );
  }
}

class _Heading extends StatelessWidget {
  const _Heading(this.text);

  final String text;

  @override
  Widget build(BuildContext context) => Padding(
        padding: const EdgeInsets.fromLTRB(16, 18, 16, 8),
        child: Text(text, style: const TextStyle(fontSize: 18, fontWeight: FontWeight.bold, color: Brand.navy)),
      );
}

class _CategoryChip extends StatelessWidget {
  const _CategoryChip(this.category);

  final Category category;

  @override
  Widget build(BuildContext context) {
    return InkWell(
      onTap: () => openProducts(context, title: category.name, categoryId: category.id),
      child: SizedBox(
        width: 84,
        child: Column(children: [
          CircleAvatar(
            radius: 30,
            backgroundColor: Brand.amberSoft,
            child: Icon(categoryIcon(category.name), color: Brand.navy, size: 28),
          ),
          const SizedBox(height: 6),
          Text(category.name, maxLines: 2, textAlign: TextAlign.center, style: const TextStyle(fontSize: 12)),
        ]),
      ),
    );
  }
}

class CategoriesScreen extends StatefulWidget {
  const CategoriesScreen({super.key});

  @override
  State<CategoriesScreen> createState() => _CategoriesScreenState();
}

class _CategoriesScreenState extends State<CategoriesScreen> {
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
      appBar: AppBar(title: Text(context.t('nav.categories'))),
      body: AsyncView<List<Category>>(
        future: _future,
        onRetry: () => setState(() => _future = context.read<AppState>().categories()),
        builder: (context, categories) => ListView.separated(
          padding: const EdgeInsets.all(12),
          itemCount: categories.length,
          separatorBuilder: (_, _) => const SizedBox(height: 8),
          itemBuilder: (_, i) {
            final c = categories[i];
            return Card(
              child: ListTile(
                leading: CircleAvatar(backgroundColor: Brand.amberSoft, child: Icon(categoryIcon(c.name), color: Brand.navy)),
                title: Text(c.name, style: const TextStyle(fontWeight: FontWeight.w600)),
                trailing: const Icon(Icons.chevron_right),
                onTap: () => openProducts(context, title: c.name, categoryId: c.id),
              ),
            );
          },
        ),
      ),
    );
  }
}

class ProductListScreen extends StatefulWidget {
  const ProductListScreen({super.key, this.title, this.categoryId, this.query});

  final String? title;
  final int? categoryId;
  final String? query;

  @override
  State<ProductListScreen> createState() => _ProductListScreenState();
}

class _ProductListScreenState extends State<ProductListScreen> {
  final _products = <Product>[];
  final _scroll = ScrollController();
  int _page = 0;
  bool _hasMore = true;
  bool _loading = false;
  Object? _error;

  @override
  void initState() {
    super.initState();
    _scroll.addListener(() {
      if (_scroll.position.pixels > _scroll.position.maxScrollExtent - 400) _loadMore();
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
      setState(() {
        _products.addAll(page.items);
        _page = page.page;
        _hasMore = page.hasMore && page.items.isNotEmpty;
      });
    } catch (e) {
      setState(() => _error = e);
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    Widget body;
    if (_products.isEmpty && _loading) {
      body = const Center(child: CircularProgressIndicator());
    } else if (_products.isEmpty && _error != null) {
      body = Center(
        child: Column(mainAxisSize: MainAxisSize.min, children: [
          Text(errorText(context, _error!)),
          TextButton(onPressed: _loadMore, child: Text(context.t('retry'))),
        ]),
      );
    } else if (_products.isEmpty) {
      body = Center(child: Text(context.t('products.empty')));
    } else {
      body = ProductGrid(products: _products, controller: _scroll, onTap: (p) => openProduct(context, p));
    }
    return Scaffold(appBar: AppBar(title: Text(widget.title ?? context.t('app.title'))), body: body);
  }
}

class ProductScreen extends StatefulWidget {
  const ProductScreen({super.key, required this.productId, required this.title});

  final int productId;
  final String title;

  @override
  State<ProductScreen> createState() => _ProductScreenState();
}

class _ProductScreenState extends State<ProductScreen> {
  late Future<Product> _future = context.read<AppState>().product(widget.productId);
  int _qty = 1;
  bool _busy = false;

  Future<void> _add({bool toCart = false}) async {
    setState(() => _busy = true);
    try {
      await context.read<AppState>().addToCart(widget.productId, _qty);
      if (!mounted) return;
      if (toCart) {
        Navigator.of(context).push(MaterialPageRoute(builder: (_) => const CartScreen(standalone: true)));
      } else {
        ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(context.tr('product.added'))));
      }
    } catch (e) {
      if (mounted) showError(context, e);
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: Text(widget.title, maxLines: 1, overflow: TextOverflow.ellipsis)),
      floatingActionButton: FutureBuilder<Product>(
        future: _future,
        builder: (context, snap) => WhatsAppButton(
          message: snap.hasData ? context.t('whatsapp.product', {'name': snap.data!.name, 'sku': snap.data!.sku}) : null,
        ),
      ),
      body: AsyncView<Product>(
        future: _future,
        onRetry: () => setState(() => _future = context.read<AppState>().product(widget.productId)),
        builder: (context, p) => ListView(padding: const EdgeInsets.all(16), children: [
          AspectRatio(
            aspectRatio: 1,
            child: Card(
              child: Stack(children: [
                PageView(
                  children: (p.images.isEmpty ? [p.imageUrl] : p.images)
                      .map((u) => Padding(padding: const EdgeInsets.all(16), child: NetImage(u)))
                      .toList(),
                ),
                if (p.onSale) PositionedDirectional(top: 12, start: 12, child: DiscountBadge(p.discountPercent)),
              ]),
            ),
          ),
          const SizedBox(height: 16),
          Text(p.name, style: const TextStyle(fontSize: 20, fontWeight: FontWeight.bold, color: Brand.navy)),
          const SizedBox(height: 4),
          Text('SKU ${p.sku}', style: const TextStyle(color: Brand.grey)),
          const SizedBox(height: 10),
          PriceText(p, large: true),
          Text(context.t('product.vat'), style: const TextStyle(color: Brand.grey, fontSize: 12)),
          if (p.shortDescription.isNotEmpty) ...[const SizedBox(height: 12), Text(p.shortDescription)],
          const SizedBox(height: 16),
          Row(children: [
            Text(context.t('product.qty'), style: const TextStyle(fontWeight: FontWeight.w600)),
            const Spacer(),
            IconButton.outlined(onPressed: _qty > 1 ? () => setState(() => _qty--) : null, icon: const Icon(Icons.remove)),
            Padding(
              padding: const EdgeInsets.symmetric(horizontal: 14),
              child: Text('$_qty', style: const TextStyle(fontSize: 18, fontWeight: FontWeight.bold)),
            ),
            IconButton.outlined(onPressed: () => setState(() => _qty++), icon: const Icon(Icons.add)),
          ]),
          const SizedBox(height: 16),
          FilledButton.icon(
            onPressed: _busy || !p.saleable ? null : _add,
            icon: const Icon(Icons.add_shopping_cart),
            label: Text(context.t('product.add')),
          ),
          const SizedBox(height: 10),
          OutlinedButton.icon(
            onPressed: _busy || !p.saleable ? null : () => _add(toCart: true),
            icon: const Icon(Icons.request_quote_outlined),
            label: Text(context.t('product.quote')),
          ),
          const SizedBox(height: 6),
          Text(context.t('product.quote.info'), style: const TextStyle(color: Brand.grey, fontSize: 12)),
          if (p.description.isNotEmpty) ...[
            const SizedBox(height: 20),
            Text(context.t('product.details'), style: const TextStyle(fontSize: 17, fontWeight: FontWeight.bold)),
            const SizedBox(height: 8),
            Text(p.description, style: const TextStyle(height: 1.5)),
          ],
          const SizedBox(height: 72),
        ]),
      ),
    );
  }
}
