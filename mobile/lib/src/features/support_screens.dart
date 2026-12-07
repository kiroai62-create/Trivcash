import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';

import '../core/api_exception.dart';
import '../models/models.dart';
import '../providers.dart';
import '../theme/theme.dart';
import '../widgets/common.dart';
import 'shell.dart';

const ticketCategories = [
  'account',
  'cards',
  'rewards',
  'travel',
  'billing',
  'payment',
  'privacy',
  'other',
];

class SupportScreen extends ConsumerWidget {
  const SupportScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    return Scaffold(
      appBar: AppBar(title: const Text('Support')),
      floatingActionButton: FloatingActionButton.extended(
        onPressed: () => context.push('/more/support/new'),
        icon: const Icon(Icons.add),
        label: const Text('New ticket'),
      ),
      body: AsyncBody<List<SupportTicket>>(
        provider: ticketsProvider,
        builder: (context, tickets) => PageBody(
          onRefresh: () async => ref.invalidate(ticketsProvider),
          children: [
            const NoticeBox(
              kind: 'warning',
              lines: [
                'Never share your card number, CVV, OTP or passwords in a ticket.',
              ],
            ),
            if (tickets.isEmpty) const Text('No tickets yet.'),
            for (final t in tickets)
              Card(
                child: ListTile(
                  title: Text(t.subject),
                  subtitle: Text(
                    '${t.reference} · ${t.category} · ${t.status.replaceAll('_', ' ')}',
                  ),
                  trailing: const Icon(Icons.chevron_right),
                  onTap: () => context.push('/more/support/${t.reference}'),
                ),
              ),
          ],
        ),
      ),
    );
  }
}

class NewTicketScreen extends ConsumerStatefulWidget {
  const NewTicketScreen({super.key});
  @override
  ConsumerState<NewTicketScreen> createState() => _NewTicketScreenState();
}

class _NewTicketScreenState extends ConsumerState<NewTicketScreen> {
  final _form = GlobalKey<FormState>();
  final _subject = TextEditingController();
  final _body = TextEditingController();
  String _category = 'other';
  bool _busy = false;
  String? _error;

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: const Text('New ticket')),
      body: Form(
        key: _form,
        child: PageBody(
          children: [
            DropdownButtonFormField<String>(
              initialValue: _category,
              decoration: const InputDecoration(labelText: 'Category'),
              items: [
                for (final c in ticketCategories)
                  DropdownMenuItem(
                    value: c,
                    child: Text(c[0].toUpperCase() + c.substring(1)),
                  ),
              ],
              onChanged: (v) => setState(() => _category = v ?? 'other'),
            ),
            if (_category == 'payment' || _category == 'billing')
              const NoticeBox(
                kind: 'info',
                lines: ['Payment and billing tickets are prioritised.'],
              ),
            TextFormField(
              controller: _subject,
              decoration: const InputDecoration(labelText: 'Subject'),
              validator: (v) =>
                  (v ?? '').trim().length < 4 ? 'At least 4 characters' : null,
            ),
            TextFormField(
              controller: _body,
              decoration: const InputDecoration(
                labelText: 'Describe the issue',
                alignLabelWithHint: true,
              ),
              maxLines: 6,
              validator: (v) => (v ?? '').trim().length < 10
                  ? 'At least 10 characters'
                  : null,
            ),
            if (_error != null) NoticeBox(kind: 'danger', lines: [_error!]),
            FilledButton(
              onPressed: _busy
                  ? null
                  : () async {
                      if (!_form.currentState!.validate()) return;
                      setState(() {
                        _busy = true;
                        _error = null;
                      });
                      try {
                        final res = await ref.read(apiProvider).post(
                          'support/tickets',
                          {
                            'category': _category,
                            'subject': _subject.text.trim(),
                            'body': _body.text.trim(),
                          },
                        );
                        ref.invalidate(ticketsProvider);
                        if (context.mounted) {
                          showSnack(
                            context,
                            '${(res['meta'] as Map?)?['response_time'] ?? 'Ticket created.'}',
                          );
                          context.pop();
                        }
                      } catch (e) {
                        final api = asApiException(e);
                        setState(
                          () => _error =
                              api?.fieldError('body') ??
                              api?.fieldError('subject') ??
                              describeError(e),
                        );
                      } finally {
                        if (mounted) setState(() => _busy = false);
                      }
                    },
              child: const Text('Submit ticket'),
            ),
          ],
        ),
      ),
    );
  }
}

class TicketScreen extends ConsumerStatefulWidget {
  const TicketScreen({super.key, required this.reference});
  final String reference;
  @override
  ConsumerState<TicketScreen> createState() => _TicketScreenState();
}

class _TicketScreenState extends ConsumerState<TicketScreen> {
  final _reply = TextEditingController();

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: Text(widget.reference)),
      body: AsyncBody<SupportTicket>(
        provider: ticketProvider(widget.reference),
        builder: (context, t) => PageBody(
          children: [
            Text(t.subject, style: Theme.of(context).textTheme.titleLarge),
            for (final m in t.messages)
              Card(
                color: m.fromSupport ? TcColors.brandLight : null,
                child: Padding(
                  padding: const EdgeInsets.all(14),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        m.fromSupport ? 'TrivCash support' : 'You',
                        style: const TextStyle(
                          fontWeight: FontWeight.w600,
                          fontSize: 12,
                        ),
                      ),
                      const SizedBox(height: 4),
                      Text(m.body),
                    ],
                  ),
                ),
              ),
            if (t.status != 'closed') ...[
              TextField(
                controller: _reply,
                decoration: const InputDecoration(labelText: 'Reply'),
                maxLines: 4,
              ),
              FilledButton(
                onPressed: () async {
                  if (_reply.text.trim().length < 2) return;
                  try {
                    await ref.read(apiProvider).post(
                      'support/tickets/${widget.reference}/replies',
                      {'body': _reply.text.trim()},
                    );
                    _reply.clear();
                    ref.invalidate(ticketProvider(widget.reference));
                  } catch (e) {
                    if (context.mounted) {
                      showSnack(
                        context,
                        asApiException(e)?.fieldError('body') ??
                            describeError(e),
                      );
                    }
                  }
                },
                child: const Text('Send reply'),
              ),
            ],
          ],
        ),
      ),
    );
  }
}
