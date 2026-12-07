import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:material_ui/material_ui.dart';
import 'package:trivcash/src/app.dart';
import 'package:trivcash/src/features/compare_screens.dart';
import 'package:trivcash/src/widgets/common.dart';

import 'fakes.dart';

Map<String, (int, Object)> signedInRoutes({List<Object> cards = const []}) => {
  'GET /auth/me': (200, {'data': userJson()}),
  'GET /dashboard': (
    200,
    {
      'data': {
        'user': userJson(),
        'cards': cards,
        'balances': [],
        'goals': [],
        'alerts': {'expiring': [], 'stale_balances': []},
      },
    },
  ),
  'GET /status': (
    200,
    {
      'data': {
        'features': {'assistant': false},
      },
    },
  ),
  'POST /auth/logout': (
    200,
    {
      'data': {'logged_out': true},
    },
  ),
};

Future<void> pumpApp(
  WidgetTester tester,
  FakeAdapter adapter, {
  String? token,
  Size size = const Size(390, 844),
  double textScale = 1,
}) async {
  tester.view.physicalSize = size * tester.view.devicePixelRatio;
  addTearDown(tester.view.reset);
  await tester.pumpWidget(
    ProviderScope(
      retry: (_, _) => null,
      overrides: overridesFor(adapter, token: token),
      child: MediaQuery(
        data: MediaQueryData(
          size: size,
          textScaler: TextScaler.linear(textScale),
        ),
        child: const TrivCashApp(),
      ),
    ),
  );
  await tester.pumpAndSettle();
}

void main() {
  testWidgets('signed-out users see the login screen', (tester) async {
    await pumpApp(tester, FakeAdapter({}));
    expect(find.text('Sign in'), findsWidgets);
    expect(
      find.textContaining('never asks for your card number'),
      findsOneWidget,
    );
  });

  testWidgets('login form validates input', (tester) async {
    await pumpApp(tester, FakeAdapter({}));
    await tester.tap(find.byKey(const Key('login-submit')));
    await tester.pump();
    expect(find.text('Enter a valid email address'), findsOneWidget);
    expect(find.text('Password is required'), findsOneWidget);
  });

  testWidgets('wrong credentials show the server message', (tester) async {
    final adapter = FakeAdapter({
      'POST /auth/login': (
        422,
        {
          'message': 'Some fields need attention.',
          'code': 'validation_failed',
          'errors': {
            'email': ['These credentials do not match our records.'],
          },
        },
      ),
    });
    await pumpApp(tester, adapter);
    await tester.enterText(
      find.byKey(const Key('login-email')),
      'asha@example.com',
    );
    await tester.enterText(find.byKey(const Key('login-password')), 'bad');
    await tester.tap(find.byKey(const Key('login-submit')));
    await tester.pumpAndSettle();
    expect(
      find.text('These credentials do not match our records.'),
      findsOneWidget,
    );
  });

  testWidgets('MFA-enabled accounts are asked for a code', (tester) async {
    await pumpApp(
      tester,
      FakeAdapter({
        'POST /auth/login': (
          422,
          {'message': 'Enter the code', 'code': 'mfa_required'},
        ),
      }),
    );
    await tester.enterText(
      find.byKey(const Key('login-email')),
      'asha@example.com',
    );
    await tester.enterText(
      find.byKey(const Key('login-password')),
      'Secure-Pass-123',
    );
    await tester.tap(find.byKey(const Key('login-submit')));
    await tester.pumpAndSettle();
    expect(find.byKey(const Key('login-otp')), findsOneWidget);
  });

  testWidgets(
    'successful login opens the dashboard and logout returns to login',
    (tester) async {
      final adapter = FakeAdapter({
        ...signedInRoutes(),
        'POST /auth/login': (
          200,
          {
            'data': {
              'token': 'tok',
              'token_type': 'Bearer',
              'user': userJson(),
            },
          },
        ),
      });
      await pumpApp(tester, adapter);
      await tester.enterText(
        find.byKey(const Key('login-email')),
        'asha@example.com',
      );
      await tester.enterText(
        find.byKey(const Key('login-password')),
        'Secure-Pass-123',
      );
      await tester.tap(find.byKey(const Key('login-submit')));
      await tester.pumpAndSettle();
      expect(find.text('Hello, Asha'), findsOneWidget);
      expect(find.text('Add your first card'), findsOneWidget);

      await tester.tap(find.text('More'));
      await tester.pumpAndSettle();
      await tester.tap(find.text('Sign out'));
      await tester.pumpAndSettle();
      expect(find.byKey(const Key('login-submit')), findsOneWidget);
    },
  );

  testWidgets('unverified users are sent to verify email', (tester) async {
    await pumpApp(
      tester,
      FakeAdapter({
        'GET /auth/me': (200, {'data': userJson(verified: false)}),
      }),
      token: 'tok',
    );
    expect(find.text('Verify your email'), findsOneWidget);
  });

  testWidgets('expired token ends the session', (tester) async {
    await pumpApp(
      tester,
      FakeAdapter({
        'GET /auth/me': (401, {'message': 'x', 'code': 'unauthenticated'}),
      }),
      token: 'old',
    );
    expect(find.byKey(const Key('login-submit')), findsOneWidget);
  });

  testWidgets('dashboard error state offers retry', (tester) async {
    await pumpApp(
      tester,
      FakeAdapter({
        'GET /auth/me': (200, {'data': userJson()}),
        'GET /dashboard': (
          500,
          {
            'message': 'Something went wrong on our side.',
            'code': 'server_error',
          },
        ),
      }),
      token: 'tok',
    );
    expect(find.text('Something went wrong on our side.'), findsOneWidget);
    expect(find.text('Try again'), findsOneWidget);
  });

  testWidgets(
    'wide screens use a navigation rail; large text does not overflow',
    (tester) async {
      await pumpApp(
        tester,
        FakeAdapter(signedInRoutes()),
        token: 'tok',
        size: const Size(1024, 768),
      );
      expect(find.byType(NavigationRail), findsOneWidget);
      await pumpApp(
        tester,
        FakeAdapter(signedInRoutes()),
        token: 'tok',
        size: const Size(320, 640),
        textScale: 2.0,
      );
      expect(find.byType(NavigationBar), findsOneWidget);
      expect(tester.takeException(), isNull);
    },
  );

  testWidgets('comparison result shows breakdown, warnings and completeness', (
    tester,
  ) async {
    final result = {
      'decision': 'tentative',
      'summary': 'Card A looks best at an estimated ₹33.00, but treat this as tentative.',
      'warnings': ['These are estimates.'],
      'options': [
        {
          'card_name': 'Card A',
          'issuer_name': 'Demo Bank',
          'network': 'visa',
          'completeness': 'partial',
          'effective_benefit_paise': 3300,
          'points_value_paise': 3300,
          'breakdown': [
            {
              'kind': 'earn',
              'label': 'Base rate',
              'detail': '2 points per ₹150',
              'points': 132,
            },
          ],
          'missing_data': ['Cap usage this period'],
          'warnings': [],
          'assumptions': ['Points valued at 25 paise'],
          'reasons': [],
        },
      ],
      'other_options': [
        {
          'card_name': 'Card B',
          'issuer_name': 'Demo Bank',
          'network': 'rupay',
          'completeness': 'insufficient',
          'effective_benefit_paise': null,
          'breakdown': [],
          'missing_data': ['Verified reward rules'],
          'warnings': [],
          'assumptions': [],
          'reasons': ['No verified rules.'],
        },
      ],
    };
    await tester.pumpWidget(
      MaterialApp(
        home: Scaffold(
          body: SingleChildScrollView(
            child: ComparisonResultView(result: result),
          ),
        ),
      ),
    );
    expect(find.text('Tentative result'), findsOneWidget);
    expect(find.text('₹33.00'), findsOneWidget);
    expect(find.text('Cannot be valued'), findsOneWidget);
    expect(find.text('Partial data'), findsOneWidget);
    expect(find.text('Points value is an estimate'), findsOneWidget);
    expect(find.text('Cap usage this period'), findsOneWidget);
  });

  testWidgets('status badges expose text to screen readers', (tester) async {
    final handle = tester.ensureSemantics();
    await tester.pumpWidget(
      const MaterialApp(
        home: Scaffold(body: StatusBadge('manual', 'Entered by you')),
      ),
    );
    expect(find.bySemanticsLabel('Entered by you'), findsOneWidget);
    handle.dispose();
  });
}
