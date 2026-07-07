import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../core/router.dart';
import '../../l10n/app_localizations.dart';
import '../../models/order.dart';
import '../../providers.dart';
import '../../shared/widgets/widgets.dart';
import 'driver_providers.dart';
import 'widgets/delivery_card.dart';

/// The driver's task board (UC-15 / FR-15.1). Two sections:
///  * **Available** — unclaimed tasks the driver may accept.
///  * **Assigned to me** — tasks this driver already claimed, in progress.
///
/// Pull-to-refresh (and the app-bar refresh action) re-fetches the queue.
class DeliveriesListScreen extends ConsumerWidget {
  const DeliveriesListScreen({super.key});

  Future<void> _refresh(WidgetRef ref) async {
    ref.invalidate(driverDeliveriesProvider);
    await ref.read(driverDeliveriesProvider.future);
  }

  void _openDetail(BuildContext context, Order order) {
    context.pushNamed(
      AppRoute.deliveryDetail.name,
      pathParameters: {'orderId': order.id.toString()},
    );
  }

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final l10n = AppLocalizations.of(context);
    final deliveries = ref.watch(driverDeliveriesProvider);
    final driverId = ref.watch(currentUserProvider)?.id;

    return Scaffold(
      appBar: AppBar(
        title: Text(l10n.driverDeliveriesTitle),
        actions: [
          IconButton(
            tooltip: l10n.commonRetry,
            icon: const Icon(Icons.refresh_rounded),
            onPressed: () => _refresh(ref),
          ),
        ],
      ),
      body: RefreshIndicator(
        onRefresh: () => _refresh(ref),
        child: AsyncValueView<List<Order>>(
          value: deliveries,
          onRetry: () => ref.invalidate(driverDeliveriesProvider),
          data: (orders) {
            final buckets = DeliveryBuckets.split(orders, driverId);
            if (buckets.isEmpty) {
              // Keep the list scrollable so pull-to-refresh still works.
              return ListView(
                physics: const AlwaysScrollableScrollPhysics(),
                children: [
                  SizedBox(
                    height: MediaQuery.sizeOf(context).height * 0.7,
                    child: EmptyView(
                      icon: Icons.local_shipping_outlined,
                      title: l10n.driverNoDeliveries,
                    ),
                  ),
                ],
              );
            }

            return ListView(
              physics: const AlwaysScrollableScrollPhysics(),
              padding: const EdgeInsets.fromLTRB(16, 12, 16, 24),
              children: [
                if (buckets.assigned.isNotEmpty) ...[
                  _SectionHeader(
                    title: l10n.driverAssigned,
                    count: buckets.assigned.length,
                  ),
                  const SizedBox(height: 8),
                  for (final order in buckets.assigned) ...[
                    DeliveryCard(
                      order: order,
                      onTap: () => _openDetail(context, order),
                    ),
                    const SizedBox(height: 12),
                  ],
                  const SizedBox(height: 8),
                ],
                if (buckets.available.isNotEmpty) ...[
                  _SectionHeader(
                    title: l10n.driverAvailable,
                    count: buckets.available.length,
                  ),
                  const SizedBox(height: 8),
                  for (final order in buckets.available) ...[
                    DeliveryCard(
                      order: order,
                      onTap: () => _openDetail(context, order),
                    ),
                    const SizedBox(height: 12),
                  ],
                ],
              ],
            );
          },
        ),
      ),
    );
  }
}

/// A section title with a count pill.
class _SectionHeader extends StatelessWidget {
  const _SectionHeader({required this.title, required this.count});

  final String title;
  final int count;

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final scheme = theme.colorScheme;
    return Row(
      children: [
        Text(
          title,
          style: theme.textTheme.titleMedium?.copyWith(
            fontWeight: FontWeight.w700,
          ),
        ),
        const SizedBox(width: 8),
        Container(
          padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 2),
          decoration: BoxDecoration(
            color: scheme.primaryContainer,
            borderRadius: BorderRadius.circular(999),
          ),
          child: Text(
            '$count',
            style: theme.textTheme.labelSmall?.copyWith(
              color: scheme.onPrimaryContainer,
              fontWeight: FontWeight.w700,
            ),
          ),
        ),
      ],
    );
  }
}
