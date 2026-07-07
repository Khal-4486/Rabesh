import 'package:flutter/material.dart';

import '../../../core/constants.dart';
import '../../../core/theme.dart';
import '../../../l10n/app_localizations.dart';

/// A localized, color-coded status pill for a `part_requests.status` value
/// (open / fulfilled / expired / closed). The part-request status strings are
/// not in the l10n surface, so labels are resolved by locale here.
class RequestStatusChip extends StatelessWidget {
  const RequestStatusChip({super.key, required this.status});

  final String status;

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context);
    final color = _color(context);
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
      decoration: BoxDecoration(
        color: color.withValues(alpha: 0.12),
        borderRadius: BorderRadius.circular(999),
        border: Border.all(color: color.withValues(alpha: 0.4)),
      ),
      child: Text(
        _label(l10n),
        style: Theme.of(context).textTheme.labelSmall?.copyWith(
              color: color,
              fontWeight: FontWeight.w700,
            ),
      ),
    );
  }

  Color _color(BuildContext context) {
    final scheme = Theme.of(context).colorScheme;
    switch (status) {
      case PartRequestStatuses.open:
        return scheme.primary;
      case PartRequestStatuses.fulfilled:
        return AppTheme.success;
      case PartRequestStatuses.expired:
      case PartRequestStatuses.closed:
        return scheme.onSurfaceVariant;
      default:
        return scheme.onSurfaceVariant;
    }
  }

  String _label(AppLocalizations l10n) {
    switch (status) {
      case PartRequestStatuses.open:
        return l10n.isRtl ? 'مفتوح' : 'Open';
      case PartRequestStatuses.fulfilled:
        return l10n.statusCompleted;
      case PartRequestStatuses.expired:
        return l10n.isRtl ? 'منتهي' : 'Expired';
      case PartRequestStatuses.closed:
        return l10n.isRtl ? 'مغلق' : 'Closed';
      default:
        return status;
    }
  }
}
