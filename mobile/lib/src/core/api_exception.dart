/// A user-presentable API failure. Never contains tokens or raw server traces.
class ApiException implements Exception {
  ApiException({
    required this.message,
    this.code = 'error',
    this.status,
    this.fieldErrors = const {},
  });

  final String message;
  final String code;
  final int? status;
  final Map<String, List<String>> fieldErrors;

  bool get isUnauthenticated => status == 401;
  bool get isNetwork => code == 'network';
  bool get isValidation => status == 422;
  bool get isUnavailable => status == 503;

  String? fieldError(String field) {
    final list = fieldErrors[field];
    return (list == null || list.isEmpty) ? null : list.first;
  }

  @override
  String toString() => message;
}

/// Riverpod 3 can wrap provider errors; extract the useful message.
String describeError(Object error) {
  if (error is ApiException) return error.message;
  try {
    final inner = (error as dynamic).exception;
    if (inner is ApiException) return inner.message;
  } catch (_) {}
  return 'Something went wrong. Please try again.';
}

ApiException? asApiException(Object error) {
  if (error is ApiException) return error;
  try {
    final inner = (error as dynamic).exception;
    if (inner is ApiException) return inner;
  } catch (_) {}
  return null;
}
