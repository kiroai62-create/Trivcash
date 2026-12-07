import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';

import '../core/api_exception.dart';
import '../providers.dart';
import '../theme/theme.dart';
import '../widgets/common.dart';

class _AuthFrame extends StatelessWidget {
  const _AuthFrame({
    required this.title,
    required this.subtitle,
    required this.child,
  });
  final String title;
  final String subtitle;
  final Widget child;

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      body: SafeArea(
        child: Center(
          child: SingleChildScrollView(
            padding: const EdgeInsets.all(24),
            child: ConstrainedBox(
              constraints: const BoxConstraints(maxWidth: 440),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  Row(
                    children: [
                      Container(
                        width: 40,
                        height: 40,
                        decoration: BoxDecoration(
                          color: TcColors.ink,
                          borderRadius: BorderRadius.circular(11),
                        ),
                        child: const Icon(
                          Icons.flight_takeoff,
                          color: Color(0xFF3CB39B),
                          size: 22,
                        ),
                      ),
                      const SizedBox(width: 10),
                      Text(
                        'TrivCash',
                        style: Theme.of(context).textTheme.titleLarge
                            ?.copyWith(fontWeight: FontWeight.w700),
                      ),
                    ],
                  ),
                  const SizedBox(height: 28),
                  Text(
                    title,
                    style: Theme.of(context).textTheme.headlineSmall
                        ?.copyWith(fontWeight: FontWeight.w600),
                  ),
                  const SizedBox(height: 6),
                  Text(subtitle, style: const TextStyle(color: TcColors.muted)),
                  const SizedBox(height: 24),
                  child,
                  const SizedBox(height: 24),
                  const Text(
                    'TrivCash never asks for your card number, CVV, OTP, PIN or banking password.',
                    textAlign: TextAlign.center,
                    style: TextStyle(color: TcColors.muted, fontSize: 12),
                  ),
                ],
              ),
            ),
          ),
        ),
      ),
    );
  }
}

class LoginScreen extends ConsumerStatefulWidget {
  const LoginScreen({super.key});
  @override
  ConsumerState<LoginScreen> createState() => _LoginScreenState();
}

class _LoginScreenState extends ConsumerState<LoginScreen> {
  final _form = GlobalKey<FormState>();
  final _email = TextEditingController();
  final _password = TextEditingController();
  final _otp = TextEditingController();
  bool _busy = false;
  bool _needsOtp = false;
  String? _error;

  @override
  void dispose() {
    _email.dispose();
    _password.dispose();
    _otp.dispose();
    super.dispose();
  }

  Future<void> _submit() async {
    if (!_form.currentState!.validate()) return;
    setState(() {
      _busy = true;
      _error = null;
    });
    try {
      await ref
          .read(sessionProvider.notifier)
          .login(
            email: _email.text.trim(),
            password: _password.text,
            otp: _otp.text.trim(),
          );
    } on ApiException catch (e) {
      setState(() {
        if (e.code == 'mfa_required') {
          _needsOtp = true;
          _error = null;
        } else {
          _error = e.fieldError('email') ?? e.fieldError('otp') ?? e.message;
        }
      });
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final expired = ref.watch(sessionProvider).value?.expired ?? false;
    return _AuthFrame(
      title: 'Sign in',
      subtitle: 'Use the same account as trivcash.com.',
      child: Form(
        key: _form,
        child: AutofillGroup(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              if (expired) ...[
                const NoticeBox(
                  kind: 'warning',
                  lines: ['Your session ended. Please sign in again.'],
                ),
                const SizedBox(height: 16),
              ],
              if (_error != null) ...[
                NoticeBox(kind: 'danger', lines: [_error!]),
                const SizedBox(height: 16),
              ],
              TextFormField(
                key: const Key('login-email'),
                controller: _email,
                decoration: const InputDecoration(labelText: 'Email address'),
                keyboardType: TextInputType.emailAddress,
                autofillHints: const [AutofillHints.email],
                textInputAction: TextInputAction.next,
                validator: V.email,
              ),
              const SizedBox(height: 14),
              TextFormField(
                key: const Key('login-password'),
                controller: _password,
                decoration: const InputDecoration(labelText: 'Password'),
                obscureText: true,
                autofillHints: const [AutofillHints.password],
                validator: (v) => V.required(v, 'Password'),
                onFieldSubmitted: (_) => _submit(),
              ),
              if (_needsOtp) ...[
                const SizedBox(height: 14),
                TextFormField(
                  key: const Key('login-otp'),
                  controller: _otp,
                  decoration: const InputDecoration(
                    labelText: 'Authenticator code',
                    helperText: 'Or one of your recovery codes',
                  ),
                  keyboardType: TextInputType.number,
                  autofillHints: const [AutofillHints.oneTimeCode],
                  validator: (v) => V.required(v, 'Code'),
                ),
              ],
              const SizedBox(height: 20),
              FilledButton(
                key: const Key('login-submit'),
                onPressed: _busy ? null : _submit,
                child: _busy
                    ? const SizedBox(
                        width: 20,
                        height: 20,
                        child: CircularProgressIndicator(strokeWidth: 2),
                      )
                    : const Text('Sign in'),
              ),
              TextButton(
                onPressed: () => context.push('/forgot'),
                child: const Text('Forgot password?'),
              ),
              OutlinedButton(
                onPressed: () => context.go('/register'),
                child: const Text('Create a free account'),
              ),
            ],
          ),
        ),
      ),
    );
  }
}

class RegisterScreen extends ConsumerStatefulWidget {
  const RegisterScreen({super.key});
  @override
  ConsumerState<RegisterScreen> createState() => _RegisterScreenState();
}

class _RegisterScreenState extends ConsumerState<RegisterScreen> {
  final _form = GlobalKey<FormState>();
  final _name = TextEditingController();
  final _email = TextEditingController();
  final _password = TextEditingController();
  bool _accept = false;
  bool _busy = false;
  ApiException? _error;

  Future<void> _submit() async {
    if (!_form.currentState!.validate()) return;
    if (!_accept) {
      setState(
        () => _error = ApiException(
          message: 'Please accept the Terms and Privacy Policy.',
        ),
      );
      return;
    }
    setState(() {
      _busy = true;
      _error = null;
    });
    try {
      await ref
          .read(sessionProvider.notifier)
          .register(
            name: _name.text.trim(),
            email: _email.text.trim(),
            password: _password.text,
            acceptTerms: _accept,
          );
    } on ApiException catch (e) {
      setState(() => _error = e);
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    return _AuthFrame(
      title: 'Create your account',
      subtitle: 'Free to start. No card number needed.',
      child: Form(
        key: _form,
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            if (_error != null) ...[
              NoticeBox(
                kind: 'danger',
                lines: [
                  _error!.fieldError('email') ??
                      _error!.fieldError('password') ??
                      _error!.message,
                ],
              ),
              const SizedBox(height: 16),
            ],
            TextFormField(
              controller: _name,
              decoration: const InputDecoration(labelText: 'Your name'),
              validator: (v) => V.required(v, 'Name'),
              autofillHints: const [AutofillHints.name],
            ),
            const SizedBox(height: 14),
            TextFormField(
              controller: _email,
              decoration: const InputDecoration(labelText: 'Email address'),
              keyboardType: TextInputType.emailAddress,
              validator: V.email,
            ),
            const SizedBox(height: 14),
            TextFormField(
              controller: _password,
              decoration: const InputDecoration(
                labelText: 'Password',
                helperText: '10+ characters, upper and lower case, a number',
                helperMaxLines: 2,
              ),
              obscureText: true,
              validator: V.password,
            ),
            const SizedBox(height: 10),
            CheckboxListTile(
              value: _accept,
              onChanged: (v) => setState(() => _accept = v ?? false),
              contentPadding: EdgeInsets.zero,
              controlAffinity: ListTileControlAffinity.leading,
              title: const Text(
                'I agree to the Terms and Conditions and Privacy Policy (available at trivcash.com)',
              ),
            ),
            const SizedBox(height: 12),
            FilledButton(
              onPressed: _busy ? null : _submit,
              child: Text(_busy ? 'Creating account…' : 'Create account'),
            ),
            TextButton(
              onPressed: () => context.go('/login'),
              child: const Text('I already have an account'),
            ),
          ],
        ),
      ),
    );
  }
}

class ForgotPasswordScreen extends ConsumerStatefulWidget {
  const ForgotPasswordScreen({super.key});
  @override
  ConsumerState<ForgotPasswordScreen> createState() =>
      _ForgotPasswordScreenState();
}

class _ForgotPasswordScreenState extends ConsumerState<ForgotPasswordScreen> {
  final _email = TextEditingController();
  String? _message;
  bool _busy = false;

  @override
  Widget build(BuildContext context) {
    return _AuthFrame(
      title: 'Reset your password',
      subtitle: 'We will email you a reset link.',
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          if (_message != null) ...[
            NoticeBox(kind: 'success', lines: [_message!]),
            const SizedBox(height: 16),
          ],
          TextField(
            controller: _email,
            decoration: const InputDecoration(labelText: 'Email address'),
            keyboardType: TextInputType.emailAddress,
          ),
          const SizedBox(height: 16),
          FilledButton(
            onPressed: _busy
                ? null
                : () async {
                    setState(() => _busy = true);
                    try {
                      final res = await ref.read(apiProvider).post(
                        'auth/forgot-password',
                        {'email': _email.text.trim()},
                      );
                      setState(
                        () => _message = (res['data'] as Map)['message']
                            ?.toString(),
                      );
                    } catch (e) {
                      setState(() => _message = describeError(e));
                    } finally {
                      if (mounted) setState(() => _busy = false);
                    }
                  },
            child: const Text('Send reset link'),
          ),
          TextButton(
            onPressed: () => context.go('/login'),
            child: const Text('Back to sign in'),
          ),
        ],
      ),
    );
  }
}

class VerifyEmailScreen extends ConsumerWidget {
  const VerifyEmailScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final user = ref.watch(sessionProvider).value?.user;
    return _AuthFrame(
      title: 'Verify your email',
      subtitle:
          'We sent a link to ${user?.email ?? 'your email address'}. Open it, then come back here.',
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          FilledButton(
            onPressed: () async {
              await ref.read(sessionProvider.notifier).refreshUser();
              if (context.mounted &&
                  !(ref.read(sessionProvider).value?.user?.emailVerified ??
                      false)) {
                showSnack(context, 'Not verified yet. Check your inbox.');
              }
            },
            child: const Text("I've verified my email"),
          ),
          OutlinedButton(
            onPressed: () async {
              try {
                await ref.read(apiProvider).post('auth/email/resend');
                if (context.mounted) {
                  showSnack(context, 'Verification email sent.');
                }
              } catch (e) {
                if (context.mounted) showSnack(context, describeError(e));
              }
            },
            child: const Text('Resend email'),
          ),
          TextButton(
            onPressed: () => ref.read(sessionProvider.notifier).logout(),
            child: const Text('Sign out'),
          ),
        ],
      ),
    );
  }
}
