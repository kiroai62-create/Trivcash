import 'package:material_ui/material_ui.dart';

/// TrivCash palette, shared with the web design tokens.
class TcColors {
  static const ink = Color(0xFF0B1F33);
  static const brand = Color(0xFF0E7A69);
  static const brandLight = Color(0xFFEEFAF7);
  static const accent = Color(0xFFE39B17);
  static const canvas = Color(0xFFF5F7F9);
  static const line = Color(0xFFE2E7EC);
  static const muted = Color(0xFF5B6B7B);
  static const verified = Color(0xFF166534);
  static const verifiedBg = Color(0xFFECFDF5);
  static const estimate = Color(0xFF075985);
  static const estimateBg = Color(0xFFF0F9FF);
  static const stale = Color(0xFF78350F);
  static const staleBg = Color(0xFFFFFBEB);
  static const manual = Color(0xFF5B21B6);
  static const manualBg = Color(0xFFF5F3FF);
  static const danger = Color(0xFF991B1B);
  static const dangerBg = Color(0xFFFEF2F2);
}

ThemeData buildTheme(Brightness brightness) {
  final dark = brightness == Brightness.dark;
  final scheme = ColorScheme.fromSeed(
    seedColor: TcColors.brand,
    brightness: brightness,
    primary: dark ? const Color(0xFF3CB39B) : TcColors.brand,
  );
  return ThemeData(
    useMaterial3: true,
    colorScheme: scheme,
    scaffoldBackgroundColor: dark ? const Color(0xFF07131F) : TcColors.canvas,
    appBarTheme: AppBarTheme(
      backgroundColor: dark ? const Color(0xFF0B1F33) : Colors.white,
      foregroundColor: dark ? Colors.white : TcColors.ink,
      elevation: 0,
      scrolledUnderElevation: 1,
      centerTitle: false,
    ),
    cardTheme: CardThemeData(
      elevation: 0,
      color: dark ? const Color(0xFF0F2438) : Colors.white,
      shape: RoundedRectangleBorder(
        borderRadius: BorderRadius.circular(14),
        side: BorderSide(color: dark ? const Color(0xFF1D4361) : TcColors.line),
      ),
      margin: EdgeInsets.zero,
    ),
    inputDecorationTheme: InputDecorationTheme(
      filled: true,
      fillColor: dark ? const Color(0xFF0F2438) : Colors.white,
      border: OutlineInputBorder(borderRadius: BorderRadius.circular(10)),
      contentPadding: const EdgeInsets.symmetric(horizontal: 14, vertical: 14),
    ),
    filledButtonTheme: FilledButtonThemeData(
      style: FilledButton.styleFrom(
        minimumSize: const Size(48, 48),
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
      ),
    ),
    outlinedButtonTheme: OutlinedButtonThemeData(
      style: OutlinedButton.styleFrom(
        minimumSize: const Size(48, 48),
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
      ),
    ),
  );
}
