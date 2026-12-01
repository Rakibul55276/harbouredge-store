import 'package:flutter/material.dart';
import 'package:url_launcher/url_launcher.dart';

import '../config.dart';
import '../l10n/strings.dart';

const whatsappGreen = Color(0xFF25D366);

/// Opens a link outside the app (WhatsApp, phone dialler, email), with a message if nothing can open it.
Future<void> openExternal(BuildContext context, Uri uri) async {
  final messenger = ScaffoldMessenger.of(context);
  final failed = context.tr('whatsapp.failed');
  final opened = await launchUrl(uri, mode: LaunchMode.externalApplication).catchError((_) => false);
  if (!opened) messenger.showSnackBar(SnackBar(content: Text(failed)));
}

/// Opens a WhatsApp chat with HarbourEdge, optionally with a message already typed.
Future<void> openWhatsApp(BuildContext context, {String? message}) => openExternal(
      context,
      Uri.https('wa.me', '/${AppConfig.whatsapp}', {if (message != null && message.isNotEmpty) 'text': message}),
    );

/// Green "Chat on WhatsApp" floating button.
class WhatsAppButton extends StatelessWidget {
  const WhatsAppButton({super.key, this.message});

  final String? message;

  @override
  Widget build(BuildContext context) {
    return FloatingActionButton.extended(
      heroTag: null,
      backgroundColor: whatsappGreen,
      foregroundColor: Colors.white,
      onPressed: () => openWhatsApp(context, message: message ?? context.tr('whatsapp.hello')),
      icon: const Icon(Icons.chat),
      label: Text(context.t('whatsapp.button')),
    );
  }
}
