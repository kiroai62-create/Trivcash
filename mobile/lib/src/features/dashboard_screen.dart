import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';

import '../core/money.dart';
import '../models/models.dart';
import '../providers.dart';
import '../widgets/common.dart';
import 'shell.dart';

class DashboardScreen extends ConsumerWidget {
  const DashboardScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    return Scaffold(
      appBar: AppBar(
        title: const Text('TrivCash'),
        actions: [
          IconButton(
            tooltip: 'Support',
            onPressed: () => context.push('/more/support'),
            icon: const Icon(Icons.support_agent),
          ),
        ],
      ),
      body: AsyncBody<Map<String, dynamic>>(
        provider: dashboardProvider,
        builder: (context, d) {
          final cards = ((d['cards'] as List?) ?? const [])
              .map((e) => UserCard.fromJson((e as Map).cast<String, dynamic>()))
              .toList();
          final balances = ((d['balances'] as List?) ?? const [])
              .map(
                (e) =>
                    LoyaltyAccount.fromJson((e as Map).cast<String, dynamic>()),
              )
              .toList();
          final goals = ((d['goals'] as List?) ?? const [])
              .map(
                (e) => TravelGoal.fromJson((e as Map).cast<String, dynamic>()),
              )
              .toList();
          final alerts = (d['alerts'] as Map?) ?? const {};
          final expiring = (alerts['expiring'] as List?) ?? const [];
          final stale = (alerts['stale_balances'] as List?) ?? const [];
          final name = ((d['user'] as Map?)?['name'] ?? '')
              .toString()
              .split(' ')
              .first;
          return PageBody(
            onRefresh: () async => ref.invalidate(dashboardProvider),
            children: [
              Text(
                'Hello${name.isEmpty ? '' : ', $name'}',
                style: Theme.of(context).textTheme.headlineSmall,
              ),
              if (expiring.isNotEmpty)
                NoticeBox(
                  kind: 'warning',
                  title: 'Points expiring soon',
                  lines: [
                    for (final e in expiring)
                      '${e['points'] != null ? '${formatPoints(e['points'] as int)} points' : 'Points'} expire on ${e['expiry_date']} (as you entered it).',
                  ],
                ),
              if (stale.isNotEmpty)
                NoticeBox(
                  kind: 'info',
                  lines: [
                    '${stale.length} balance(s) have not been updated for over 30 days.',
                  ],
                ),
              if (cards.isEmpty)
                SectionCard(
                  child: EmptyState(
                    icon: Icons.credit_card,
                    title: 'Add your first card',
                    message: 'Choose your card product. You never need the card number.',
                    action: () => context.push('/wallet/cards/add'),
                    actionLabel: 'Add a card',
                  ),
                )
              else
                FilledButton.icon(
                  onPressed: () => context.go('/compare'),
                  icon: const Icon(Icons.balance),
                  label: const Text('Find the best card for a purchase'),
                ),
              SectionCard(
                title: 'Points and miles',
                trailing: TextButton(
                  onPressed: () => context.go('/wallet'),
                  child: const Text('All'),
                ),
                child: balances.isEmpty
                    ? const Text('No balances yet.')
                    : Column(
                        children: [
                          for (final a in balances.take(5))
                            ListTile(
                              contentPadding: EdgeInsets.zero,
                              title: Text(a.title),
                              subtitle: Align(
                                alignment: Alignment.centerLeft,
                                child: balanceBadge(a.freshness),
                              ),
                              trailing: Text(
                                formatPoints(a.balancePoints),
                                style: Theme.of(context).textTheme.titleMedium,
                              ),
                            ),
                          const Text(
                            'Each programme is shown separately. Points from different programmes are not interchangeable.',
                            style: TextStyle(fontSize: 12),
                          ),
                        ],
                      ),
              ),
              if (goals.isNotEmpty)
                SectionCard(
                  title: 'Travel goals',
                  child: Column(
                    children: [
                      for (final g in goals)
                        Padding(
                          padding: const EdgeInsets.symmetric(vertical: 6),
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Text('${g.title} · ${g.progress?.percent ?? 0}%'),
                              const SizedBox(height: 4),
                              LinearProgressIndicator(
                                value: (g.progress?.percent ?? 0) / 100,
                                semanticsLabel: 'Progress for ${g.title}',
                              ),
                            ],
                          ),
                        ),
                    ],
                  ),
                ),
            ],
          );
        },
      ),
    );
  }
}
