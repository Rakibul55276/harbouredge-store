import 'package:flutter/material.dart';

/// HarbourEdge brand colours (navy and safety amber, as on the website).
class Brand {
  static const navy = Color(0xFF0F1B2D);
  static const amber = Color(0xFFFFAE0B);
  static const amberSoft = Color(0xFFFFF6E0);
  static const grey = Color(0xFF64748B);
  static const sale = Color(0xFFDC2626);
}

ThemeData buildTheme(String locale) {
  final base = ThemeData(
    useMaterial3: true,
    colorScheme: ColorScheme.fromSeed(seedColor: Brand.navy, primary: Brand.navy, secondary: Brand.amber),
    scaffoldBackgroundColor: const Color(0xFFF8FAFC),
    fontFamily: locale == 'ar' ? null : null,
  );
  return base.copyWith(
    appBarTheme: const AppBarTheme(backgroundColor: Brand.navy, foregroundColor: Colors.white, centerTitle: false),
    filledButtonTheme: FilledButtonThemeData(
      style: FilledButton.styleFrom(
        backgroundColor: Brand.navy,
        foregroundColor: Colors.white,
        minimumSize: const Size.fromHeight(50),
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
      ),
    ),
    outlinedButtonTheme: OutlinedButtonThemeData(
      style: OutlinedButton.styleFrom(
        foregroundColor: Brand.navy,
        minimumSize: const Size.fromHeight(50),
        side: const BorderSide(color: Brand.amber, width: 2),
        backgroundColor: Brand.amberSoft,
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
      ),
    ),
    inputDecorationTheme: InputDecorationTheme(
      filled: true,
      fillColor: Colors.white,
      border: OutlineInputBorder(borderRadius: BorderRadius.circular(10)),
      contentPadding: const EdgeInsets.symmetric(horizontal: 14, vertical: 14),
    ),
    cardTheme: CardThemeData(
      color: Colors.white,
      elevation: 0,
      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14), side: const BorderSide(color: Color(0xFFE2E8F0))),
    ),
  );
}
