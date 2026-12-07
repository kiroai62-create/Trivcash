import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';

import '../core/api_exception.dart';
import '../core/money.dart';
import '../models/models.dart';
import '../providers.dart';
import '../theme/theme.dart';
import '../widgets/common.dart';
import 'shell.dart';

class WalletScreen extends ConsumerWidget {
  const WalletScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    return DefaultTabController(
      length: 2,
      child: Scaffold(
        appBar: AppBar(
          title: const Text('Wallet'),
          bottom: const TabBar(
            tabs: [
              Tab(text: 'Cards'),
              Tab(text: 'Points & miles'),
            ],
          ),
        ),
        body: const TabBarView(children: [_CardsTab(), _BalancesTab()]),
      ),
    );
  }
}

class _CardsTab extends ConsumerWidget {
  const _CardsTab();

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    return AsyncBody<List<UserCard>>(
      provider: cardsProvider,
      builder: (context, cards) => cards.isEmpty
          ? EmptyState(
              icon: Icons.credit_card,
              title: 'No cards yet',
              message: 'Add the cards you use so TrivCash can compare them.',
              action: () => context.push('/wallet/cards/add'),
              actionLabel: 'Add a card',
            )
          : PageBody(
              onRefresh: () async => ref.invalidate(cardsProvider),
              children: [
                for (final c in cards)
                  Card(
                    child: ListTile(
                      title: Text(c.displayName),
                      subtitle: Text(
                        '${c.product.issuer} · ${c.product.network}',
                      ),
                      trailing: c.product.isDemo
                          ? const StatusBadge('demo', 'Demo')
                          : const Icon(Icons.chevron_right),
                      onTap: () => context.push('/wallet/cards/${c.id}'),
                    ),
                  ),
                OutlinedButton.icon(
                  onPressed: () => context.push('/wallet/cards/add'),
                  icon: const Icon(Icons.add),
                  label: const Text('Add card'),
                ),
              ],
            ),
    );
  }
}

class _BalancesTab extends ConsumerWidget {
  const _BalancesTab();

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    return AsyncBody<List<LoyaltyAccount>>(
      provider: accountsProvider,
      builder: (context, list) => list.isEmpty
          ? EmptyState(
              icon: Icons.account_balance_wallet,
              title: 'No balances yet',
              message: 'Add card points, airline miles or hotel points.',
              action: () => context.push('/wallet/balances/add'),
              actionLabel: 'Add a balance',
            )
          : PageBody(
              onRefresh: () async => ref.invalidate(accountsProvider),
              children: [
                const NoticeBox(
                  kind: 'info',
                  lines: [
                    'Balances are entered by you. Automatic sync is not connected.',
                  ],
                ),
                for (final a in list)
                  Card(
                    child: ListTile(
                      title: Text(a.title),
                      subtitle: Padding(
                        padding: const EdgeInsets.only(top: 4),
                        child: Wrap(
                          spacing: 6,
                          runSpacing: 4,
                          children: [
                            balanceBadge(a.freshness),
                            if (a.expiryDate != null)
                              StatusBadge(
                                'warning',
                                'Expires ${a.expiryDate!.toIso8601String().substring(0, 10)}',
                              ),
                          ],
                        ),
                      ),
                      trailing: Text(
                        formatPoints(a.balancePoints),
                        style: Theme.of(context).textTheme.titleMedium,
                      ),
                      onTap: () =>
                          context.push('/wallet/balances/${a.id}', extra: a),
                    ),
                  ),
                OutlinedButton.icon(
                  onPressed: () => context.push('/wallet/balances/add'),
                  icon: const Icon(Icons.add),
                  label: const Text('Add balance'),
                ),
              ],
            ),
    );
  }
}

class AddCardScreen extends ConsumerStatefulWidget {
  const AddCardScreen({super.key});
  @override
  ConsumerState<AddCardScreen> createState() => _AddCardScreenState();
}

class _AddCardScreenState extends ConsumerState<AddCardScreen> {
  int? _productId;
  final _nickname = TextEditingController();
  final _form = GlobalKey<FormState>();
  bool _busy = false;
  String _query = '';

  Future<void> _save() async {
    if (_productId == null || !_form.currentState!.validate()) return;
    setState(() => _busy = true);
    try {
      await ref.read(apiProvider).post('cards', {
        'card_product_id': _productId,
        if (_nickname.text.trim().isNotEmpty) 'nickname': _nickname.text.trim(),
      });
      ref.invalidate(cardsProvider);
      ref.invalidate(dashboardProvider);
      if (mounted) {
        showSnack(context, 'Card added.');
        context.pop();
      }
    } catch (e) {
      if (mounted) {
        showSnack(
          context,
          asApiException(e)?.fieldError('nickname') ?? describeError(e),
        );
      }
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: const Text('Add a card')),
      body: AsyncBody<List<CardProduct>>(
        provider: productsProvider,
        builder: (context, products) {
          final filtered = products
              .where(
                (p) => '${p.issuer} ${p.name}'.toLowerCase().contains(
                  _query.toLowerCase(),
                ),
              )
              .toList();
          return Form(
            key: _form,
            child: PageBody(
              children: [
                const NoticeBox(
                  kind: 'info',
                  lines: [
                    'Choose the card product. Do not enter your card number anywhere in TrivCash.',
                  ],
                ),
                TextField(
                  decoration: const InputDecoration(
                    labelText: 'Search cards',
                    prefixIcon: Icon(Icons.search),
                  ),
                  onChanged: (v) => setState(() => _query = v),
                ),
                if (filtered.isEmpty)
                  const Text(
                    'No matching cards. Contact support if yours is missing.',
                  ),
                RadioGroup<int>(
                  groupValue: _productId,
                  onChanged: (v) => setState(() => _productId = v),
                  child: Column(
                    children: [
                      for (final p in filtered.take(50))
                        RadioListTile<int>(
                          value: p.id,
                          title: Text(p.name),
                          subtitle: Text(
                            '${p.issuer} · ${p.network}${p.isDemo ? ' · demo' : ''}',
                          ),
                        ),
                    ],
                  ),
                ),
                TextFormField(
                  controller: _nickname,
                  decoration: const InputDecoration(
                    labelText: 'Nickname (optional)',
                  ),
                  maxLength: 60,
                  validator: V.noCardNumber,
                ),
                FilledButton(
                  onPressed: (_busy || _productId == null) ? null : _save,
                  child: const Text('Add card'),
                ),
              ],
            ),
          );
        },
      ),
    );
  }
}

class CardDetailScreen extends ConsumerWidget {
  const CardDetailScreen({super.key, required this.id});
  final int id;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    return Scaffold(
      appBar: AppBar(
        title: const Text('Card'),
        actions: [
          IconButton(
            tooltip: 'Remove card',
            icon: const Icon(Icons.delete_outline),
            onPressed: () async {
              final ok = await showDialog<bool>(
                context: context,
                builder: (c) => AlertDialog(
                  title: const Text('Remove card?'),
                  content: const Text('Linked balances are kept.'),
                  actions: [
                    TextButton(
                      onPressed: () => Navigator.pop(c, false),
                      child: const Text('Cancel'),
                    ),
                    FilledButton(
                      onPressed: () => Navigator.pop(c, true),
                      child: const Text('Remove'),
                    ),
                  ],
                ),
              );
              if (ok != true) return;
              try {
                await ref.read(apiProvider).delete('cards/$id');
                ref.invalidate(cardsProvider);
                ref.invalidate(dashboardProvider);
                if (context.mounted) context.pop();
              } catch (e) {
                if (context.mounted) showSnack(context, describeError(e));
              }
            },
          ),
        ],
      ),
      body: AsyncBody<UserCard>(
        provider: cardDetailProvider(id),
        builder: (context, c) {
          final p = c.details ?? c.product;
          return PageBody(
            children: [
              Text(
                c.displayName,
                style: Theme.of(context).textTheme.headlineSmall,
              ),
              Text(
                '${p.issuer} · ${p.network}${p.programme != null ? ' · ${p.programme}' : ''}',
                style: const TextStyle(color: TcColors.muted),
              ),
              Wrap(
                spacing: 6,
                children: [
                  p.lastVerifiedAt == null
                      ? const StatusBadge('stale', 'Not verified')
                      : StatusBadge(
                          'verified',
                          'Verified ${p.lastVerifiedAt!.toIso8601String().substring(0, 10)}',
                        ),
                  if (p.isDemo) const StatusBadge('demo', 'Demo data'),
                ],
              ),
              SectionCard(
                title: 'Fees',
                child: Column(
                  children: [
                    KeyValue(
                      'Joining fee',
                      p.joiningFeePaise == null
                          ? 'Not recorded'
                          : formatPaise(p.joiningFeePaise, showPaise: false),
                    ),
                    KeyValue(
                      'Annual fee',
                      p.annualFeePaise == null
                          ? 'Not recorded'
                          : formatPaise(p.annualFeePaise, showPaise: false),
                    ),
                    KeyValue(
                      'Forex markup',
                      p.forexMarkupBps == null
                          ? 'Not recorded'
                          : formatBps(p.forexMarkupBps),
                    ),
                  ],
                ),
              ),
              SectionCard(
                title: 'Reward rules',
                child: p.rules.isEmpty
                    ? const NoticeBox(
                        kind: 'warning',
                        lines: [
                          'TrivCash has no verified reward rules for this card yet, so it cannot be ranked in comparisons.',
                        ],
                      )
                    : Column(
                        children: [
                          for (final r in p.rules)
                            ListTile(
                              contentPadding: EdgeInsets.zero,
                              title: Text('${r['name']}: ${r['description']}'),
                              subtitle: Text(
                                '${r['applies_to']}${r['stale'] == true ? ' · may be outdated' : ''}',
                              ),
                              trailing: r['stale'] == true
                                  ? const StatusBadge('stale', 'Check')
                                  : const StatusBadge('verified', 'Verified'),
                            ),
                        ],
                      ),
              ),
              if ((p.raw['benefits_summary'] ?? '').toString().isNotEmpty)
                SectionCard(
                  title: 'Benefits',
                  child: Text('${p.raw['benefits_summary']}'),
                ),
            ],
          );
        },
      ),
    );
  }
}

class BalanceFormScreen extends ConsumerStatefulWidget {
  const BalanceFormScreen({super.key, this.account});
  final LoyaltyAccount? account;
  @override
  ConsumerState<BalanceFormScreen> createState() => _BalanceFormScreenState();
}

class _BalanceFormScreenState extends ConsumerState<BalanceFormScreen> {
  final _form = GlobalKey<FormState>();
  late final _balance = TextEditingController(
    text: widget.account?.balancePoints?.toString() ?? '',
  );
  late final _label = TextEditingController(text: widget.account?.label ?? '');
  late int? _programme = widget.account?.programmeId;
  late DateTime? _expiry = widget.account?.expiryDate;
  late bool _remind = widget.account?.expiryReminder ?? false;
  bool _busy = false;

  Future<void> _save() async {
    if (!_form.currentState!.validate() || _programme == null) return;
    setState(() => _busy = true);
    final body = {
      'reward_programme_id': _programme,
      'label': _label.text.trim().isEmpty ? null : _label.text.trim(),
      'balance_points': int.tryParse(_balance.text.trim()),
      'expiry_date': _expiry?.toIso8601String().substring(0, 10),
      'expiry_reminder': _remind,
    };
    try {
      final api = ref.read(apiProvider);
      if (widget.account == null) {
        await api.post('loyalty-accounts', body);
      } else {
        await api.put('loyalty-accounts/${widget.account!.id}', body);
      }
      ref.invalidate(accountsProvider);
      ref.invalidate(dashboardProvider);
      if (mounted) context.pop();
    } catch (e) {
      if (mounted) showSnack(context, describeError(e));
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: Text(widget.account == null ? 'Add balance' : 'Update balance'),
      ),
      body: AsyncBody<List<Programme>>(
        provider: programmesProvider,
        builder: (context, programmes) => Form(
          key: _form,
          child: PageBody(
            children: [
              DropdownButtonFormField<int>(
                initialValue: _programme,
                isExpanded: true,
                decoration: const InputDecoration(labelText: 'Programme'),
                items: [
                  for (final p in programmes)
                    DropdownMenuItem(
                      value: p.id,
                      child: Text(
                        '${p.name} (${p.type})',
                        overflow: TextOverflow.ellipsis,
                      ),
                    ),
                ],
                onChanged: (v) => setState(() => _programme = v),
                validator: (v) => v == null ? 'Choose a programme' : null,
              ),
              TextFormField(
                controller: _label,
                decoration: const InputDecoration(
                  labelText: 'Label (optional)',
                ),
                maxLength: 80,
              ),
              TextFormField(
                controller: _balance,
                decoration: const InputDecoration(
                  labelText: 'Current balance (points)',
                  helperText: 'As shown by your bank or programme',
                ),
                keyboardType: TextInputType.number,
                validator: (v) =>
                    (v == null ||
                        v.isEmpty ||
                        int.tryParse(v) != null && int.parse(v) >= 0)
                    ? null
                    : 'Enter a whole number',
              ),
              ListTile(
                contentPadding: EdgeInsets.zero,
                title: const Text('Expiry date (optional)'),
                subtitle: Text(
                  _expiry == null
                      ? 'Not set'
                      : _expiry!.toIso8601String().substring(0, 10),
                ),
                trailing: const Icon(Icons.calendar_today),
                onTap: () async {
                  final d = await showDatePicker(
                    context: context,
                    firstDate: DateTime.now(),
                    lastDate: DateTime.now().add(const Duration(days: 3650)),
                    initialDate:
                        _expiry ?? DateTime.now().add(const Duration(days: 90)),
                  );
                  if (d != null) setState(() => _expiry = d);
                },
              ),
              SwitchListTile(
                contentPadding: EdgeInsets.zero,
                value: _remind,
                onChanged: (v) => setState(() => _remind = v),
                title: const Text('Remind me 14 days before expiry'),
              ),
              FilledButton(
                onPressed: _busy ? null : _save,
                child: const Text('Save balance'),
              ),
              if (widget.account != null)
                TextButton(
                  onPressed: () async {
                    await ref
                        .read(apiProvider)
                        .delete('loyalty-accounts/${widget.account!.id}');
                    ref.invalidate(accountsProvider);
                    if (context.mounted) context.pop();
                  },
                  child: const Text('Delete balance'),
                ),
            ],
          ),
        ),
      ),
    );
  }
}
