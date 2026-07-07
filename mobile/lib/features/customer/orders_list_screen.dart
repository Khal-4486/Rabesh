import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:intl/intl.dart';

import '../../core/router.dart';
import '../../l10n/app_localizations.dart';
import '../../models/order.dart';
import '../../shared/widgets/widgets.dart';
import 'customer_providers.dart';

/// The customer's order history (UC-09 / FR-9.*). Each card shows the order
/// code, status, item count and total, and opens the tracking screen on tap.
class OrdersListScreen extends ConsumerWidget {
  const OrdersListScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final l10n = AppLocalizations.of(context);
    final orders = ref.watch(ordersProvider);

    return Scaffold(
      appBar: AppBar(title: Text(l10n.ordersTitle)),
      body: AsyncValueView<List<Order>>(
        value: orders,
        onRetry: () => ref.invalidate(ordersProvider),
        data: (orders) {
          if (orders.isEmpty) {
            return EmptyView(
              icon: Icons.receipt_long_outlined,
              title: l10n.ordersEmpty,
              actionLabel: l10n.homeBrowseCatalog,
              onAction: () => context.goNamed(AppRoute.catalog.name),
            );
          }
          return RefreshIndicator(
            onRefresh: () async {
              ref.invalidate(ordersProvider);
              await ref.read(ordersProvider.future);
            },
            child: ListView.separated(
              padding: const EdgeInsets.all(16),
              itemCount: orders.length,
              separatorBuilder: (_, __) => const SizedBox(height: 12),
              itemBuilder: (context, i) => _OrderCard(order: orders[i]),
            ),
          );
        },
      ),
    );
  }
}

class _OrderCard extends StatelessWidget {
  const _OrderCard({required this.order});

  final Order order;

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context);
    final scheme = Theme.of(context).colorScheme;
    final locale = Localizations.localeOf(context).toString();
    final placed = order.placedAt;

    return Card(
      child: InkWell(
        onTap: () => context.pushNamed(
          AppRoute.orderTracking.name,
          pathParameters: {'orderId': order.id.toString()},
        ),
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
                      style: Theme.of(context).textTheme.titleSmall?.copyWith(
                            fontWeight: FontWeight.w700,
                          ),
                    ),
                  ),
                  StatusBadge(status: order.status),
                ],
              ),
              const SizedBox(height: 8),
              if (placed != null)
                Text(
                  l10n.orderPlacedOn(
                    DateFormat.yMMMd(locale).add_jm().format(placed.toLocal()),
                  ),
                  style: Theme.of(context).textTheme.bodySmall?.copyWith(
                        color: scheme.onSurfaceVariant,
                      ),
                ),
              const SizedBox(height: 12),
              Row(
                children: [
                  Icon(Icons.inventory_2_outlined,
                      size: 16, color: scheme.onSurfaceVariant),
                  const SizedBox(width: 4),
                  Text(
                    '${order.itemCount} ${l10n.orderItems}',
                    style: Theme.of(context).textTheme.bodyMedium?.copyWith(
                          color: scheme.onSurfaceVariant,
                        ),
                  ),
                  const Spacer(),
                  PriceText(
                    amount: order.total,
                    style: Theme.of(context).textTheme.titleMedium?.copyWith(
                          fontWeight: FontWeight.w800,
                          color: scheme.primary,
                        ),
                  ),
                ],
              ),
              const SizedBox(height: 8),
              Align(
                alignment: AlignmentDirectional.centerEnd,
                child: TextButton.icon(
                  onPressed: () => context.pushNamed(
                    AppRoute.orderTracking.name,
                    pathParameters: {'orderId': order.id.toString()},
                  ),
                  icon: const Icon(Icons.local_shipping_outlined, size: 18),
                  label: Text(l10n.orderTrack),
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}
