import 'package:flutter/foundation.dart';

/// Build-time configuration. Pass with:
///   flutter run --dart-define=API_BASE_URL=https://api.example.com/api/v1
/// No secrets belong here: the app only needs the public API address.
class AppConfig {
  const AppConfig({required this.apiBaseUrl});

  final String apiBaseUrl;

  static const _defined = String.fromEnvironment('API_BASE_URL');

  /// Android emulator reaches the host machine on 10.0.2.2.
  static const _devDefault = 'http://10.0.2.2:8000/api/v1';

  factory AppConfig.fromEnvironment() {
    final url = _defined.isNotEmpty ? _defined : _devDefault;
    if (kReleaseMode && !url.startsWith('https://')) {
      throw StateError('Release builds must use an https:// API_BASE_URL.');
    }
    return AppConfig(apiBaseUrl: url);
  }
}
