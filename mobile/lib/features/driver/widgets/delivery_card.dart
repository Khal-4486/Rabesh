import 'package:flutter/material.dart';

import '../../../l10n/app_localizations.dart';
import '../../../models/order.dart';
import '../../../shared/widgets/widgets.dart';

/// A tappable summary card for one delivery task, showing the order code, its
/// status badge, COD total, and the pickup → drop-off route. Used in both the
/// "available" and "assigned" lists.
class DeliveryCard extends StatelessWidget {
  const DeliveryCard({
    super.key,
    required this.order,
    required this.onTap,
  });

  final Order order;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context);
    final theme = Theme.of(context);
    final scheme = theme.colorScheme;

    return Card(
      child: InkWell(
        onTap: onTap,
        borderRadius: BorderRadius.circular(14),
        child: Padding(
          padding: const EdgeInsets.all(16),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Row(
                children: [
                  Expanded(
                    child: Text(
                      l10n.orderCode(order.code),
                      style: theme.textTheme.titleMedium,
                      overflow: TextOverflow.ellipsis,
                    ),
                  ),
                  const SizedBox(width: 8),
                  StatusBadge(status: order.status),
                ],
              ),
              const SizedBox(height: 12),
              _RouteLeg(
                icon: Icons.storefront_outlined,
                color: scheme.primary,
                label: l10n.partSeller,
                value: order.merchantName ?? '—',
              ),
              Padding(
                padding: const EdgeInsetsDirectional.only(start: 11),
                child: SizedBox(
                  height: 18,
                  child: VerticalDivider(
                    width: 2,
                    thickness: 2,
                    color: scheme.outlineVariant,
                  ),
                ),
              ),
              _RouteLeg(
                icon: Icons.location_on_outlined,
                color: scheme.secondary,
                label: l10n.driverDeliveryAddress,
                value: _dropoff(order),
              ),
              const Divider(height: 24),
              Row(
                children: [
                  Icon(
                    Icons.payments_outlined,
                    size: 18,
                    color: scheme.onSurfaceVariant,
                  ),
                  const SizedBox(width: 6),
                  Text(
                    l10n.checkoutPaymentCod,
                    style: theme.textTheme.bodySmall?.copyWith(
                      color: scheme.onSurfaceVariant,
                    ),
                  ),
                  const Spacer(),
                  PriceText(
                    amount: order.total,
                    style: theme.textTheme.titleMedium?.copyWith(
                      fontWeight: FontWeight.w700,
                      color: scheme.primary,
                    ),
                  ),
                ],
              ),
            ],
          ),
        ),
      ),
    );
  }

  static String _dropoff(Order order) {
    final address = order.deliveryAddress.trim();
    final city = order.deliveryCity.trim();
    if (address.isEmpty) return city.isEmpty ? '—' : city;
    if (city.isEmpty || address.contains(city)) return address;
    return '$address, $city';
  }
}

/// One line of a pickup/drop-off route: a colored dot-icon, a caption, and the
/// place text.
class _RouteLeg extends StatelessWidget {
  const _RouteLeg({
    required this.icon,
    required this.color,
    required this.label,
    required this.value,
  });

  final IconData icon;
  final Color color;
  final String label;
  final String value;

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    return Row(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Container(
          width: 24,
          height: 24,
          decoration: BoxDecoration(
            color: color.withValues(alpha: 0.12),
            shape: BoxShape.circle,
          ),
          alignment: Alignment.center,
          child: Icon(icon, size: 15, color: color),
        ),
        const SizedBox(width: 10),
        Expanded(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(
                label,
                style: theme.textTheme.labelSmall?.copyWith(
                  color: theme.colorScheme.onSurfaceVariant,
                ),
              ),
              const SizedBox(height: 2),
              Text(
                value,
                style: theme.textTheme.bodyMedium,
                maxLines: 2,
                overflow: TextOverflow.ellipsis,
              ),
            ],
          ),
        ),
      ],
    );
  }
}
