import 'package:flutter_riverpod/flutter_riverpod.dart';

import 'core/api_client.dart';
import 'core/config.dart';
import 'core/token_store.dart';
import 'models/models.dart';

final configProvider = Provider<AppConfig>(
  (ref) => AppConfig.fromEnvironment(),
);
final tokenStoreProvider = Provider<TokenStore>((ref) => SecureTokenStore());

final apiProvider = Provider<ApiClient>((ref) {
  final client = ApiClient(
    baseUrl: ref.watch(configProvider).apiBaseUrl,
    tokens: ref.watch(tokenStoreProvider),
  );
  // A 401 anywhere means the token expired or was revoked: drop the session.
  client.onUnauthenticated = () => ref.read(sessionProvider.notifier).expire();
  return client;
});

/// Session state. `null` user means signed out.
class Session {
  const Session({this.user, this.expired = false});
  final AppUser? user;
  final bool expired;
  bool get signedIn => user != null;
}

class SessionNotifier extends AsyncNotifier<Session> {
  @override
  Future<Session> build() async {
    final token = await ref.read(tokenStoreProvider).read();
    if (token == null) return const Session();
    try {
      final res = await ref.read(apiProvider).get('auth/me');
      return Session(
        user: AppUser.fromJson((res['data'] as Map).cast<String, dynamic>()),
      );
    } catch (_) {
      await ref.read(tokenStoreProvider).clear();
      return const Session();
    }
  }

  Future<void> login({
    required String email,
    required String password,
    String? otp,
  }) async {
    final res = await ref.read(apiProvider).post('auth/login', {
      'email': email,
      'password': password,
      'device_name': 'TrivCash mobile',
      if (otp != null && otp.isNotEmpty) 'otp': otp,
    });
    await _accept(res);
  }

  Future<void> register({
    required String name,
    required String email,
    required String password,
    required bool acceptTerms,
  }) async {
    final res = await ref.read(apiProvider).post('auth/register', {
      'name': name,
      'email': email,
      'password': password,
      'password_confirmation': password,
      'accept_terms': acceptTerms,
      'device_name': 'TrivCash mobile',
    });
    await _accept(res);
  }

  Future<void> _accept(Json res) async {
    final data = (res['data'] as Map).cast<String, dynamic>();
    await ref.read(tokenStoreProvider).write(data['token'] as String);
    state = AsyncData(
      Session(
        user: AppUser.fromJson((data['user'] as Map).cast<String, dynamic>()),
      ),
    );
  }

  Future<void> refreshUser() async {
    final res = await ref.read(apiProvider).get('auth/me');
    state = AsyncData(
      Session(
        user: AppUser.fromJson((res['data'] as Map).cast<String, dynamic>()),
      ),
    );
  }

  Future<void> logout({bool everywhere = false}) async {
    try {
      await ref
          .read(apiProvider)
          .post(everywhere ? 'auth/logout-all' : 'auth/logout');
    } catch (_) {
      // Sign out locally even if the server is unreachable.
    }
    await ref.read(tokenStoreProvider).clear();
    state = const AsyncData(Session());
  }

  Future<void> expire() async {
    await ref.read(tokenStoreProvider).clear();
    if (state.value?.signedIn ?? false) {
      state = const AsyncData(Session(expired: true));
    }
  }
}

final sessionProvider = AsyncNotifierProvider<SessionNotifier, Session>(
  SessionNotifier.new,
);

Json _data(Json res) => (res['data'] as Map).cast<String, dynamic>();
List<Json> _list(Json res) => ((res['data'] as List?) ?? const [])
    .map((e) => (e as Map).cast<String, dynamic>())
    .toList();

final dashboardProvider = FutureProvider<Json>(
  (ref) async => _data(await ref.watch(apiProvider).get('dashboard')),
);
final cardsProvider = FutureProvider<List<UserCard>>(
  (ref) async =>
      _list(await ref.watch(apiProvider).get('cards'))
          .map(UserCard.fromJson)
          .toList(),
);
final cardDetailProvider = FutureProvider.family<UserCard, int>(
  (ref, id) async =>
      UserCard.fromJson(_data(await ref.watch(apiProvider).get('cards/$id'))),
);
final accountsProvider = FutureProvider<List<LoyaltyAccount>>(
  (ref) async =>
      _list(await ref.watch(apiProvider).get('loyalty-accounts'))
          .map(LoyaltyAccount.fromJson)
          .toList(),
);
final productsProvider = FutureProvider<List<CardProduct>>(
  (ref) async => _list(
    await ref.watch(apiProvider).get('card-products', query: {'per_page': 100}),
  ).map(CardProduct.fromJson).toList(),
);
final programmesProvider = FutureProvider<List<Programme>>(
  (ref) async =>
      _list(await ref.watch(apiProvider).get('programmes'))
          .map(Programme.fromJson)
          .toList(),
);
final transfersProvider = FutureProvider<List<TransferRoute>>(
  (ref) async =>
      _list(await ref.watch(apiProvider).get('transfer-rules'))
          .map(TransferRoute.fromJson)
          .toList(),
);
final metaProvider = FutureProvider<CatalogueMeta>(
  (ref) async => CatalogueMeta.fromJson(
    _data(await ref.watch(apiProvider).get('catalogue/meta')),
  ),
);
final offersProvider = FutureProvider.family<List<Offer>, bool>(
  (ref, mine) async => _list(
    await ref.watch(apiProvider).get('offers', query: {if (mine) 'mine': 1}),
  ).map(Offer.fromJson).toList(),
);
final offerDetailProvider = FutureProvider.family<Offer, int>(
  (ref, id) async =>
      Offer.fromJson(_data(await ref.watch(apiProvider).get('offers/$id'))),
);
final goalsProvider = FutureProvider<List<TravelGoal>>(
  (ref) async =>
      _list(await ref.watch(apiProvider).get('travel-goals'))
          .map(TravelGoal.fromJson)
          .toList(),
);
final ticketsProvider = FutureProvider<List<SupportTicket>>(
  (ref) async =>
      _list(await ref.watch(apiProvider).get('support/tickets'))
          .map(SupportTicket.fromJson)
          .toList(),
);
final ticketProvider = FutureProvider.family<SupportTicket, String>(
  (ref, refNo) async => SupportTicket.fromJson(
    _data(await ref.watch(apiProvider).get('support/tickets/$refNo')),
  ),
);
final subscriptionProvider = FutureProvider<Json>(
  (ref) async => _data(await ref.watch(apiProvider).get('subscription')),
);
final sessionsProvider = FutureProvider<List<Json>>(
  (ref) async => _list(await ref.watch(apiProvider).get('profile/sessions')),
);
final statusProvider = FutureProvider<Json>(
  (ref) async => _data(await ref.watch(apiProvider).get('status')),
);
