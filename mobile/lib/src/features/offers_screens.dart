import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';

import '../core/money.dart';
import '../models/models.dart';
import '../providers.dart';
import '../widgets/common.dart';
import 'shell.dart';

class OffersScreen extends ConsumerStatefulWidget {
  const OffersScreen({super.key});
  @override
  ConsumerState<OffersScreen> createState() => _OffersScreenState();
}

class _OffersScreenState extends ConsumerState<OffersScreen> {
  bool _mine = false;

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: const Text('Offers'),
        actions: [
          Row(
            children: [
              const Text('My cards'),
              Switch(value: _mine, onChanged: (v) => setState(() => _mine = v)),
            ],
          ),
        ],
      ),
      body: AsyncBody<List<Offer>>(
        provider: offersProvider(_mine),
        builder: (context, offers) => offers.isEmpty
            ? const EmptyState(
                icon: Icons.sell_outlined,
                title: 'No live offers',
                message: 'Offers appear here once our team has verified them.',
              )
            : PageBody(
                children: [
                  for (final o in offers)
                    Card(
                      child: ListTile(
                        title: Text(o.title),
                        subtitle: Padding(
                          padding: const EdgeInsets.only(top: 4),
                          child: Wrap(
                            spacing: 6,
                            runSpacing: 4,
                            children: [
                              Text(
                                '${o.merchant ?? 'Any merchant'} · ends ${o.endsAt?.toIso8601String().substring(0, 10) ?? 'not stated'}',
                              ),
                              if (o.isSponsored)
                                const StatusBadge('sponsored', 'Sponsored'),
                              if (o.isDemo) const StatusBadge('demo', 'Demo'),
                            ],
                          ),
                        ),
                        onTap: () => context.push('/more/offers/${o.id}'),
                      ),
                    ),
                ],
              ),
      ),
    );
  }
}

class OfferDetailScreen extends ConsumerWidget {
  const OfferDetailScreen({super.key, required this.id});
  final int id;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    return Scaffold(
      appBar: AppBar(title: const Text('Offer')),
      body: AsyncBody<Offer>(
        provider: offerDetailProvider(id),
        builder: (context, o) {
          final r = o.raw;
          final gift = r['gift_card'] as Map?;
          final conditions = ((r['conditions'] as List?) ?? const [])
              .cast<Map>();
          return PageBody(
            children: [
              Text(o.title, style: Theme.of(context).textTheme.headlineSmall),
              o.lastVerifiedAt == null
                  ? const StatusBadge('stale', 'Not verified')
                  : StatusBadge(
                      'verified',
                      'Verified ${o.lastVerifiedAt!.toIso8601String().substring(0, 10)}',
                    ),
              if ((r['description'] ?? '').toString().isNotEmpty)
                Text('${r['description']}'),
              SectionCard(
                child: Column(
                  children: [
                    KeyValue(
                      'Minimum spend',
                      o.minSpendPaise == null || o.minSpendPaise == 0
                          ? 'None'
                          : formatPaise(o.minSpendPaise, showPaise: false),
                    ),
                    KeyValue(
                      'Maximum benefit',
                      o.maxBenefitPaise == null
                          ? 'Not capped in terms'
                          : formatPaise(o.maxBenefitPaise, showPaise: false),
                    ),
                    KeyValue(
                      'Valid until',
                      o.endsAt?.toIso8601String().substring(0, 10) ??
                          'Not stated',
                    ),
                    KeyValue(
                      'Combines with card rewards',
                      r['stackable_with_rewards'] == null
                          ? 'Terms do not say'
                          : (r['stackable_with_rewards'] == true
                                ? 'Yes'
                                : 'No'),
                    ),
                  ],
                ),
              ),
              for (final c in conditions)
                NoticeBox(
                  kind: 'info',
                  title: '${c['label']}',
                  lines: ['${c['description']}'],
                ),
              if (gift != null)
                SectionCard(
                  title: 'Gift card: ${gift['brand']}',
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      KeyValue('Where it can be used', '${gift['usable_at']}'),
                      KeyValue('Restrictions', '${gift['restrictions']}'),
                      KeyValue('Validity', '${gift['validity']}'),
                      KeyValue('Refunds', '${gift['refund_policy']}'),
                      const NoticeBox(
                        kind: 'info',
                        lines: [
                          'Gift card purchase through TrivCash is not available yet.',
                        ],
                      ),
                    ],
                  ),
                ),
              if (r['source_url'] != null)
                SelectableText('Official terms: ${r['source_url']}'),
            ],
          );
        },
      ),
    );
  }
}
