import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';

import 'router.dart';
import 'theme/theme.dart';

class TrivCashApp extends ConsumerWidget {
  const TrivCashApp({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    return MaterialApp.router(
      title: 'TrivCash',
      debugShowCheckedModeBanner: false,
      theme: buildTheme(Brightness.light),
      darkTheme: buildTheme(Brightness.dark),
      themeMode: ThemeMode.system,
      routerConfig: ref.watch(routerProvider),
      // English only for now. Strings are kept in widgets; move to ARB files before adding Hindi.
      supportedLocales: const [Locale('en', 'IN')],
    );
  }
}
