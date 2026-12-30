import 'package:firebase_core/firebase_core.dart';
import 'package:firebase_messaging/firebase_messaging.dart';
import 'package:flutter/material.dart';

import '../config.dart';
import '../l10n/strings.dart';
import '../screens/account_screens.dart';
import '../screens/catalog_screens.dart';
import '../state/app_state.dart';
import '../theme.dart';

/// Push notifications through Firebase: order updates, wallet changes and offers.
///
/// Without the Firebase settings in the build (see Build-HarbourEdge-APK.cmd) this does nothing.
class PushService {
  PushService._();

  /// Lets a notification tap open a screen from anywhere in the app.
  static final navigatorKey = GlobalKey<NavigatorState>();

  /// Shows notifications that arrive while the app is open.
  static final messengerKey = GlobalKey<ScaffoldMessengerState>();

  static bool _started = false;

  /// Connects to Firebase, asks permission once, registers this phone and listens for taps.
  static Future<void> start(AppState app) async {
    if (_started || !AppConfig.pushEnabled) return;
    _started = true;
    try {
      await Firebase.initializeApp(
        options: const FirebaseOptions(
          apiKey: AppConfig.firebaseApiKey,
          appId: AppConfig.firebaseAppId,
          messagingSenderId: AppConfig.firebaseSenderId,
          projectId: AppConfig.firebaseProjectId,
        ),
      );
      final messaging = FirebaseMessaging.instance;
      await messaging.requestPermission();

      app.onLocaleChanged = (locale) => _joinOffers(locale);
      await _joinOffers(app.locale);

      messaging.onTokenRefresh.listen((token) {
        app.pushToken = token;
        app.registerDevice();
      });
      app.pushToken = await messaging.getToken();
      await app.registerDevice();

      FirebaseMessaging.onMessage.listen((message) => _showInApp(message, app));
      FirebaseMessaging.onMessageOpenedApp.listen((message) => _open(message.data));
      final initial = await messaging.getInitialMessage();
      if (initial != null) _open(initial.data);
    } catch (_) {}
  }

  /// Offers are sent per language, so the phone follows only the app's current language.
  static Future<void> _joinOffers(String locale) async {
    try {
      final messaging = FirebaseMessaging.instance;
      await messaging.subscribeToTopic('offers_$locale');
      await messaging.unsubscribeFromTopic(locale == 'ar' ? 'offers_en' : 'offers_ar');
    } catch (_) {}
  }

  /// A notification that arrives while the app is open shows as a bar with a View button.
  static void _showInApp(RemoteMessage message, AppState app) {
    final notification = message.notification;
    if (notification == null) return;
    if (message.data['type'] == 'order' || message.data['type'] == 'wallet') app.refreshLive(minGap: Duration.zero);
    final messenger = messengerKey.currentState;
    final context = navigatorKey.currentContext;
    if (messenger == null || context == null) return;
    messenger
      ..hideCurrentSnackBar()
      ..showSnackBar(
        SnackBar(
          duration: const Duration(seconds: 6),
          behavior: SnackBarBehavior.floating,
          content: Row(
            children: [
              const Icon(Icons.notifications_active_rounded, color: Brand.amber),
              const SizedBox(width: 10),
              Expanded(
                child: Column(
                  mainAxisSize: MainAxisSize.min,
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    if ((notification.title ?? '').isNotEmpty)
                      Text(notification.title!, style: const TextStyle(fontWeight: FontWeight.w700)),
                    if ((notification.body ?? '').isNotEmpty) Text(notification.body!),
                  ],
                ),
              ),
            ],
          ),
          action: SnackBarAction(label: context.tr('push.view'), textColor: Brand.amber, onPressed: () => _open(message.data)),
        ),
      );
  }

  /// Opens the screen a notification is about.
  static void _open(Map<String, dynamic> data) {
    final navigator = navigatorKey.currentState;
    final context = navigatorKey.currentContext;
    if (navigator == null || context == null) return;
    final productId = int.tryParse('${data['product_id'] ?? ''}');
    final categoryId = int.tryParse('${data['category_id'] ?? ''}');
    final orderId = int.tryParse('${data['order_id'] ?? ''}');
    switch (data['type']) {
      case 'order' when orderId != null:
        navigator.push(MaterialPageRoute(builder: (_) => OrderDetailScreen(orderId: orderId)));
      case 'wallet':
        navigator.push(MaterialPageRoute(builder: (_) => const WalletScreen()));
      case 'offer' when productId != null:
        navigator.push(
          MaterialPageRoute(
            builder: (_) => ProductScreen(productId: productId, title: ''),
          ),
        );
      case 'offer' when categoryId != null:
        openProducts(context, categoryId: categoryId);
      default:
        shellTab.value = 0;
    }
  }
}
