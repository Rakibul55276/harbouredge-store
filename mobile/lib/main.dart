import 'package:flutter/material.dart';
import 'package:flutter_localizations/flutter_localizations.dart';
import 'package:provider/provider.dart';

import 'l10n/strings.dart';
import 'screens/account_screens.dart';
import 'screens/cart_screen.dart';
import 'screens/catalog_screens.dart';
import 'state/app_state.dart';
import 'theme.dart';
import 'widgets/common.dart';

void main() {
  WidgetsFlutterBinding.ensureInitialized();
  runApp(ChangeNotifierProvider(create: (_) => AppState()..init(), child: const HarbourEdgeApp()));
}

class HarbourEdgeApp extends StatelessWidget {
  const HarbourEdgeApp({super.key});

  @override
  Widget build(BuildContext context) {
    final app = context.watch<AppState>();
    return MaterialApp(
      title: 'HarbourEdge',
      debugShowCheckedModeBanner: false,
      theme: buildTheme(app.locale),
      locale: Locale(app.locale),
      supportedLocales: const [Locale('en'), Locale('ar')],
      localizationsDelegates: const [
        GlobalMaterialLocalizations.delegate,
        GlobalWidgetsLocalizations.delegate,
        GlobalCupertinoLocalizations.delegate,
      ],
      home: app.ready ? const HomeShell() : const _Splash(),
    );
  }
}

/// Bottom navigation: home, categories, saved, cart, account, with a floating cart bar.
class HomeShell extends StatelessWidget {
  const HomeShell({super.key});

  @override
  Widget build(BuildContext context) {
    final app = context.watch<AppState>();
    final count = app.cartCount;
    return ValueListenableBuilder<int>(
      valueListenable: shellTab,
      builder: (context, tab, _) => PopScope(
        canPop: tab == 0,
        onPopInvokedWithResult: (didPop, _) {
          if (!didPop) shellTab.value = 0;
        },
        child: Scaffold(
          body: IndexedStack(index: tab, children: [
            const HomeScreen(),
            const CategoriesScreen(),
            const FavouritesScreen(),
            CartScreen(onShop: () => shellTab.value = 0),
            const AccountScreen(),
          ]),
          bottomNavigationBar: Column(mainAxisSize: MainAxisSize.min, children: [
            if (tab != 3) CartBar(onTap: () => shellTab.value = 3),
            NavigationBar(
              selectedIndex: tab,
              onDestinationSelected: (i) => shellTab.value = i,
              destinations: [
                NavigationDestination(
                  icon: const Icon(Icons.home_outlined),
                  selectedIcon: const Icon(Icons.home_rounded),
                  label: context.t('nav.home'),
                ),
                NavigationDestination(
                  icon: const Icon(Icons.grid_view_outlined),
                  selectedIcon: const Icon(Icons.grid_view_rounded),
                  label: context.t('nav.categories'),
                ),
                NavigationDestination(
                  icon: Badge(
                    isLabelVisible: app.favourites.isNotEmpty,
                    smallSize: 8,
                    backgroundColor: Brand.sale,
                    child: const Icon(Icons.favorite_border_rounded),
                  ),
                  selectedIcon: const Icon(Icons.favorite_rounded),
                  label: context.t('nav.saved'),
                ),
                NavigationDestination(
                  icon: Badge(
                    isLabelVisible: count > 0,
                    backgroundColor: Brand.amber,
                    textColor: Brand.navy,
                    label: Text('$count'),
                    child: const Icon(Icons.shopping_bag_outlined),
                  ),
                  selectedIcon: Badge(
                    isLabelVisible: count > 0,
                    backgroundColor: Brand.amber,
                    textColor: Brand.navy,
                    label: Text('$count'),
                    child: const Icon(Icons.shopping_bag_rounded),
                  ),
                  label: context.t('nav.cart'),
                ),
                NavigationDestination(
                  icon: const Icon(Icons.person_outline_rounded),
                  selectedIcon: const Icon(Icons.person_rounded),
                  label: context.t('nav.account'),
                ),
              ],
            ),
          ]),
        ),
      ),
    );
  }
}

class _Splash extends StatelessWidget {
  const _Splash();

  @override
  Widget build(BuildContext context) => const Scaffold(
        backgroundColor: Brand.amber,
        body: Center(
          child: Column(mainAxisSize: MainAxisSize.min, children: [
            Icon(Icons.shield_rounded, size: 72, color: Brand.navy),
            SizedBox(height: 12),
            Text('HarbourEdge', style: TextStyle(fontSize: 28, fontWeight: FontWeight.w900, color: Brand.navy)),
            SizedBox(height: 24),
            SizedBox(width: 26, height: 26, child: CircularProgressIndicator(strokeWidth: 2.6, color: Brand.navy)),
          ]),
        ),
      );
}
