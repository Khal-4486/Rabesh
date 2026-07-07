import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:intl/intl.dart';

import '../../core/api_client.dart';
import '../../core/constants.dart';
import '../../core/router.dart';
import '../../l10n/app_localizations.dart';
import '../../models/order.dart';
import '../../models/order_status_event.dart';
import '../../providers.dart';
import '../../shared/widgets/widgets.dart';
import 'driver_providers.dart';

/// The working screen for a single delivery (UC-15 / FR-15.2/15.4). From here a
/// driver:
///  * **accepts** an available task (`POST /driver/deliveries/{order}/accept`),
///  * **advances** it through picked-up → out-for-delivery → delivered
///    (`PATCH /driver/deliveries/{order}/status`), confirming COD collection on
///    delivery, and
///  * **navigates** to the drop-off ([NavigationMapScreen]).
class DeliveryDetailScreen extends ConsumerStatefulWidget {
  const DeliveryDetailScreen({super.key, required this.orderId});

  final int orderId;

  @override
  ConsumerState<DeliveryDetailScreen> createState() =>
      _DeliveryDetailScreenState();
}

class _DeliveryDetailScreenState extends ConsumerState<DeliveryDetailScreen> {
  bool _busy = false;

  Future<void> _refresh() async {
    ref.invalidate(driverDeliveryProvider(widget.orderId));
    await ref.read(driverDeliveryProvider(widget.orderId).future);
  }

  /// Claims an available task, then refreshes both this screen and the list.
  Future<void> _accept() async {
    final l10n = AppLocalizations.of(context);
    setState(() => _busy = true);
    try {
      await ref.read(deliveryServiceProvider).accept(widget.orderId);
      _invalidateAll();
      if (!mounted) return;
      _toast(l10n.driverTaskAccepted);
    } on ApiException catch (e) {
      if (!mounted) return;
      _toast(e.message, error: true);
    } catch (_) {
      if (!mounted) return;
      _toast(l10n.commonSomethingWentWrong, error: true);
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  /// Advances the delivery by one step. When the step delivers the order, the
  /// caller supplies [codCollected] so the cash-on-delivery is recorded.
  Future<void> _advance(DeliveryStep step, {bool? codCollected}) async {
    final l10n = AppLocalizations.of(context);
    setState(() => _busy = true);
    try {
      await ref.read(deliveryServiceProvider).updateStatus(
            orderId: widget.orderId,
            action: step.action,
            codCollected: codCollected,
          );
      _invalidateAll();
      if (!mounted) return;
      _toast(l10n.driverStatusUpdated);
    } on ApiException catch (e) {
      if (!mounted) return;
      _toast(e.message, error: true);
    } catch (_) {
      if (!mounted) return;
      _toast(l10n.commonSomethingWentWrong, error: true);
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  /// Delivery is the terminal driver action — confirm COD collection first.
  Future<void> _confirmDelivery(Order order, DeliveryStep step) async {
    final collected = await _showCodDialog(order);
    if (collected == null) return; // cancelled
    await _advance(step, codCollected: collected);
  }

  Future<bool?> _showCodDialog(Order order) {
    final l10n = AppLocalizations.of(context);
    return showDialog<bool>(
      context: context,
      builder: (context) {
        return AlertDialog(
          title: Text(l10n.driverMarkDelivered),
          content: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(l10n.checkoutPaymentCod),
              const SizedBox(height: 12),
              Row(
                children: [
                  Text(
                    l10n.cartTotal,
                    style: Theme.of(context).textTheme.bodyMedium,
                  ),
                  const Spacer(),
                  PriceText(amount: order.total),
                ],
              ),
              const SizedBox(height: 16),
              Text(
                l10n.driverCodCollected,
                style: Theme.of(context).textTheme.bodyMedium,
              ),
            ],
          ),
          actions: [
            TextButton(
              onPressed: () => Navigator.of(context).pop(),
              child: Text(l10n.commonCancel),
            ),
            TextButton(
              onPressed: () => Navigator.of(context).pop(false),
              child: Text(l10n.commonNo),
            ),
            FilledButton(
              onPressed: () => Navigator.of(context).pop(true),
              child: Text(l10n.commonYes),
            ),
          ],
        );
      },
    );
  }

  void _openNavigation() {
    context.pushNamed(
      AppRoute.navigationMap.name,
      pathParameters: {'orderId': widget.orderId.toString()},
    );
  }

  void _invalidateAll() {
    ref.invalidate(driverDeliveryProvider(widget.orderId));
    ref.invalidate(driverDeliveriesProvider);
  }

  void _toast(String message, {bool error = false}) {
    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(
        content: Text(message),
        backgroundColor:
            error ? Theme.of(context).colorScheme.error : null,
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context);
    final delivery = ref.watch(driverDeliveryProvider(widget.orderId));
    final driverId = ref.watch(currentUserProvider)?.id;

    return Scaffold(
      appBar: AppBar(
        title: delivery.maybeWhen(
          data: (order) => Text(l10n.orderCode(order.code)),
          orElse: () => Text(l10n.driverDeliveriesTitle),
        ),
      ),
      body: AsyncValueView<Order>(
        value: delivery,
        onRetry: () => ref.invalidate(driverDeliveryProvider(widget.orderId)),
        data: (order) => RefreshIndicator(
          onRefresh: _refresh,
          child: _DetailBody(
            order: order,
            driverId: driverId,
            busy: _busy,
            onAccept: _accept,
            onAdvance: _advance,
            onConfirmDelivery: _confirmDelivery,
            onNavigate: _openNavigation,
          ),
        ),
      ),
    );
  }
}

/// The scrollable content + sticky action for one delivery.
class _DetailBody extends StatelessWidget {
  const _DetailBody({
    required this.order,
    required this.driverId,
    required this.busy,
    required this.onAccept,
    required this.onAdvance,
    required this.onConfirmDelivery,
    required this.onNavigate,
  });

  final Order order;
  final int? driverId;
  final bool busy;
  final Future<void> Function() onAccept;
  final Future<void> Function(DeliveryStep step, {bool? codCollected})
      onAdvance;
  final Future<void> Function(Order order, DeliveryStep step) onConfirmDelivery;
  final VoidCallback onNavigate;

  bool get _mine => driverId != null && order.driverId == driverId;
  bool get _claimable =>
      order.driverId == null && order.status == OrderStatuses.readyForPickup;

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context);

    return Column(
      children: [
        Expanded(
          child: ListView(
            physics: const AlwaysScrollableScrollPhysics(),
            padding: const EdgeInsets.fromLTRB(16, 16, 16, 24),
            children: [
              _StatusHeader(order: order),
              const SizedBox(height: 16),
              _RouteCard(order: order, onNavigate: _mine ? onNavigate : null),
              const SizedBox(height: 16),
              _CustomerCard(order: order),
              const SizedBox(height: 16),
              _PaymentCard(order: order),
              const SizedBox(height: 16),
              _ItemsCard(order: order),
              if (order.statusHistory.isNotEmpty) ...[
                const SizedBox(height: 16),
                _HistoryCard(events: order.statusHistory),
              ],
            ],
          ),
        ),
        SafeArea(
          top: false,
          child: Padding(
            padding: const EdgeInsets.fromLTRB(16, 8, 16, 12),
            child: _ActionBar(
              order: order,
              busy: busy,
              claimable: _claimable,
              mine: _mine,
              onAccept: onAccept,
              onAdvance: onAdvance,
              onConfirmDelivery: onConfirmDelivery,
              onNavigate: onNavigate,
              l10n: l10n,
            ),
          ),
        ),
      ],
    );
  }
}

/// The primary call-to-action for the current state.
class _ActionBar extends StatelessWidget {
  const _ActionBar({
    required this.order,
    required this.busy,
    required this.claimable,
    required this.mine,
    required this.onAccept,
    required this.onAdvance,
    required this.onConfirmDelivery,
    required this.onNavigate,
    required this.l10n,
  });

  final Order order;
  final bool busy;
  final bool claimable;
  final bool mine;
  final Future<void> Function() onAccept;
  final Future<void> Function(DeliveryStep step, {bool? codCollected})
      onAdvance;
  final Future<void> Function(Order order, DeliveryStep step) onConfirmDelivery;
  final VoidCallback onNavigate;
  final AppLocalizations l10n;

  @override
  Widget build(BuildContext context) {
    // Available task: offer to claim it.
    if (claimable) {
      return PrimaryButton(
        label: l10n.driverAcceptTask,
        icon: Icons.check_circle_outline_rounded,
        loading: busy,
        onPressed: onAccept,
      );
    }

    // Not this driver's task (already claimed by someone else) or terminal.
    if (!mine) {
      return const SizedBox.shrink();
    }

    final step = nextDeliveryStep(order);
    if (step == null) {
      // Nothing left to do — delivered/completed. Show a calm confirmation.
      return _DoneNote(order: order, l10n: l10n);
    }

    final isDeliverStep = step.action == DriverStatusActions.delivered;
    return Row(
      children: [
        Expanded(
          child: OutlinedButton.icon(
            onPressed: busy ? null : onNavigate,
            icon: const Icon(Icons.navigation_outlined),
            label: Text(l10n.driverNavigate),
          ),
        ),
        const SizedBox(width: 12),
        Expanded(
          flex: 2,
          child: PrimaryButton(
            label: _advanceLabel(step),
            icon: _advanceIcon(step),
            loading: busy,
            onPressed: () => isDeliverStep
                ? onConfirmDelivery(order, step)
                : onAdvance(step),
          ),
        ),
      ],
    );
  }

  String _advanceLabel(DeliveryStep step) {
    switch (step.action) {
      case DriverStatusActions.pickedUp:
        return l10n.driverMarkPickedUp;
      case DriverStatusActions.outForDelivery:
        return l10n.driverMarkOutForDelivery;
      case DriverStatusActions.delivered:
        return l10n.driverMarkDelivered;
      default:
        return l10n.commonConfirm;
    }
  }

  IconData _advanceIcon(DeliveryStep step) {
    switch (step.action) {
      case DriverStatusActions.pickedUp:
        return Icons.inventory_2_outlined;
      case DriverStatusActions.delivered:
        return Icons.task_alt_rounded;
      default:
        return Icons.local_shipping_outlined;
    }
  }
}

/// The terminal state note shown once nothing more is actionable.
class _DoneNote extends StatelessWidget {
  const _DoneNote({required this.order, required this.l10n});

  final Order order;
  final AppLocalizations l10n;

  @override
  Widget build(BuildContext context) {
    final scheme = Theme.of(context).colorScheme;
    return Container(
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(
        color: scheme.surfaceContainerHighest,
        borderRadius: BorderRadius.circular(14),
      ),
      child: Row(
        children: [
          Icon(Icons.check_circle_rounded, color: scheme.primary),
          const SizedBox(width: 10),
          Expanded(
            child: Text(
              order.codCollected
                  ? '${l10n.statusDelivered} · ${l10n.driverCodCollected}'
                  : l10n.orderStatusLabel(order.status),
              style: Theme.of(context).textTheme.bodyMedium,
            ),
          ),
        ],
      ),
    );
  }
}

class _StatusHeader extends StatelessWidget {
  const _StatusHeader({required this.order});

  final Order order;

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context);
    final theme = Theme.of(context);
    return Row(
      children: [
        Expanded(
          child: Text(
            l10n.orderCode(order.code),
            style: theme.textTheme.titleLarge,
          ),
        ),
        StatusBadge(status: order.status),
      ],
    );
  }
}

/// Pickup (merchant) → drop-off (customer) with an optional navigate shortcut.
class _RouteCard extends StatelessWidget {
  const _RouteCard({required this.order, this.onNavigate});

  final Order order;
  final VoidCallback? onNavigate;

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context);
    final scheme = Theme.of(context).colorScheme;

    return Card(
      child: Padding(
        padding: const EdgeInsets.all(16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            _Leg(
              icon: Icons.storefront_outlined,
              color: scheme.primary,
              caption: l10n.partSeller,
              value: order.merchantName ?? '—',
            ),
            Padding(
              padding: const EdgeInsetsDirectional.only(start: 15),
              child: SizedBox(
                height: 22,
                child: VerticalDivider(
                  width: 2,
                  thickness: 2,
                  color: scheme.outlineVariant,
                ),
              ),
            ),
            _Leg(
              icon: Icons.location_on_outlined,
              color: scheme.secondary,
              caption: l10n.driverDeliveryAddress,
              value: _dropoff(order),
            ),
            if (onNavigate != null) ...[
              const SizedBox(height: 12),
              SizedBox(
                width: double.infinity,
                child: OutlinedButton.icon(
                  onPressed: onNavigate,
                  icon: const Icon(Icons.map_outlined),
                  label: Text(l10n.driverNavigate),
                ),
              ),
            ],
          ],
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

class _Leg extends StatelessWidget {
  const _Leg({
    required this.icon,
    required this.color,
    required this.caption,
    required this.value,
  });

  final IconData icon;
  final Color color;
  final String caption;
  final String value;

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    return Row(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Container(
          width: 32,
          height: 32,
          decoration: BoxDecoration(
            color: color.withValues(alpha: 0.12),
            shape: BoxShape.circle,
          ),
          alignment: Alignment.center,
          child: Icon(icon, size: 18, color: color),
        ),
        const SizedBox(width: 12),
        Expanded(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(
                caption,
                style: theme.textTheme.labelSmall?.copyWith(
                  color: theme.colorScheme.onSurfaceVariant,
                ),
              ),
              const SizedBox(height: 2),
              Text(value, style: theme.textTheme.bodyLarge),
            ],
          ),
        ),
      ],
    );
  }
}

class _CustomerCard extends StatelessWidget {
  const _CustomerCard({required this.order});

  final Order order;

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context);
    final name = order.customerName;
    final phone = order.customerPhone;
    if (name == null && phone == null) return const SizedBox.shrink();

    return Card(
      child: Padding(
        padding: const EdgeInsets.all(16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(
              l10n.driverCustomer,
              style: Theme.of(context).textTheme.labelSmall?.copyWith(
                    color: Theme.of(context).colorScheme.onSurfaceVariant,
                  ),
            ),
            const SizedBox(height: 8),
            if (name != null)
              Row(
                children: [
                  const Icon(Icons.person_outline_rounded, size: 20),
                  const SizedBox(width: 10),
                  Expanded(
                    child: Text(
                      name,
                      style: Theme.of(context).textTheme.bodyLarge,
                    ),
                  ),
                ],
              ),
            if (phone != null) ...[
              const SizedBox(height: 8),
              Row(
                children: [
                  const Icon(Icons.phone_outlined, size: 20),
                  const SizedBox(width: 10),
                  Expanded(
                    child: Text(
                      phone,
                      style: Theme.of(context).textTheme.bodyLarge,
                    ),
                  ),
                ],
              ),
            ],
          ],
        ),
      ),
    );
  }
}

class _PaymentCard extends StatelessWidget {
  const _PaymentCard({required this.order});

  final Order order;

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context);
    final theme = Theme.of(context);

    return Card(
      child: Padding(
        padding: const EdgeInsets.all(16),
        child: Column(
          children: [
            _row(context, l10n.cartSubtotal, order.subtotal),
            const SizedBox(height: 8),
            _row(context, l10n.cartDeliveryFee, order.deliveryFee),
            const Divider(height: 24),
            Row(
              children: [
                Text(
                  l10n.checkoutPaymentCod,
                  style: theme.textTheme.titleMedium,
                ),
                const Spacer(),
                PriceText(
                  amount: order.total,
                  style: theme.textTheme.titleLarge?.copyWith(
                    fontWeight: FontWeight.w700,
                    color: theme.colorScheme.primary,
                  ),
                ),
              ],
            ),
            if (order.codCollected) ...[
              const SizedBox(height: 10),
              Row(
                children: [
                  Icon(
                    Icons.verified_rounded,
                    size: 18,
                    color: theme.colorScheme.primary,
                  ),
                  const SizedBox(width: 6),
                  Text(
                    l10n.driverCodCollected,
                    style: theme.textTheme.bodySmall?.copyWith(
                      color: theme.colorScheme.primary,
                      fontWeight: FontWeight.w600,
                    ),
                  ),
                ],
              ),
            ],
          ],
        ),
      ),
    );
  }

  Widget _row(BuildContext context, String label, double amount) {
    return Row(
      children: [
        Text(label, style: Theme.of(context).textTheme.bodyMedium),
        const Spacer(),
        Text(
          formatPrice(context, amount),
          style: Theme.of(context).textTheme.bodyMedium,
        ),
      ],
    );
  }
}

class _ItemsCard extends StatelessWidget {
  const _ItemsCard({required this.order});

  final Order order;

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context);
    if (order.items.isEmpty) return const SizedBox.shrink();

    return Card(
      child: Padding(
        padding: const EdgeInsets.all(16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(l10n.orderItems, style: Theme.of(context).textTheme.titleMedium),
            const SizedBox(height: 8),
            for (final item in order.items)
              Padding(
                padding: const EdgeInsets.symmetric(vertical: 6),
                child: Row(
                  children: [
                    Container(
                      padding: const EdgeInsets.symmetric(
                          horizontal: 8, vertical: 2),
                      decoration: BoxDecoration(
                        color: Theme.of(context).colorScheme.surfaceContainerHighest,
                        borderRadius: BorderRadius.circular(8),
                      ),
                      child: Text('×${item.quantity}'),
                    ),
                    const SizedBox(width: 10),
                    Expanded(
                      child: Text(
                        item.titleSnapshot,
                        style: Theme.of(context).textTheme.bodyMedium,
                      ),
                    ),
                    const SizedBox(width: 8),
                    Text(formatPrice(context, item.lineTotal)),
                  ],
                ),
              ),
          ],
        ),
      ),
    );
  }
}

class _HistoryCard extends StatelessWidget {
  const _HistoryCard({required this.events});

  final List<OrderStatusEvent> events;

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context);
    final theme = Theme.of(context);
    // Most recent first.
    final ordered = [...events]..sort((a, b) {
        final da = a.createdAt;
        final db = b.createdAt;
        if (da == null && db == null) return b.id.compareTo(a.id);
        if (da == null) return 1;
        if (db == null) return -1;
        return db.compareTo(da);
      });

    return Card(
      child: Padding(
        padding: const EdgeInsets.all(16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(l10n.trackingHistory, style: theme.textTheme.titleMedium),
            const SizedBox(height: 8),
            for (final event in ordered)
              Padding(
                padding: const EdgeInsets.symmetric(vertical: 6),
                child: Row(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Icon(
                      Icons.circle,
                      size: 10,
                      color: theme.colorScheme.primary,
                    ),
                    const SizedBox(width: 10),
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(
                            l10n.orderStatusLabel(event.status),
                            style: theme.textTheme.bodyMedium?.copyWith(
                              fontWeight: FontWeight.w600,
                            ),
                          ),
                          if (event.createdAt != null)
                            Text(
                              DateFormat.yMMMd(
                                Localizations.localeOf(context).toString(),
                              ).add_jm().format(event.createdAt!.toLocal()),
                              style: theme.textTheme.labelSmall?.copyWith(
                                color: theme.colorScheme.onSurfaceVariant,
                              ),
                            ),
                          if (event.note != null && event.note!.isNotEmpty)
                            Text(
                              event.note!,
                              style: theme.textTheme.bodySmall,
                            ),
                        ],
                      ),
                    ),
                  ],
                ),
              ),
          ],
        ),
      ),
    );
  }
}
