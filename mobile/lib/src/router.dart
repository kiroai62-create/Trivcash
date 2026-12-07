import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';

import 'features/auth_screens.dart';
import 'features/compare_screens.dart';
import 'features/dashboard_screen.dart';
import 'features/goals_screens.dart';
import 'features/more_screens.dart';
import 'features/offers_screens.dart';
import 'features/shell.dart';
import 'features/support_screens.dart';
import 'features/travel_screens.dart';
import 'features/wallet_screens.dart';
import 'models/models.dart';
import 'providers.dart';

/// Bridges session changes into go_router's refreshListenable.
class _SessionListenable extends ChangeNotifier {
  void ping() => notifyListeners();
}

final routerProvider = Provider<GoRouter>((ref) {
  final listenable = _SessionListenable();
  ref.listen(sessionProvider, (_, _) => listenable.ping());
  ref.onDispose(listenable.dispose);

  int? idParam(GoRouterState s) => int.tryParse(s.pathParameters['id'] ?? '');

  return GoRouter(
    initialLocation: '/home',
    refreshListenable: listenable,
    redirect: (context, state) {
      final session = ref.read(sessionProvider);
      final loc = state.uri.path;
      if (session.isLoading && !session.hasValue) {
        return loc == '/splash' ? null : '/splash';
      }
      final s = session.value;
      final public = {'/login', '/register', '/forgot'};
      if (s == null || !s.signedIn) {
        return public.contains(loc) ? null : '/login';
      }
      if (!s.user!.emailVerified) return loc == '/verify' ? null : '/verify';
      if (public.contains(loc) || loc == '/splash' || loc == '/verify') {
        return '/home';
      }
      return null;
    },
    errorBuilder: (context, state) => Scaffold(
      appBar: AppBar(),
      body: const Center(child: Text('Page not found')),
    ),
    routes: [
      GoRoute(
        path: '/splash',
        builder: (_, _) => const Scaffold(
          body: Center(
            child: CircularProgressIndicator(semanticsLabel: 'Loading'),
          ),
        ),
      ),
      GoRoute(path: '/login', builder: (_, _) => const LoginScreen()),
      GoRoute(path: '/register', builder: (_, _) => const RegisterScreen()),
      GoRoute(path: '/forgot', builder: (_, _) => const ForgotPasswordScreen()),
      GoRoute(path: '/verify', builder: (_, _) => const VerifyEmailScreen()),
      ShellRoute(
        builder: (context, state, child) =>
            AppShell(location: state.uri.path, child: child),
        routes: [
          GoRoute(path: '/home', builder: (_, _) => const DashboardScreen()),
          GoRoute(
            path: '/wallet',
            builder: (_, _) => const WalletScreen(),
            routes: [
              GoRoute(
                path: 'cards/add',
                builder: (_, _) => const AddCardScreen(),
              ),
              GoRoute(
                path: 'cards/:id',
                builder: (_, s) => CardDetailScreen(id: idParam(s) ?? 0),
              ),
              GoRoute(
                path: 'balances/add',
                builder: (_, _) => const BalanceFormScreen(),
              ),
              GoRoute(
                path: 'balances/:id',
                builder: (_, s) => BalanceFormScreen(
                  account: s.extra is LoyaltyAccount
                      ? s.extra as LoyaltyAccount
                      : null,
                ),
              ),
            ],
          ),
          GoRoute(path: '/compare', builder: (_, _) => const CompareScreen()),
          GoRoute(path: '/travel', builder: (_, _) => const TravelScreen()),
          GoRoute(
            path: '/more',
            builder: (_, _) => const MoreScreen(),
            routes: [
              GoRoute(path: 'goals', builder: (_, _) => const GoalsScreen()),
              GoRoute(
                path: 'goals/new',
                builder: (_, _) => const GoalFormScreen(),
              ),
              GoRoute(path: 'offers', builder: (_, _) => const OffersScreen()),
              GoRoute(
                path: 'offers/:id',
                builder: (_, s) => OfferDetailScreen(id: idParam(s) ?? 0),
              ),
              GoRoute(
                path: 'support',
                builder: (_, _) => const SupportScreen(),
              ),
              GoRoute(
                path: 'support/new',
                builder: (_, _) => const NewTicketScreen(),
              ),
              GoRoute(
                path: 'support/:ref',
                builder: (_, s) =>
                    TicketScreen(reference: s.pathParameters['ref'] ?? ''),
              ),
              GoRoute(
                path: 'assistant',
                builder: (_, _) => const AssistantScreen(),
              ),
              GoRoute(path: 'plan', builder: (_, _) => const PlanScreen()),
              GoRoute(
                path: 'sessions',
                builder: (_, _) => const SessionsScreen(),
              ),
              GoRoute(
                path: 'privacy',
                builder: (_, _) => const PrivacyScreen(),
              ),
            ],
          ),
        ],
      ),
    ],
  );
});
