import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';

import '../core/api_client.dart';
import '../core/api_exception.dart';
import '../core/money.dart';
import '../models/models.dart';
import '../providers.dart';
import '../widgets/common.dart';
import 'shell.dart';

class TravelScreen extends ConsumerStatefulWidget {
  const TravelScreen({super.key});
  @override
  ConsumerState<TravelScreen> createState() => _TravelScreenState();
}

class _TravelScreenState extends ConsumerState<TravelScreen> {
  final _form = GlobalKey<FormState>();
  final _origin = TextEditingController();
  final _destination = TextEditingController();
  final _cash = TextEditingController();
  final _points = TextEditingController();
  final _taxes = TextEditingController(text: '0');
  final _travellers = TextEditingController(text: '1');
  int? _programme;
  int? _transfer;
  bool _useSaved = true;
  bool _busy = false;
  Json? _result;

  Future<void> _calculate() async {
    if (!_form.currentState!.validate()) return;
    setState(() => _busy = true);
    try {
      final res = await ref.read(apiProvider).post('travel/calculations', {
        'origin': _origin.text.trim(),
        'destination': _destination.text.trim(),
        'cash_price_paise': parseRupees(_cash.text),
        'points_required': int.parse(_points.text.trim()),
        'taxes_paise': parseRupees(_taxes.text) ?? 0,
        'travellers': int.parse(_travellers.text.trim()),
        'target_programme_id': ?_programme,
        'transfer_rule_id': ?_transfer,
        'use_saved_balances': _useSaved,
      });
      setState(() => _result = (res['data'] as Map).cast<String, dynamic>());
    } catch (e) {
      if (mounted) showSnack(context, describeError(e));
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final programmes =
        ref.watch(programmesProvider).value ?? const <Programme>[];
    final transfers =
        ref.watch(transfersProvider).value ?? const <TransferRoute>[];
    final travel = programmes
        .where((p) => p.type == 'airline' || p.type == 'hotel')
        .toList();
    final routes = transfers
        .where((t) => _programme == null || t.toId == _programme)
        .toList();
    return Scaffold(
      appBar: AppBar(title: const Text('Cash or points?')),
      body: Form(
        key: _form,
        child: PageBody(
          children: [
            const NoticeBox(
              kind: 'info',
              title: 'Live availability is not connected',
              lines: [
                'Enter the cash price and points price you see on the airline or hotel website. TrivCash does not search fares or award seats.',
              ],
            ),
            Row(
              children: [
                Expanded(
                  child: TextFormField(
                    controller: _origin,
                    decoration: const InputDecoration(labelText: 'From'),
                  ),
                ),
                const SizedBox(width: 12),
                Expanded(
                  child: TextFormField(
                    controller: _destination,
                    decoration: const InputDecoration(labelText: 'To'),
                  ),
                ),
              ],
            ),
            TextFormField(
              controller: _travellers,
              decoration: const InputDecoration(labelText: 'Travellers'),
              keyboardType: TextInputType.number,
              validator: (v) =>
                  (int.tryParse(v ?? '') ?? 0) >= 1 &&
                      (int.tryParse(v ?? '') ?? 0) <= 9
                  ? null
                  : 'Between 1 and 9',
            ),
            TextFormField(
              key: const Key('travel-cash'),
              controller: _cash,
              decoration: const InputDecoration(
                labelText: 'Cash price (total)',
                prefixText: '₹ ',
              ),
              keyboardType: const TextInputType.numberWithOptions(
                decimal: true,
              ),
              validator: (v) =>
                  parseRupees(v ?? '') == null ? 'Enter the cash price' : null,
            ),
            TextFormField(
              key: const Key('travel-points'),
              controller: _points,
              decoration: const InputDecoration(
                labelText: 'Points or miles required (total)',
              ),
              keyboardType: TextInputType.number,
              validator: (v) => (int.tryParse(v ?? '') ?? 0) > 0
                  ? null
                  : 'Enter the points required',
            ),
            TextFormField(
              controller: _taxes,
              decoration: const InputDecoration(
                labelText: 'Taxes and fees on the award',
                prefixText: '₹ ',
              ),
              keyboardType: const TextInputType.numberWithOptions(
                decimal: true,
              ),
              validator: (v) =>
                  (v == null || v.isEmpty || parseRupees(v) != null)
                  ? null
                  : 'Enter an amount',
            ),
            DropdownButtonFormField<int?>(
              initialValue: _programme,
              isExpanded: true,
              decoration: const InputDecoration(
                labelText: 'Airline or hotel programme',
              ),
              items: [
                const DropdownMenuItem(
                  value: null,
                  child: Text('Not selected'),
                ),
                for (final p in travel)
                  DropdownMenuItem(
                    value: p.id,
                    child: Text(p.name, overflow: TextOverflow.ellipsis),
                  ),
              ],
              onChanged: (v) => setState(() {
                _programme = v;
                _transfer = null;
              }),
            ),
            DropdownButtonFormField<int?>(
              key: ValueKey('transfer-$_programme'),
              initialValue: _transfer,
              isExpanded: true,
              decoration: const InputDecoration(
                labelText: 'Transfer from a card programme',
              ),
              items: [
                const DropdownMenuItem(value: null, child: Text('No transfer')),
                for (final t in routes)
                  DropdownMenuItem(
                    value: t.id,
                    child: Text(t.label, overflow: TextOverflow.ellipsis),
                  ),
              ],
              onChanged: (v) => setState(() => _transfer = v),
            ),
            SwitchListTile(
              contentPadding: EdgeInsets.zero,
              value: _useSaved,
              onChanged: (v) => setState(() => _useSaved = v),
              title: const Text('Use my saved balances'),
            ),
            FilledButton.icon(
              onPressed: _busy ? null : _calculate,
              icon: const Icon(Icons.calculate),
              label: Text(_busy ? 'Calculating…' : 'Calculate'),
            ),
            if (_result != null) TravelResultView(result: _result!),
          ],
        ),
      ),
    );
  }
}

class TravelResultView extends StatelessWidget {
  const TravelResultView({super.key, required this.result});
  final Json result;

  @override
  Widget build(BuildContext context) {
    final r = result;
    final points = (r['points_option'] as Map?) ?? const {};
    final gap = (r['gap'] as Map?) ?? const {};
    final transfer = r['transfer'] as Map?;
    final verdict = '${r['verdict']}';
    final (kind, title) = switch (verdict) {
      'points_look_better' => (
        'success',
        'Using points looks better on these numbers',
      ),
      'cash_looks_better' => (
        'warning',
        'Paying cash looks better on these numbers',
      ),
      'close' => ('info', 'It is close'),
      _ => ('info', 'Not enough information to compare fully'),
    };
    List<String> list(String k) =>
        ((r[k] as List?) ?? const []).map((e) => '$e').toList();
    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        NoticeBox(
          kind: kind,
          title: title,
          lines: const [
            'This is an estimate from the figures you entered. It is not guaranteed savings.',
          ],
        ),
        const SizedBox(height: 10),
        Wrap(
          spacing: 6,
          children: const [
            StatusBadge('manual', 'Manually entered prices'),
            StatusBadge('neutral', 'Live availability not connected'),
          ],
        ),
        const SizedBox(height: 10),
        SectionCard(
          title: 'Breakdown',
          child: Column(
            children: [
              KeyValue(
                'Cash booking: you pay',
                formatPaise(
                  ((r['cash_option'] as Map?) ??
                          const {})['out_of_pocket_paise']
                      as int?,
                ),
              ),
              KeyValue(
                'Points booking: you pay',
                formatPaise(points['out_of_pocket_paise'] as int?),
              ),
              KeyValue(
                'Points used',
                formatPoints(points['points_required'] as int?),
              ),
              KeyValue(
                'Transfer fee',
                points['transfer_fee_paise'] == null
                    ? 'Unknown'
                    : formatPaise(points['transfer_fee_paise'] as int),
              ),
              KeyValue(
                'Cash saved by using points',
                formatPaise(r['cash_saved_paise'] as int?),
              ),
              KeyValue(
                'Rewards forgone',
                formatPaise(r['rewards_forgone_paise'] as int?),
              ),
              KeyValue(
                'Implied value per point',
                r['implied_value_paise_per_point'] == null
                    ? '—'
                    : '${r['implied_value_paise_per_point']} paise',
                bold: true,
              ),
              KeyValue(
                "Points' alternative value",
                r['points_alternative_value_paise'] == null
                    ? 'Not provided'
                    : formatPaise(r['points_alternative_value_paise'] as int),
              ),
              KeyValue(
                'Estimated benefit',
                formatPaise(r['estimated_benefit_paise'] as int?),
                bold: true,
              ),
            ],
          ),
        ),
        if (transfer != null)
          SectionCard(
            title: 'Transfer',
            child: Column(
              children: [
                KeyValue(
                  '${transfer['from_programme']} → ${transfer['to_programme']}',
                  '${transfer['ratio']}',
                ),
                KeyValue(
                  'Points to transfer',
                  '${formatPoints(transfer['source_points_to_transfer'] as int?)} → ${formatPoints(transfer['target_points_received'] as int?)}',
                ),
                KeyValue(
                  'Estimated time',
                  '${transfer['estimated_time'] ?? 'Unknown'}',
                ),
                KeyValue(
                  'Shortfall',
                  gap['has_shortfall'] == true
                      ? '${formatPoints((gap['source_shortfall'] ?? gap['target_shortfall']) as int?)} points'
                      : 'None',
                ),
              ],
            ),
          ),
        for (final (k, label, kind) in [
          ('warnings', 'Before you transfer or book', 'warning'),
          ('missing_data', 'Missing information', 'info'),
          ('assumptions', 'Assumptions', 'info'),
        ])
          if (list(k).isNotEmpty)
            Padding(
              padding: const EdgeInsets.only(top: 10),
              child: NoticeBox(kind: kind, title: label, lines: list(k)),
            ),
      ],
    );
  }
}
