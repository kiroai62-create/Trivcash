import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';

import '../core/api_client.dart';
import '../core/api_exception.dart';
import '../providers.dart';
import '../theme/theme.dart';
import '../widgets/common.dart';
import 'shell.dart';

class MoreScreen extends ConsumerWidget {
  const MoreScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final user = ref.watch(sessionProvider).value?.user;
    final status = ref.watch(statusProvider).value;
    final assistant = (status?['features'] as Map?)?['assistant'] == true;
    Widget item(IconData icon, String label, String path, {String? subtitle}) =>
        ListTile(
          leading: Icon(icon),
          title: Text(label),
          subtitle: subtitle == null ? null : Text(subtitle),
          trailing: const Icon(Icons.chevron_right),
          onTap: () => context.push(path),
        );
    return Scaffold(
      appBar: AppBar(title: const Text('More')),
      body: PageBody(
        children: [
          if (user != null)
            ListTile(
              leading: const CircleAvatar(child: Icon(Icons.person)),
              title: Text(user.name),
              subtitle: Text(user.email),
            ),
          Card(
            child: Column(
              children: [
                item(Icons.flag_outlined, 'Travel goals', '/more/goals'),
                item(
                  Icons.sell_outlined,
                  'Offers and gift cards',
                  '/more/offers',
                ),
                item(
                  Icons.auto_awesome_outlined,
                  'Rewards assistant',
                  '/more/assistant',
                  subtitle: assistant ? null : 'Not available yet',
                ),
                item(Icons.support_agent, 'Support', '/more/support'),
              ],
            ),
          ),
          Card(
            child: Column(
              children: [
                item(Icons.workspace_premium_outlined, 'Plan', '/more/plan'),
                item(
                  Icons.devices_outlined,
                  'Signed-in devices',
                  '/more/sessions',
                ),
                item(
                  Icons.privacy_tip_outlined,
                  'Privacy and data',
                  '/more/privacy',
                ),
              ],
            ),
          ),
          OutlinedButton.icon(
            onPressed: () => ref.read(sessionProvider.notifier).logout(),
            icon: const Icon(Icons.logout),
            label: const Text('Sign out'),
          ),
          const Text(
            'Estimates are based on card terms on record and may be out of date. Always confirm with your issuer.',
            textAlign: TextAlign.center,
            style: TextStyle(color: TcColors.muted, fontSize: 12),
          ),
        ],
      ),
    );
  }
}

class PlanScreen extends ConsumerWidget {
  const PlanScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    return Scaffold(
      appBar: AppBar(title: const Text('Plan')),
      body: AsyncBody<Json>(
        provider: subscriptionProvider,
        builder: (context, d) {
          final plan = d['plan'] as Map?;
          final sub = d['subscription'] as Map?;
          final ent = ((d['entitlements'] as Map?) ?? const {}).values
              .cast<Map>();
          return PageBody(
            children: [
              Text(
                plan?['name']?.toString() ?? 'Free',
                style: Theme.of(context).textTheme.headlineSmall,
              ),
              if (sub != null)
                Text(
                  'Status: ${sub['status']}${sub['current_period_end'] != null ? ' · until ${sub['current_period_end'].toString().substring(0, 10)}' : ''}',
                ),
              SectionCard(
                title: 'Included',
                child: Column(
                  children: [
                    for (final e in ent)
                      KeyValue(
                        '${e['label']}',
                        e['enabled'] == true
                            ? (e['limit'] == null
                                  ? 'Unlimited'
                                  : '${e['limit']}')
                            : 'Not included',
                      ),
                  ],
                ),
              ),
              // In-app purchase needs Google Play Billing / StoreKit, which is not integrated. No purchase is offered here.
              const NoticeBox(
                kind: 'info',
                lines: ['Plan changes are not available in the app yet.'],
              ),
            ],
          );
        },
      ),
    );
  }
}

class SessionsScreen extends ConsumerWidget {
  const SessionsScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    return Scaffold(
      appBar: AppBar(title: const Text('Signed-in devices')),
      body: AsyncBody<List<Json>>(
        provider: sessionsProvider,
        builder: (context, list) => PageBody(
          children: [
            for (final s in list)
              Card(
                child: ListTile(
                  leading: const Icon(Icons.phone_android),
                  title: Text('${s['name']}'),
                  subtitle: Text(
                    s['current'] == true
                        ? 'This device'
                        : 'Last used ${s['last_used_at']?.toString().substring(0, 10) ?? 'never'}',
                  ),
                  trailing: s['current'] == true
                      ? null
                      : TextButton(
                          onPressed: () async {
                            await ref
                                .read(apiProvider)
                                .delete('profile/sessions/${s['id']}');
                            ref.invalidate(sessionsProvider);
                          },
                          child: const Text('Sign out'),
                        ),
                ),
              ),
            OutlinedButton(
              onPressed: () =>
                  ref.read(sessionProvider.notifier).logout(everywhere: true),
              child: const Text('Sign out everywhere (including the website)'),
            ),
          ],
        ),
      ),
    );
  }
}

class PrivacyScreen extends ConsumerStatefulWidget {
  const PrivacyScreen({super.key});
  @override
  ConsumerState<PrivacyScreen> createState() => _PrivacyScreenState();
}

class _PrivacyScreenState extends ConsumerState<PrivacyScreen> {
  final _password = TextEditingController();
  final _confirm = TextEditingController();
  String? _message;

  Future<void> _run(Future<Json> Function() call, String ok) async {
    try {
      await call();
      setState(() => _message = ok);
    } catch (e) {
      setState(
        () => _message =
            asApiException(e)?.fieldError('password') ??
            asApiException(e)?.fieldError('confirm') ??
            describeError(e),
      );
    }
  }

  @override
  Widget build(BuildContext context) {
    final api = ref.read(apiProvider);
    return Scaffold(
      appBar: AppBar(title: const Text('Privacy and data')),
      body: PageBody(
        children: [
          if (_message != null) NoticeBox(kind: 'info', lines: [_message!]),
          SectionCard(
            title: 'Download your data',
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                const Text(
                  'We prepare a ZIP file with your data. Download it from the TrivCash website (Settings → Privacy) once it is ready.',
                ),
                const SizedBox(height: 10),
                OutlinedButton(
                  onPressed: () => _run(
                    () => api.post('privacy/exports'),
                    'Export requested. You will get a notification when it is ready.',
                  ),
                  child: const Text('Request export'),
                ),
              ],
            ),
          ),
          SectionCard(
            title: 'Delete account',
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                const Text(
                  'Your account and data are permanently deleted after a grace period, during which you can cancel.',
                ),
                const SizedBox(height: 10),
                TextField(
                  controller: _password,
                  decoration: const InputDecoration(labelText: 'Password'),
                  obscureText: true,
                ),
                const SizedBox(height: 10),
                TextField(
                  controller: _confirm,
                  decoration: const InputDecoration(
                    labelText: 'Type DELETE to confirm',
                  ),
                ),
                const SizedBox(height: 10),
                FilledButton(
                  style: FilledButton.styleFrom(
                    backgroundColor: TcColors.danger,
                  ),
                  onPressed: () => _run(
                    () => api.post('privacy/deletion', {
                      'password': _password.text,
                      'confirm': _confirm.text,
                    }),
                    'Deletion scheduled. You can cancel below or on the website.',
                  ),
                  child: const Text('Delete my account'),
                ),
                TextButton(
                  onPressed: () => _run(
                    () => api.delete('privacy/deletion'),
                    'Deletion cancelled.',
                  ),
                  child: const Text('Cancel a pending deletion'),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }
}

class AssistantScreen extends ConsumerStatefulWidget {
  const AssistantScreen({super.key});
  @override
  ConsumerState<AssistantScreen> createState() => _AssistantScreenState();
}

class _AssistantScreenState extends ConsumerState<AssistantScreen> {
  final _q = TextEditingController();
  Json? _answer;
  String? _error;
  bool _busy = false;

  @override
  Widget build(BuildContext context) {
    final available =
        (ref.watch(statusProvider).value?['features'] as Map?)?['assistant'] ==
        true;
    return Scaffold(
      appBar: AppBar(title: const Text('Rewards assistant')),
      body: !available
          ? const EmptyState(
              icon: Icons.auto_awesome_outlined,
              title: 'Not available yet',
              message: 'The assistant needs an AI provider to be configured by our team.',
            )
          : PageBody(
              children: [
                const NoticeBox(
                  kind: 'info',
                  lines: [
                    'Answers use TrivCash\'s verified card data and can still be wrong. Never type card numbers, CVV, OTP or passwords.',
                  ],
                ),
                TextField(
                  controller: _q,
                  decoration: const InputDecoration(labelText: 'Your question'),
                  maxLines: 3,
                  maxLength: 800,
                ),
                FilledButton(
                  onPressed: _busy
                      ? null
                      : () async {
                          setState(() {
                            _busy = true;
                            _error = null;
                          });
                          try {
                            final res = await ref.read(apiProvider).post(
                              'assistant',
                              {'question': _q.text.trim()},
                            );
                            setState(
                              () => _answer = (res['data'] as Map)
                                  .cast<String, dynamic>(),
                            );
                          } catch (e) {
                            setState(() => _error = describeError(e));
                          } finally {
                            if (mounted) setState(() => _busy = false);
                          }
                        },
                  child: Text(_busy ? 'Thinking…' : 'Ask'),
                ),
                if (_error != null) NoticeBox(kind: 'danger', lines: [_error!]),
                if (_answer != null) ...[
                  SectionCard(
                    title: 'Answer',
                    child: Text('${_answer!['answer'] ?? ''}'),
                  ),
                  NoticeBox(kind: 'info', lines: ['${_answer!['notice']}']),
                  for (final s
                      in ((_answer!['sources'] as List?) ?? const [])
                          .cast<Map>())
                    Text(
                      '• ${s['label']}${s['verified_at'] != null ? ' (verified ${s['verified_at']})' : ''}',
                    ),
                ],
              ],
            ),
    );
  }
}
