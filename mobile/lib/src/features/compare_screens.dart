import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';

import '../core/api_client.dart';
import '../core/api_exception.dart';
import '../core/money.dart';
import '../models/models.dart';
import '../providers.dart';
import '../theme/theme.dart';
import '../widgets/common.dart';
import 'shell.dart';

class CompareScreen extends ConsumerStatefulWidget {
  const CompareScreen({super.key});
  @override
  ConsumerState<CompareScreen> createState() => _CompareScreenState();
}

class _CompareScreenState extends ConsumerState<CompareScreen> {
  final _form = GlobalKey<FormState>();
  final _amount = TextEditingController();
  String _method = 'online';
  String? _category;
  String? _merchant;
  bool _international = false;
  final Set<int> _selected = {};
  bool _initialised = false;
  bool _busy = false;
  Json? _result;
  String? _error;

  Future<void> _run() async {
    if (!_form.currentState!.validate()) return;
    if (_selected.isEmpty) {
      setState(() => _error = 'Choose at least one card.');
      return;
    }
    setState(() {
      _busy = true;
      _error = null;
    });
    try {
      final res = await ref.read(apiProvider).post('comparisons', {
        'amount_paise': parseRupees(_amount.text),
        'payment_method': _method,
        if (_category != null) 'spending_category_id': int.parse(_category!),
        if (_merchant != null) 'merchant_id': int.parse(_merchant!),
        'international': _international,
        'user_card_ids': _selected.toList(),
      });
      setState(() => _result = (res['data'] as Map).cast<String, dynamic>());
    } catch (e) {
      final api = asApiException(e);
      setState(
        () => _error =
            api?.fieldError('amount') ??
            api?.fieldError('user_card_ids') ??
            describeError(e),
      );
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final cards = ref.watch(cardsProvider);
    final meta = ref.watch(metaProvider);
    return Scaffold(
      appBar: AppBar(title: const Text('Best card for a purchase')),
      body: cards.when(
        loading: () => const Center(child: CircularProgressIndicator()),
        error: (e, _) =>
            ErrorRetry(error: e, onRetry: () => ref.invalidate(cardsProvider)),
        data: (list) {
          if (list.isEmpty) {
            return const EmptyState(
              icon: Icons.credit_card,
              title: 'Add a card first',
              message: 'Comparisons use the cards in your wallet.',
            );
          }
          if (!_initialised) {
            _selected.addAll(list.map((c) => c.id));
            _initialised = true;
          }
          final m = meta.value;
          return Form(
            key: _form,
            child: PageBody(
              children: [
                TextFormField(
                  key: const Key('compare-amount'),
                  controller: _amount,
                  decoration: const InputDecoration(
                    labelText: 'Purchase amount',
                    prefixText: '₹ ',
                    helperText: 'For example 2499 or 2499.50',
                  ),
                  keyboardType: const TextInputType.numberWithOptions(
                    decimal: true,
                  ),
                  validator: (v) =>
                      (v == null ||
                          parseRupees(v) == null ||
                          parseRupees(v) == 0)
                      ? 'Enter an amount in rupees'
                      : null,
                ),
                DropdownButtonFormField<String>(
                  initialValue: _method,
                  isExpanded: true,
                  decoration: const InputDecoration(
                    labelText: 'How will you pay?',
                  ),
                  items: [
                    for (final p
                        in m?.paymentMethods ??
                            [NamedOption('online', 'Online card payment')])
                      DropdownMenuItem(value: p.id, child: Text(p.name)),
                  ],
                  onChanged: (v) => setState(() => _method = v ?? 'online'),
                ),
                DropdownButtonFormField<String?>(
                  initialValue: _category,
                  isExpanded: true,
                  decoration: const InputDecoration(
                    labelText: 'Category (optional)',
                  ),
                  items: [
                    const DropdownMenuItem(
                      value: null,
                      child: Text('Not sure'),
                    ),
                    for (final c in m?.categories ?? <NamedOption>[])
                      DropdownMenuItem(value: c.id, child: Text(c.name)),
                  ],
                  onChanged: (v) => setState(() => _category = v),
                ),
                DropdownButtonFormField<String?>(
                  initialValue: _merchant,
                  isExpanded: true,
                  decoration: const InputDecoration(
                    labelText: 'Merchant (optional)',
                  ),
                  items: [
                    const DropdownMenuItem(
                      value: null,
                      child: Text('Any or not listed'),
                    ),
                    for (final c in m?.merchants ?? <NamedOption>[])
                      DropdownMenuItem(
                        value: c.id,
                        child: Text(c.name, overflow: TextOverflow.ellipsis),
                      ),
                  ],
                  onChanged: (v) => setState(() => _merchant = v),
                ),
                SwitchListTile(
                  contentPadding: EdgeInsets.zero,
                  value: _international,
                  onChanged: (v) => setState(() => _international = v),
                  title: const Text(
                    'International or foreign-currency purchase',
                  ),
                ),
                Text(
                  'Cards to compare',
                  style: Theme.of(context).textTheme.titleSmall,
                ),
                for (final c in list)
                  CheckboxListTile(
                    contentPadding: EdgeInsets.zero,
                    value: _selected.contains(c.id),
                    title: Text(c.displayName),
                    onChanged: (v) => setState(
                      () => v == true
                          ? _selected.add(c.id)
                          : _selected.remove(c.id),
                    ),
                  ),
                if (_error != null) NoticeBox(kind: 'danger', lines: [_error!]),
                FilledButton.icon(
                  key: const Key('compare-submit'),
                  onPressed: _busy ? null : _run,
                  icon: const Icon(Icons.balance),
                  label: Text(_busy ? 'Comparing…' : 'Compare cards'),
                ),
                if (_result != null) ComparisonResultView(result: _result!),
              ],
            ),
          );
        },
      ),
    );
  }
}

/// Renders the shared engine output (same structure as the web).
class ComparisonResultView extends StatelessWidget {
  const ComparisonResultView({super.key, required this.result});
  final Json result;

  @override
  Widget build(BuildContext context) {
    final decision = result['decision'] as String? ?? 'cannot_determine';
    final options = [
      ...((result['options'] as List?) ?? const []),
      ...((result['other_options'] as List?) ?? const []),
    ].cast<Map>();
    final kind = switch (decision) {
      'recommended' => 'success',
      'tentative' => 'warning',
      _ => 'danger',
    };
    final title = switch (decision) {
      'recommended' => 'Best estimated option',
      'tentative' => 'Tentative result',
      _ => 'We cannot give a reliable answer',
    };
    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        NoticeBox(kind: kind, title: title, lines: ['${result['summary']}']),
        const SizedBox(height: 12),
        for (final (i, o) in options.indexed) ...[
          _OptionCard(
            option: o.cast<String, dynamic>(),
            rank: i < ((result['options'] as List?)?.length ?? 0)
                ? i + 1
                : null,
          ),
          const SizedBox(height: 10),
        ],
        NoticeBox(
          kind: 'info',
          title: 'Before you pay',
          lines: [
            for (final w in (result['warnings'] as List? ?? const [])) '$w',
          ],
        ),
      ],
    );
  }
}

class _OptionCard extends StatelessWidget {
  const _OptionCard({required this.option, this.rank});
  final Json option;
  final int? rank;

  List<String> _strings(String key) =>
      ((option[key] as List?) ?? const []).map((e) => '$e').toList();

  @override
  Widget build(BuildContext context) {
    final benefit = option['effective_benefit_paise'] as int?;
    final completeness = option['completeness'] as String? ?? 'insufficient';
    final breakdown = ((option['breakdown'] as List?) ?? const []).cast<Map>();
    return Card(
      child: Padding(
        padding: const EdgeInsets.all(16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                if (rank != null)
                  Padding(
                    padding: const EdgeInsets.only(right: 8, top: 2),
                    child: CircleAvatar(
                      radius: 12,
                      backgroundColor: TcColors.ink,
                      child: Text(
                        '$rank',
                        style: const TextStyle(
                          color: Colors.white,
                          fontSize: 12,
                        ),
                      ),
                    ),
                  ),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        '${option['card_name']}',
                        style: Theme.of(context).textTheme.titleMedium,
                      ),
                      Text(
                        '${option['issuer_name']} · ${'${option['network']}'.toUpperCase()}',
                        style: const TextStyle(
                          color: TcColors.muted,
                          fontSize: 13,
                        ),
                      ),
                    ],
                  ),
                ),
                Column(
                  crossAxisAlignment: CrossAxisAlignment.end,
                  children: [
                    Text(
                      benefit == null
                          ? 'Cannot be valued'
                          : formatPaise(benefit),
                      style: Theme.of(context).textTheme.titleLarge,
                    ),
                    const Text(
                      'estimated',
                      style: TextStyle(color: TcColors.muted, fontSize: 12),
                    ),
                  ],
                ),
              ],
            ),
            const SizedBox(height: 8),
            Wrap(
              spacing: 6,
              runSpacing: 4,
              children: [
                switch (completeness) {
                  'complete' => const StatusBadge('verified', 'Complete data'),
                  'partial' => const StatusBadge('partial', 'Partial data'),
                  _ => const StatusBadge('danger', 'Insufficient data'),
                },
                if ((option['points_value_paise'] ?? 0) is int &&
                    (option['points_value_paise'] ?? 0) > 0)
                  const StatusBadge('estimate', 'Points value is an estimate'),
              ],
            ),
            if (breakdown.isNotEmpty) ...[
              const SizedBox(height: 10),
              for (final l in breakdown)
                KeyValue(
                  '${l['label']}${l['detail'] != null ? '\n${l['detail']}' : ''}',
                  [
                    if (l['points'] != null)
                      '${formatPoints(l['points'] as int)} pts',
                    if (l['amount_paise'] != null)
                      formatPaise(l['amount_paise'] as int),
                  ].join('\n'),
                ),
            ],
            for (final (key, label, kind) in [
              ('reasons', 'Why', 'info'),
              ('missing_data', 'Missing information', 'warning'),
              ('warnings', 'Warnings', 'warning'),
              ('assumptions', 'Assumptions', 'info'),
            ])
              if (_strings(key).isNotEmpty)
                Padding(
                  padding: const EdgeInsets.only(top: 8),
                  child: NoticeBox(
                    kind: kind,
                    title: label,
                    lines: _strings(key),
                  ),
                ),
          ],
        ),
      ),
    );
  }
}
