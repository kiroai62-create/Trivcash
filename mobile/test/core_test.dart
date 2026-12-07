import 'package:dio/dio.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:trivcash/src/core/api_client.dart';
import 'package:trivcash/src/core/api_exception.dart';
import 'package:trivcash/src/core/money.dart';
import 'package:trivcash/src/core/token_store.dart';
import 'package:trivcash/src/models/models.dart';

import 'fakes.dart';

void main() {
  group('money', () {
    test('formats paise with Indian grouping', () {
      expect(formatPaise(123456789), '₹12,34,567.89');
      expect(formatPaise(99900), '₹999.00');
      expect(formatPaise(-100050), '-₹1,000.50');
      expect(formatPaise(null), '—');
      expect(formatPaise(250000, showPaise: false), '₹2,500');
    });
    test('parses rupees without floating point', () {
      expect(parseRupees('1,499.50'), 149950);
      expect(parseRupees('0.1'), 10);
      expect(parseRupees('1.234'), isNull);
      expect(parseRupees('-5'), isNull);
      expect(parseRupees('abc'), isNull);
    });
    test('points and bps', () {
      expect(formatPoints(1234567), '1,234,567');
      expect(formatBps(150), '1.5%');
      expect(formatBps(200), '2%');
    });
  });

  group('ApiClient', () {
    test('adds bearer token and parses data', () async {
      final adapter = FakeAdapter({
        'GET /auth/me': (200, {'data': userJson()}),
      });
      final client = ApiClient(
        baseUrl: 'https://api.test/api/v1',
        tokens: MemoryTokenStore('tok-123'),
        dio: Dio()..httpClientAdapter = adapter,
      );
      final res = await client.get('auth/me');
      expect(
        AppUser.fromJson((res['data'] as Map).cast<String, dynamic>()).email,
        'asha@example.com',
      );
      expect(
        adapter.requests.single.headers['Authorization'],
        'Bearer tok-123',
      );
    });

    test('maps validation errors to field messages', () async {
      final adapter = FakeAdapter({
        'POST /cards': (
          422,
          {
            'message': 'Some fields need attention.',
            'code': 'validation_failed',
            'errors': {
              'nickname': ['Do not enter your card number.'],
            },
          },
        ),
      });
      final client = ApiClient(
        baseUrl: 'https://api.test/api/v1',
        tokens: MemoryTokenStore(),
        dio: Dio()..httpClientAdapter = adapter,
      );
      try {
        await client.post('cards', {'nickname': '4111'});
        fail('should throw');
      } on ApiException catch (e) {
        expect(e.isValidation, isTrue);
        expect(e.fieldError('nickname'), 'Do not enter your card number.');
      }
    });

    test('401 triggers session expiry callback', () async {
      var expired = false;
      final adapter = FakeAdapter({
        'GET /cards': (
          401,
          {'message': 'Please sign in again.', 'code': 'unauthenticated'},
        ),
      });
      final client = ApiClient(
        baseUrl: 'https://api.test/api/v1',
        tokens: MemoryTokenStore('t'),
        dio: Dio()..httpClientAdapter = adapter,
        onUnauthenticated: () => expired = true,
      );
      await expectLater(
        client.get('cards'),
        throwsA(
          isA<ApiException>().having(
            (e) => e.isUnauthenticated,
            'unauth',
            true,
          ),
        ),
      );
      expect(expired, isTrue);
    });

    test('429 and 503 produce friendly messages', () async {
      final adapter = FakeAdapter({
        'GET /a': (429, {'message': 'x', 'code': 'rate_limited'}),
        'POST /assistant': (
          503,
          {
            'message': 'The assistant is not available yet.',
            'code': 'integration_unavailable',
          },
        ),
      });
      final client = ApiClient(
        baseUrl: 'https://api.test/api/v1',
        tokens: MemoryTokenStore(),
        dio: Dio()..httpClientAdapter = adapter,
      );
      await expectLater(
        client.get('a'),
        throwsA(
          isA<ApiException>().having(
            (e) => e.message,
            'msg',
            contains('Too many requests'),
          ),
        ),
      );
      await expectLater(
        client.post('assistant'),
        throwsA(
          isA<ApiException>().having(
            (e) => e.isUnavailable,
            'unavailable',
            true,
          ),
        ),
      );
    });
  });

  test('models tolerate missing fields', () {
    final a = LoyaltyAccount.fromJson({
      'id': 3,
      'programme': {'id': 1, 'name': 'Demo', 'type': 'card'},
      'freshness': 'manual',
    });
    expect(a.title, 'Demo');
    expect(a.balancePoints, isNull);
  });
}
