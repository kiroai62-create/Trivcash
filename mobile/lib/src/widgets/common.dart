import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_riverpod/misc.dart';
import 'package:material_ui/material_ui.dart';

import '../core/api_exception.dart';
import '../theme/theme.dart';

/// Status badge: always icon + text, never colour alone.
class StatusBadge extends StatelessWidget {
  const StatusBadge(this.kind, this.label, {super.key});
  final String kind;
  final String label;

  @override
  Widget build(BuildContext context) {
    final (Color fg, Color bg, IconData icon) = switch (kind) {
      'verified' || 'connected' => (
        TcColors.verified,
        TcColors.verifiedBg,
        Icons.verified_outlined,
      ),
      'estimate' || 'estimated' => (
        TcColors.estimate,
        TcColors.estimateBg,
        Icons.calculate_outlined,
      ),
      'stale' ||
      'partial' ||
      'warning' => (TcColors.stale, TcColors.staleBg, Icons.schedule),
      'manual' => (TcColors.manual, TcColors.manualBg, Icons.edit_outlined),
      'danger' => (TcColors.danger, TcColors.dangerBg, Icons.error_outline),
      'demo' => (
        const Color(0xFF86198F),
        const Color(0xFFFDF4FF),
        Icons.flag_outlined,
      ),
      'sponsored' => (
        const Color(0xFF9A5C07),
        const Color(0xFFFDF1D6),
        Icons.sell_outlined,
      ),
      _ => (TcColors.muted, const Color(0xFFF1F4F7), Icons.info_outline),
    };
    return Semantics(
      label: label,
      excludeSemantics: true,
      child: Container(
        padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
        decoration: BoxDecoration(
          color: bg,
          borderRadius: BorderRadius.circular(999),
          border: Border.all(color: fg.withValues(alpha: 0.25)),
        ),
        child: Row(
          mainAxisSize: MainAxisSize.min,
          children: [
            Icon(icon, size: 14, color: fg),
            const SizedBox(width: 4),
            Flexible(
              child: Text(
                label,
                style: TextStyle(
                  color: fg,
                  fontSize: 12,
                  fontWeight: FontWeight.w500,
                ),
                overflow: TextOverflow.ellipsis,
              ),
            ),
          ],
        ),
      ),
    );
  }
}

/// Badge for a loyalty balance according to its freshness.
StatusBadge balanceBadge(String freshness) => switch (freshness) {
  'connected' => const StatusBadge('connected', 'Connected source'),
  'estimated' => const StatusBadge('estimate', 'Estimated'),
  'stale' => const StatusBadge('stale', 'Stale'),
  'unavailable' => const StatusBadge('neutral', 'No balance'),
  _ => const StatusBadge('manual', 'Entered by you'),
};

class NoticeBox extends StatelessWidget {
  const NoticeBox({
    super.key,
    required this.kind,
    this.title,
    required this.lines,
  });
  final String kind;
  final String? title;
  final List<String> lines;

  @override
  Widget build(BuildContext context) {
    final (Color fg, Color bg, IconData icon) = switch (kind) {
      'warning' => (
        TcColors.stale,
        TcColors.staleBg,
        Icons.warning_amber_rounded,
      ),
      'danger' => (TcColors.danger, TcColors.dangerBg, Icons.error_outline),
      'success' => (
        TcColors.verified,
        TcColors.verifiedBg,
        Icons.check_circle_outline,
      ),
      _ => (TcColors.estimate, TcColors.estimateBg, Icons.info_outline),
    };
    return Container(
      width: double.infinity,
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(
        color: bg,
        borderRadius: BorderRadius.circular(12),
        border: Border.all(color: fg.withValues(alpha: 0.25)),
      ),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Icon(icon, color: fg, size: 20),
          const SizedBox(width: 10),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                if (title != null)
                  Text(
                    title!,
                    style: TextStyle(color: fg, fontWeight: FontWeight.w600),
                  ),
                for (final l in lines)
                  Padding(
                    padding: const EdgeInsets.only(top: 2),
                    child: Text(l, style: TextStyle(color: fg)),
                  ),
              ],
            ),
          ),
        ],
      ),
    );
  }
}

class EmptyState extends StatelessWidget {
  const EmptyState({
    super.key,
    required this.icon,
    required this.title,
    required this.message,
    this.action,
    this.actionLabel,
  });
  final IconData icon;
  final String title;
  final String message;
  final VoidCallback? action;
  final String? actionLabel;

  @override
  Widget build(BuildContext context) {
    return Center(
      child: Padding(
        padding: const EdgeInsets.all(32),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            CircleAvatar(
              radius: 28,
              backgroundColor: TcColors.brandLight,
              child: Icon(icon, color: TcColors.brand),
            ),
            const SizedBox(height: 16),
            Text(
              title,
              style: Theme.of(context).textTheme.titleMedium,
              textAlign: TextAlign.center,
            ),
            const SizedBox(height: 6),
            Text(
              message,
              textAlign: TextAlign.center,
              style: const TextStyle(color: TcColors.muted),
            ),
            if (action != null) ...[
              const SizedBox(height: 16),
              FilledButton.icon(
                onPressed: action,
                icon: const Icon(Icons.add),
                label: Text(actionLabel ?? 'Add'),
              ),
            ],
          ],
        ),
      ),
    );
  }
}

class ErrorRetry extends StatelessWidget {
  const ErrorRetry({super.key, required this.error, required this.onRetry});
  final Object error;
  final VoidCallback onRetry;

  @override
  Widget build(BuildContext context) {
    final api = asApiException(error);
    return Center(
      child: Padding(
        padding: const EdgeInsets.all(32),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            Icon(
              api?.isNetwork == true ? Icons.wifi_off : Icons.error_outline,
              size: 40,
              color: TcColors.muted,
            ),
            const SizedBox(height: 12),
            Text(describeError(error), textAlign: TextAlign.center),
            const SizedBox(height: 16),
            OutlinedButton.icon(
              onPressed: onRetry,
              icon: const Icon(Icons.refresh),
              label: const Text('Try again'),
            ),
          ],
        ),
      ),
    );
  }
}

/// Standard loading / error / data handling for a provider-backed screen.
class AsyncBody<T> extends ConsumerWidget {
  const AsyncBody({super.key, required this.provider, required this.builder});
  final ProviderListenable<AsyncValue<T>> provider;
  final Widget Function(BuildContext context, T data) builder;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final value = ref.watch(provider);
    return value.when(
      data: (d) => builder(context, d),
      loading: () => const Center(
        child: CircularProgressIndicator(semanticsLabel: 'Loading'),
      ),
      error: (e, _) => ErrorRetry(
        error: e,
        onRetry: () => ref.invalidate(provider as dynamic),
      ),
    );
  }
}

class SectionCard extends StatelessWidget {
  const SectionCard({
    super.key,
    required this.child,
    this.title,
    this.trailing,
  });
  final Widget child;
  final String? title;
  final Widget? trailing;

  @override
  Widget build(BuildContext context) {
    return Card(
      child: Padding(
        padding: const EdgeInsets.all(16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            if (title != null)
              Padding(
                padding: const EdgeInsets.only(bottom: 10),
                child: Row(
                  children: [
                    Expanded(
                      child: Text(
                        title!,
                        style: Theme.of(context).textTheme.titleMedium,
                      ),
                    ),
                    ?trailing,
                  ],
                ),
              ),
            child,
          ],
        ),
      ),
    );
  }
}

class KeyValue extends StatelessWidget {
  const KeyValue(this.label, this.value, {super.key, this.bold = false});
  final String label;
  final String value;
  final bool bold;

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 6),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Expanded(
            child: Text(
              label,
              style: TextStyle(
                fontWeight: bold ? FontWeight.w600 : FontWeight.normal,
              ),
            ),
          ),
          const SizedBox(width: 12),
          Flexible(
            child: Text(
              value,
              textAlign: TextAlign.end,
              style: TextStyle(
                fontWeight: bold ? FontWeight.w600 : FontWeight.w500,
              ),
            ),
          ),
        ],
      ),
    );
  }
}

void showSnack(BuildContext context, String message) {
  ScaffoldMessenger.of(context)
    ..hideCurrentSnackBar()
    ..showSnackBar(
      SnackBar(content: Text(message), behavior: SnackBarBehavior.floating),
    );
}

/// Form field validators.
class V {
  static String? required(String? v, [String label = 'This field']) =>
      (v == null || v.trim().isEmpty) ? '$label is required' : null;
  static String? email(String? v) =>
      (v == null || !RegExp(r'^[^@\s]+@[^@\s]+\.[^@\s]+$').hasMatch(v.trim()))
      ? 'Enter a valid email address'
      : null;
  static String? password(String? v) {
    if (v == null || v.length < 10) return 'Use at least 10 characters';
    if (!RegExp(r'[a-z]').hasMatch(v) ||
        !RegExp(r'[A-Z]').hasMatch(v) ||
        !RegExp(r'\d').hasMatch(v)) {
      return 'Use upper and lower case letters and a number';
    }
    return null;
  }

  static String? noCardNumber(String? v) =>
      (v != null && RegExp(r'\d{6,}').hasMatch(v.replaceAll(' ', '')))
      ? 'Do not enter card numbers'
      : null;
}
