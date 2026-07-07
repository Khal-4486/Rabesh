import 'package:flutter/material.dart';

import 'loading_view.dart';

/// A full-width primary action button that shows an inline spinner while
/// [loading] and disables itself so the action can't be double-fired.
class PrimaryButton extends StatelessWidget {
  const PrimaryButton({
    super.key,
    required this.label,
    required this.onPressed,
    this.loading = false,
    this.icon,
  });

  final String label;
  final VoidCallback? onPressed;
  final bool loading;
  final IconData? icon;

  @override
  Widget build(BuildContext context) {
    final child = loading
        ? const InlineSpinner()
        : (icon == null
            ? Text(label)
            : Row(
                mainAxisSize: MainAxisSize.min,
                children: [
                  Icon(icon, size: 20),
                  const SizedBox(width: 8),
                  Text(label),
                ],
              ));

    return ElevatedButton(
      onPressed: loading ? null : onPressed,
      child: child,
    );
  }
}
