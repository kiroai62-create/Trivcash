import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';

import 'src/app.dart';

void main() {
  WidgetsFlutterBinding.ensureInitialized();
  // Automatic provider retry is disabled so failures are shown to the user with a retry button.
  runApp(ProviderScope(retry: (_, _) => null, child: const TrivCashApp()));
}
