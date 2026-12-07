import 'package:dio/dio.dart';

import 'api_exception.dart';
import 'token_store.dart';

typedef Json = Map<String, dynamic>;

/// Thin typed wrapper over Dio for the TrivCash /api/v1 endpoints.
///
/// - Adds the bearer token from secure storage.
/// - Maps every failure to [ApiException] (validation, auth, rate limit, offline).
/// - Calls [onUnauthenticated] when the server rejects the token (expired or revoked).
/// - Never logs request bodies, headers or tokens.
class ApiClient {
  ApiClient({
    required String baseUrl,
    required this.tokens,
    Dio? dio,
    this.onUnauthenticated,
  }) : _dio = dio ?? Dio() {
    _dio.options
      ..baseUrl = baseUrl.endsWith('/') ? baseUrl : '$baseUrl/'
      ..connectTimeout = const Duration(seconds: 10)
      ..receiveTimeout = const Duration(seconds: 20)
      ..sendTimeout = const Duration(seconds: 20)
      ..headers['Accept'] = 'application/json'
      ..responseType = ResponseType.json;
    _dio.interceptors.add(
      InterceptorsWrapper(
        onRequest: (options, handler) async {
          final token = await tokens.read();
          if (token != null && token.isNotEmpty) {
            options.headers['Authorization'] = 'Bearer $token';
          }
          handler.next(options);
        },
      ),
    );
  }

  final Dio _dio;
  final TokenStore tokens;
  void Function()? onUnauthenticated;

  Future<Json> get(String path, {Map<String, dynamic>? query}) =>
      _send(() => _dio.get(_p(path), queryParameters: query));

  Future<Json> post(String path, [Object? body]) =>
      _send(() => _dio.post(_p(path), data: body));

  Future<Json> put(String path, [Object? body]) =>
      _send(() => _dio.put(_p(path), data: body));

  Future<Json> patch(String path, [Object? body]) =>
      _send(() => _dio.patch(_p(path), data: body));

  Future<Json> delete(String path, [Object? body]) =>
      _send(() => _dio.delete(_p(path), data: body));

  String _p(String path) => path.startsWith('/') ? path.substring(1) : path;

  Future<Json> _send(Future<Response<dynamic>> Function() call) async {
    try {
      final res = await call();
      final data = res.data;
      if (data is Map<String, dynamic>) return data;
      return {'data': data};
    } on DioException catch (e) {
      throw _map(e);
    }
  }

  ApiException _map(DioException e) {
    switch (e.type) {
      case DioExceptionType.connectionTimeout:
      case DioExceptionType.sendTimeout:
      case DioExceptionType.receiveTimeout:
      case DioExceptionType.connectionError:
        return ApiException(
          message:
              'Cannot reach TrivCash. Check your connection and try again.',
          code: 'network',
        );
      default:
        break;
    }
    final status = e.response?.statusCode;
    final body = e.response?.data;
    var message = 'Something went wrong. Please try again.';
    var code = 'error';
    final fields = <String, List<String>>{};
    if (body is Map) {
      if (body['message'] is String) message = body['message'] as String;
      if (body['code'] is String) code = body['code'] as String;
      final errors = body['errors'];
      if (errors is Map) {
        errors.forEach((k, v) {
          if (v is List) fields['$k'] = v.map((x) => '$x').toList();
        });
      }
    }
    if (status == 401) {
      onUnauthenticated?.call();
      message = 'Your session has ended. Please sign in again.';
    }
    if (status == 429) {
      message = 'Too many requests. Please wait a moment and try again.';
    }
    return ApiException(
      message: message,
      code: code,
      status: status,
      fieldErrors: fields,
    );
  }
}
