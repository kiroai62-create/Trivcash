import 'dart:convert';
import 'dart:typed_data';

import 'package:dio/dio.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:trivcash/src/core/api_client.dart';
import 'package:trivcash/src/core/config.dart';
import 'package:trivcash/src/core/token_store.dart';
import 'package:trivcash/src/providers.dart';

/// In-memory HTTP adapter: maps "METHOD /path" to (status, json body). Used only in tests.
class FakeAdapter implements HttpClientAdapter {
  FakeAdapter(this.routes);
  final Map<String, (int, Object)> routes;
  final List<RequestOptions> requests = [];

  @override
  Future<ResponseBody> fetch(
    RequestOptions options,
    Stream<Uint8List>? requestStream,
    Future<void>? cancelFuture,
  ) async {
    requests.add(options);
    final key = '${options.method} /${options.path}';
    final hit =
        routes[key] ?? (404, {'message': 'Not found.', 'code': 'not_found'});
    return ResponseBody.fromString(
      jsonEncode(hit.$2),
      hit.$1,
      headers: {
        Headers.contentTypeHeader: [Headers.jsonContentType],
      },
    );
  }

  @override
  void close({bool force = false}) {}
}

Map<String, Object> userJson({bool verified = true}) => {
  'id': 1,
  'name': 'Asha Demo',
  'email': 'asha@example.com',
  'email_verified': verified,
  'mfa_enabled': false,
};

List<Override> overridesFor(FakeAdapter adapter, {String? token}) {
  final store = MemoryTokenStore(token);
  return [
    configProvider.overrideWithValue(
      const AppConfig(apiBaseUrl: 'https://api.test/api/v1'),
    ),
    tokenStoreProvider.overrideWithValue(store),
    apiProvider.overrideWith((ref) {
      final client = ApiClient(
        baseUrl: 'https://api.test/api/v1',
        tokens: store,
        dio: Dio()..httpClientAdapter = adapter,
      );
      client.onUnauthenticated = () =>
          ref.read(sessionProvider.notifier).expire();
      return client;
    }),
  ];
}
