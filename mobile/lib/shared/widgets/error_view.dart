import 'package:flutter/material.dart';

import '../../core/api_client.dart';
import '../../l10n/app_localizations.dart';

/// A friendly full-section error state with an optional retry action.
///
/// Pass an [ApiException] (or any error) as [error]; the view derives a sensible
/// message and icon. Provide [onRetry] to show a retry button.
class ErrorView extends StatelessWidget {
  const ErrorView({
    super.key,
    this.error,
    this.message,
    this.onRetry,
  });

  final Object? error;
  final String? message;
  final VoidCallback? onRetry;

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context);
    final scheme = Theme.of(context).colorScheme;

    final resolved = message ?? _messageFor(error, l10n);
    final isNetwork =
        error is ApiException && (error as ApiException).isNetwork;

    return Center(
      child: Padding(
        padding: const EdgeInsets.all(24),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            Icon(
              isNetwork ? Icons.wifi_off_rounded : Icons.error_outline_rounded,
              size: 56,
              color: scheme.error,
            ),
            const SizedBox(height: 16),
            Text(
              resolved,
              textAlign: TextAlign.center,
              style: Theme.of(context).textTheme.bodyLarge,
            ),
            if (onRetry != null) ...[
              const SizedBox(height: 20),
              OutlinedButton.icon(
                onPressed: onRetry,
                icon: const Icon(Icons.refresh_rounded),
                label: Text(l10n.commonRetry),
              ),
            ],
          ],
        ),
      ),
    );
  }

  static String _messageFor(Object? error, AppLocalizations l10n) {
    if (error is ApiException) {
      if (error.isNetwork) return l10n.commonNoConnection;
      return error.message;
    }
    return l10n.commonSomethingWentWrong;
  }
}
