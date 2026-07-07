import 'dart:async';

import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:google_maps_flutter/google_maps_flutter.dart';
import 'package:intl/intl.dart';

import '../../core/constants.dart';
import '../../core/router.dart';
import '../../l10n/app_localizations.dart';
import '../../models/order.dart';
import '../../models/order_status_event.dart';
import '../../services/order_service.dart';
import '../../shared/widgets/widgets.dart';
import '../../core/theme.dart';
import 'customer_providers.dart';

/// Order tracking (UC-09 / FR-9.*): a status timeline, the order summary, and a
/// live map with the driver's latest position while the order is out for
/// delivery. Tracking refreshes on a short poll during the out-for-delivery
/// phase (ARCHITECTURE.md polling fallback). Terminal actions — write a review
/// or request a return — appear when the order is eligible.
class OrderTrackingScreen extends ConsumerStatefulWidget {
  const OrderTrackingScreen({super.key, required this.orderId});

  final int orderId;

  @override
  ConsumerState<OrderTrackingScreen> createState() =>
      _OrderTrackingScreenState();
}

class _OrderTrackingScreenState extends ConsumerState<OrderTrackingScreen> {
  Timer? _poll;

  @override
  void dispose() {
    _poll?.cancel();
    super.dispose();
  }

  void _syncPolling(Order order) {
    final shouldPoll = order.status == OrderStatuses.outForDelivery;
    if (shouldPoll && _poll == null) {
      _poll = Timer.periodic(AppConstants.pollInterval, (_) {
        ref.invalidate(orderTrackingProvider(widget.orderId));
      });
    } else if (!shouldPoll && _poll != null) {
      _poll!.cancel();
      _poll = null;
    }
  }

  Future<void> _refresh() async {
    ref.invalidate(orderProvider(widget.orderId));
    ref.invalidate(orderTrackingProvider(widget.orderId));
    await ref.read(orderProvider(widget.orderId).future);
  }

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context);
    final order = ref.watch(orderProvider(widget.orderId));

    // Keep the poll timer in sync with the latest order status.
    order.whenData(_syncPolling);

    return Scaffold(
      appBar: AppBar(title: Text(l10n.trackingTitle)),
      body: AsyncValueView<Order>(
        value: order,
        onRetry: () => ref.invalidate(orderProvider(widget.orderId)),
        data: (order) => RefreshIndicator(
          onRefresh: _refresh,
          child: ListView(
            padding: const EdgeInsets.all(16),
            children: [
              _OrderHeader(order: order),
              if (order.status == OrderStatuses.outForDelivery) ...[
                const SizedBox(height: 16),
                _LiveMap(orderId: widget.orderId, order: order),
              ],
              const SizedBox(height: 20),
              _Timeline(orderId: widget.orderId, order: order),
              const SizedBox(height: 20),
              _OrderItemsCard(order: order),
              const SizedBox(height: 20),
              _TerminalActions(order: order),
            ],
          ),
        ),
      ),
    );
  }
}

class _OrderHeader extends StatelessWidget {
  const _OrderHeader({required this.order});

  final Order order;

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
            Row(
              children: [
                Expanded(
                  child: Text(
                    l10n.orderCode(order.code),
                    style: Theme.of(context).textTheme.titleMedium?.copyWith(
                          fontWeight: FontWeight.w700,
                        ),
                  ),
                ),
                StatusBadge(status: order.status),
              ],
            ),
            const SizedBox(height: 12),
            _InfoRow(
              icon: Icons.location_on_outlined,
              label: l10n.checkoutDeliveryAddress,
              value: '${order.deliveryAddress}, ${order.deliveryCity}',
            ),
            if (order.driverName != null && order.driverName!.isNotEmpty)
              _InfoRow(
                icon: Icons.local_shipping_outlined,
                label: l10n.driverCustomer,
                value: order.driverName!,
              ),
            const Divider(height: 24),
            Row(
              children: [
                Text(l10n.cartTotal,
                    style: Theme.of(context).textTheme.titleSmall),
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
          ],
        ),
      ),
    );
  }
}

class _InfoRow extends StatelessWidget {
  const _InfoRow({
    required this.icon,
    required this.label,
    required this.value,
  });

  final IconData icon;
  final String label;
  final String value;

  @override
  Widget build(BuildContext context) {
    final scheme = Theme.of(context).colorScheme;
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 4),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Icon(icon, size: 18, color: scheme.onSurfaceVariant),
          const SizedBox(width: 8),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  label,
                  style: Theme.of(context).textTheme.labelSmall?.copyWith(
                        color: scheme.onSurfaceVariant,
                      ),
                ),
                Text(
                  value,
                  style: Theme.of(context).textTheme.bodyMedium,
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }
}

/// The live driver-location map, shown while out for delivery. Falls back to a
/// "no location yet" message until the driver pushes a position (FR-9.3).
class _LiveMap extends ConsumerWidget {
  const _LiveMap({required this.orderId, required this.order});

  final int orderId;
  final Order order;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final l10n = AppLocalizations.of(context);
    final tracking = ref.watch(orderTrackingProvider(orderId));

    return Card(
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Padding(
            padding: const EdgeInsets.fromLTRB(16, 16, 16, 8),
            child: Row(
              children: [
                Icon(Icons.my_location_rounded,
                    size: 18, color: Theme.of(context).colorScheme.primary),
                const SizedBox(width: 8),
                Text(
                  l10n.trackingLiveLocation,
                  style: Theme.of(context).textTheme.titleSmall,
                ),
              ],
            ),
          ),
          SizedBox(
            height: 240,
            child: tracking.when(
              loading: () => const LoadingView(),
              error: (error, _) => ErrorView(
                error: error,
                onRetry: () => ref.invalidate(orderTrackingProvider(orderId)),
              ),
              data: (OrderTracking data) {
                final loc = data.latestLocation;
                if (loc == null) {
                  return EmptyView(
                    icon: Icons.location_searching_rounded,
                    title: l10n.trackingNoLocation,
                  );
                }
                final driverPos = LatLng(loc.latitude, loc.longitude);
                final markers = <Marker>{
                  Marker(
                    markerId: const MarkerId('driver'),
                    position: driverPos,
                    infoWindow: InfoWindow(title: l10n.driverNavigate),
                  ),
                };
                if (order.deliveryLatitude != null &&
                    order.deliveryLongitude != null) {
                  markers.add(
                    Marker(
                      markerId: const MarkerId('destination'),
                      position: LatLng(
                        order.deliveryLatitude!,
                        order.deliveryLongitude!,
                      ),
                      icon: BitmapDescriptor.defaultMarkerWithHue(
                        BitmapDescriptor.hueAzure,
                      ),
                      infoWindow: InfoWindow(
                        title: l10n.checkoutDeliveryAddress,
                      ),
                    ),
                  );
                }
                return ClipRRect(
                  borderRadius: const BorderRadius.vertical(
                    bottom: Radius.circular(14),
                  ),
                  child: GoogleMap(
                    initialCameraPosition: CameraPosition(
                      target: driverPos,
                      zoom: 14,
                    ),
                    markers: markers,
                    myLocationButtonEnabled: false,
                    zoomControlsEnabled: false,
                    liteModeEnabled: true,
                  ),
                );
              },
            ),
          ),
        ],
      ),
    );
  }
}

/// The order status timeline, built from the order's status history (or the
/// tracking history) newest-first, with the current status highlighted.
class _Timeline extends ConsumerWidget {
  const _Timeline({required this.orderId, required this.order});

  final int orderId;
  final Order order;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final l10n = AppLocalizations.of(context);

    // Prefer the order's own history; fall back to the tracking endpoint.
    var history = order.statusHistory;
    if (history.isEmpty) {
      final tracking = ref.watch(orderTrackingProvider(orderId));
      history = tracking.maybeWhen(
        data: (t) => t.history,
        orElse: () => const <OrderStatusEvent>[],
      );
    }

    // Newest first for display.
    final events = [...history]..sort((a, b) {
        final ad = a.createdAt;
        final bd = b.createdAt;
        if (ad == null || bd == null) return 0;
        return bd.compareTo(ad);
      });

    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(
          l10n.trackingHistory,
          style: Theme.of(context).textTheme.titleMedium?.copyWith(
                fontWeight: FontWeight.w700,
              ),
        ),
        const SizedBox(height: 12),
        if (events.isEmpty)
          _TimelineNode(
            status: order.status,
            note: null,
            createdAt: order.placedAt,
            isFirst: true,
            isLast: true,
            isCurrent: true,
          )
        else
          for (var i = 0; i < events.length; i++)
            _TimelineNode(
              status: events[i].status,
              note: events[i].note,
              createdAt: events[i].createdAt,
              isFirst: i == 0,
              isLast: i == events.length - 1,
              isCurrent: i == 0,
            ),
      ],
    );
  }
}

class _TimelineNode extends StatelessWidget {
  const _TimelineNode({
    required this.status,
    required this.note,
    required this.createdAt,
    required this.isFirst,
    required this.isLast,
    required this.isCurrent,
  });

  final String status;
  final String? note;
  final DateTime? createdAt;
  final bool isFirst;
  final bool isLast;
  final bool isCurrent;

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context);
    final scheme = Theme.of(context).colorScheme;
    final color = StatusColors.forOrderStatus(context, status);
    final locale = Localizations.localeOf(context).toString();

    return IntrinsicHeight(
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Column(
            children: [
              Container(
                width: 2,
                height: 6,
                color: isFirst ? Colors.transparent : scheme.outlineVariant,
              ),
              Container(
                width: isCurrent ? 16 : 12,
                height: isCurrent ? 16 : 12,
                decoration: BoxDecoration(
                  shape: BoxShape.circle,
                  color: isCurrent ? color : scheme.surface,
                  border: Border.all(color: color, width: 2),
                ),
              ),
              Expanded(
                child: Container(
                  width: 2,
                  color: isLast ? Colors.transparent : scheme.outlineVariant,
                ),
              ),
            ],
          ),
          const SizedBox(width: 12),
          Expanded(
            child: Padding(
              padding: const EdgeInsets.only(bottom: 16),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    l10n.orderStatusLabel(status),
                    style: Theme.of(context).textTheme.titleSmall?.copyWith(
                          fontWeight:
                              isCurrent ? FontWeight.w700 : FontWeight.w600,
                          color: isCurrent ? color : null,
                        ),
                  ),
                  if (createdAt != null)
                    Text(
                      DateFormat.yMMMd(locale)
                          .add_jm()
                          .format(createdAt!.toLocal()),
                      style: Theme.of(context).textTheme.labelSmall?.copyWith(
                            color: scheme.onSurfaceVariant,
                          ),
                    ),
                  if (note != null && note!.isNotEmpty)
                    Padding(
                      padding: const EdgeInsets.only(top: 2),
                      child: Text(
                        note!,
                        style: Theme.of(context).textTheme.bodySmall,
                      ),
                    ),
                ],
              ),
            ),
          ),
        ],
      ),
    );
  }
}

class _OrderItemsCard extends StatelessWidget {
  const _OrderItemsCard({required this.order});

  final Order order;

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context);
    if (order.items.isEmpty) return const SizedBox.shrink();

    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(
          l10n.orderItems,
          style: Theme.of(context).textTheme.titleMedium?.copyWith(
                fontWeight: FontWeight.w700,
              ),
        ),
        const SizedBox(height: 8),
        Card(
          child: Padding(
            padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 4),
            child: Column(
              children: [
                for (var i = 0; i < order.items.length; i++) ...[
                  if (i > 0) const Divider(height: 1),
                  Padding(
                    padding: const EdgeInsets.symmetric(vertical: 10),
                    child: Row(
                      children: [
                        Text(
                          '${order.items[i].quantity}×',
                          style: Theme.of(context)
                              .textTheme
                              .bodyMedium
                              ?.copyWith(fontWeight: FontWeight.w700),
                        ),
                        const SizedBox(width: 8),
                        Expanded(
                          child: Text(
                            order.items[i].titleSnapshot,
                            maxLines: 2,
                            overflow: TextOverflow.ellipsis,
                            style: Theme.of(context).textTheme.bodyMedium,
                          ),
                        ),
                        const SizedBox(width: 8),
                        PriceText(
                          amount: order.items[i].lineTotal,
                          style: Theme.of(context)
                              .textTheme
                              .bodyMedium
                              ?.copyWith(fontWeight: FontWeight.w600),
                        ),
                      ],
                    ),
                  ),
                ],
              ],
            ),
          ),
        ),
      ],
    );
  }
}

class _TerminalActions extends StatelessWidget {
  const _TerminalActions({required this.order});

  final Order order;

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context);
    final actions = <Widget>[];

    if (order.canReview) {
      actions.add(
        FilledButton.icon(
          onPressed: () => context.pushNamed(
            AppRoute.writeReview.name,
            pathParameters: {'orderId': order.id.toString()},
          ),
          icon: const Icon(Icons.star_outline_rounded),
          label: Text(l10n.reviewTitle),
        ),
      );
    }
    if (order.canReturn) {
      actions.add(
        OutlinedButton.icon(
          onPressed: () => context.pushNamed(
            AppRoute.requestReturn.name,
            pathParameters: {'orderId': order.id.toString()},
          ),
          icon: const Icon(Icons.assignment_return_outlined),
          label: Text(l10n.returnTitle),
        ),
      );
    }

    if (actions.isEmpty) return const SizedBox.shrink();

    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        for (var i = 0; i < actions.length; i++) ...[
          if (i > 0) const SizedBox(height: 12),
          actions[i],
        ],
      ],
    );
  }
}
