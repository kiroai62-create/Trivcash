import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';

import '../core/api_exception.dart';
import '../core/money.dart';
import '../models/models.dart';
import '../providers.dart';
import '../widgets/common.dart';
import 'shell.dart';

class GoalsScreen extends ConsumerWidget {
  const GoalsScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    return Scaffold(
      appBar: AppBar(title: const Text('Travel goals')),
      floatingActionButton: FloatingActionButton.extended(
        onPressed: () => context.push('/more/goals/new'),
        icon: const Icon(Icons.add),
        label: const Text('New goal'),
      ),
      body: AsyncBody<List<TravelGoal>>(
        provider: goalsProvider,
        builder: (context, goals) => goals.isEmpty
            ? const EmptyState(
                icon: Icons.flag_outlined,
                title: 'No goals yet',
                message: 'For example: return flight to Singapore, about 60,000 miles.',
              )
            : PageBody(
                onRefresh: () async => ref.invalidate(goalsProvider),
                children: [
                  for (final g in goals)
                    SectionCard(
                      title: g.title,
                      trailing: IconButton(
                        tooltip: 'Delete goal',
                        icon: const Icon(Icons.delete_outline),
                        onPressed: () async {
                          await ref
                              .read(apiProvider)
                              .delete('travel-goals/${g.id}');
                          ref.invalidate(goalsProvider);
                        },
                      ),
                      child: _GoalProgressView(goal: g),
                    ),
                ],
              ),
      ),
    );
  }
}

class _GoalProgressView extends StatelessWidget {
  const _GoalProgressView({required this.goal});
  final TravelGoal goal;

  @override
  Widget build(BuildContext context) {
    final p = goal.progress;
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        if (goal.destination != null) Text(goal.destination!),
        const SizedBox(height: 8),
        LinearProgressIndicator(
          value: (p?.percent ?? 0) / 100,
          semanticsLabel: 'Goal progress',
        ),
        const SizedBox(height: 6),
        Text(
          '${p?.percent ?? 0}% · ${formatPoints(p?.available)} of ${formatPoints(goal.targetPoints)} ${goal.programmeName ?? ''} points',
        ),
        if (p != null && p.missing > 0)
          Text('${formatPoints(p.missing)} points to go'),
        if (p != null && p.warnings.isNotEmpty)
          Padding(
            padding: const EdgeInsets.only(top: 8),
            child: NoticeBox(kind: 'warning', lines: p.warnings),
          ),
        if (p != null && p.missingData.isNotEmpty)
          Padding(
            padding: const EdgeInsets.only(top: 8),
            child: NoticeBox(
              kind: 'info',
              title: 'Missing information',
              lines: p.missingData,
            ),
          ),
      ],
    );
  }
}

class GoalFormScreen extends ConsumerStatefulWidget {
  const GoalFormScreen({super.key});
  @override
  ConsumerState<GoalFormScreen> createState() => _GoalFormScreenState();
}

class _GoalFormScreenState extends ConsumerState<GoalFormScreen> {
  final _form = GlobalKey<FormState>();
  final _title = TextEditingController();
  final _destination = TextEditingController();
  final _points = TextEditingController();
  int? _programme;
  final Set<int> _accounts = {};
  bool _busy = false;

  @override
  Widget build(BuildContext context) {
    final programmes =
        ref.watch(programmesProvider).value ?? const <Programme>[];
    final accounts =
        ref.watch(accountsProvider).value ?? const <LoyaltyAccount>[];
    return Scaffold(
      appBar: AppBar(title: const Text('New travel goal')),
      body: Form(
        key: _form,
        child: PageBody(
          children: [
            TextFormField(
              controller: _title,
              decoration: const InputDecoration(labelText: 'Goal'),
              validator: (v) => V.required(v, 'Goal'),
            ),
            TextFormField(
              controller: _destination,
              decoration: const InputDecoration(
                labelText: 'Destination (optional)',
              ),
            ),
            DropdownButtonFormField<int>(
              initialValue: _programme,
              isExpanded: true,
              decoration: const InputDecoration(
                labelText: 'Programme you will redeem in',
              ),
              items: [
                for (final p in programmes)
                  DropdownMenuItem(
                    value: p.id,
                    child: Text(p.name, overflow: TextOverflow.ellipsis),
                  ),
              ],
              onChanged: (v) => setState(() => _programme = v),
              validator: (v) => v == null ? 'Choose a programme' : null,
            ),
            TextFormField(
              controller: _points,
              decoration: const InputDecoration(
                labelText: 'Approximate points needed',
              ),
              keyboardType: TextInputType.number,
              validator: (v) => (int.tryParse(v ?? '') ?? 0) > 0
                  ? null
                  : 'Enter a number of points',
            ),
            if (accounts.isNotEmpty)
              Text(
                'Balances that count towards it',
                style: Theme.of(context).textTheme.titleSmall,
              ),
            for (final a in accounts)
              CheckboxListTile(
                contentPadding: EdgeInsets.zero,
                value: _accounts.contains(a.id),
                title: Text(a.title),
                subtitle: Text('${formatPoints(a.balancePoints)} points'),
                onChanged: (v) => setState(
                  () =>
                      v == true ? _accounts.add(a.id) : _accounts.remove(a.id),
                ),
              ),
            FilledButton(
              onPressed: _busy
                  ? null
                  : () async {
                      if (!_form.currentState!.validate()) return;
                      setState(() => _busy = true);
                      try {
                        await ref.read(apiProvider).post('travel-goals', {
                          'title': _title.text.trim(),
                          'destination': _destination.text.trim().isEmpty
                              ? null
                              : _destination.text.trim(),
                          'target_programme_id': _programme,
                          'target_points': int.parse(_points.text.trim()),
                          'loyalty_account_ids': _accounts.toList(),
                        });
                        ref.invalidate(goalsProvider);
                        ref.invalidate(dashboardProvider);
                        if (context.mounted) context.pop();
                      } catch (e) {
                        if (context.mounted) {
                          showSnack(context, describeError(e));
                        }
                      } finally {
                        if (mounted) setState(() => _busy = false);
                      }
                    },
              child: const Text('Save goal'),
            ),
          ],
        ),
      ),
    );
  }
}
