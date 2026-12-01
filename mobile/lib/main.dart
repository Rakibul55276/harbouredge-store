import 'package:flutter/material.dart';
import 'package:flutter_localizations/flutter_localizations.dart';
import 'package:provider/provider.dart';

import 'l10n/strings.dart';
import 'screens/account_screens.dart';
import 'screens/cart_screen.dart';
import 'screens/catalog_screens.dart';
import 'state/app_state.dart';
import 'theme.dart';
import 'widgets/whatsapp.dart';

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
      home: app.ready ? const HomeShell() : const Scaffold(body: Center(child: CircularProgressIndicator())),
    );
  }
}

/// Bottom navigation: home, categories, cart, account.
class HomeShell extends StatefulWidget {
  const HomeShell({super.key});

  @override
  State<HomeShell> createState() => _HomeShellState();
}

class _HomeShellState extends State<HomeShell> {
  int _tab = 0;

  @override
  Widget build(BuildContext context) {
    final count = context.watch<AppState>().cartCount;
    final pages = [
      const HomeScreen(),
      const CategoriesScreen(),
      CartScreen(onShop: () => setState(() => _tab = 0)),
      const AccountScreen(),
    ];
    return Scaffold(
      body: IndexedStack(index: _tab, children: pages),
      floatingActionButton: _tab < 2 ? const WhatsAppButton() : null,
      bottomNavigationBar: NavigationBar(
        selectedIndex: _tab,
        onDestinationSelected: (i) => setState(() => _tab = i),
        indicatorColor: Brand.amberSoft,
        destinations: [
          NavigationDestination(icon: const Icon(Icons.home_outlined), label: context.t('nav.home')),
          NavigationDestination(icon: const Icon(Icons.grid_view_outlined), label: context.t('nav.categories')),
          NavigationDestination(
            icon: Badge(isLabelVisible: count > 0, label: Text('$count'), child: const Icon(Icons.shopping_cart_outlined)),
            label: context.t('nav.cart'),
          ),
          NavigationDestination(icon: const Icon(Icons.person_outline), label: context.t('nav.account')),
        ],
      ),
    );
  }
}
