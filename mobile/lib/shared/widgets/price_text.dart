import 'package:flutter/material.dart';
import 'package:intl/intl.dart';

import '../../core/constants.dart';
import '../../l10n/app_localizations.dart';

/// Formats and renders a money amount with the app currency (LYD by default).
/// Uses [NumberFormat] so grouping/decimals follow the active locale.
class PriceText extends StatelessWidget {
  const PriceText({
    super.key,
    required this.amount,
    this.currency = AppConstants.currency,
    this.style,
  });

  final double amount;
  final String currency;
  final TextStyle? style;

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context);
    final locale = Localizations.localeOf(context).toString();
    final formatted = NumberFormat.decimalPattern(locale).format(amount);
    return Text(
      l10n.priceWithCurrency(formatted, currency),
      style: style ??
          Theme.of(context).textTheme.titleMedium?.copyWith(
                fontWeight: FontWeight.w700,
              ),
    );
  }
}

/// Formats a money amount to a plain string (no widget), for use in labels.
String formatPrice(BuildContext context, double amount,
    {String currency = AppConstants.currency}) {
  final l10n = AppLocalizations.of(context);
  final locale = Localizations.localeOf(context).toString();
  final formatted = NumberFormat.decimalPattern(locale).format(amount);
  return l10n.priceWithCurrency(formatted, currency);
}
