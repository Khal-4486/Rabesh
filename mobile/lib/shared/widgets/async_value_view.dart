import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import 'error_view.dart';
import 'loading_view.dart';

/// Renders an [AsyncValue] with the standard loading / error / data states,
/// wiring [ErrorView.onRetry] to [onRetry] when provided. Keeps feature screens
/// free of repetitive `.when(...)` boilerplate.
class AsyncValueView<T> extends StatelessWidget {
  const AsyncValueView({
    super.key,
    required this.value,
    required this.data,
    this.onRetry,
    this.loading,
    this.loadingMessage,
  });

  final AsyncValue<T> value;
  final Widget Function(T data) data;
  final VoidCallback? onRetry;
  final Widget? loading;
  final String? loadingMessage;

  @override
  Widget build(BuildContext context) {
    return value.when(
      data: data,
      loading: () => loading ?? LoadingView(message: loadingMessage),
      error: (error, _) => ErrorView(error: error, onRetry: onRetry),
    );
  }
}
