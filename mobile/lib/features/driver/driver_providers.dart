import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../core/constants.dart';
import '../../models/order.dart';
import '../../providers.dart';

/// Riverpod wiring scoped to the driver feature. These providers sit on top of
/// the shared [deliveryServiceProvider] and are the single source the driver
/// screens read from, so a refresh in one place (e.g. after accepting a task or
/// advancing a status) propagates to every screen that watches them.

/// The driver's full task queue — available (unclaimed, `ready_for_pickup`) plus
/// tasks already assigned to this driver (`GET /driver/deliveries`, FR-15.1).
///
/// Kept alive so returning to the list from a detail screen doesn't re-fetch on
/// every navigation; call `ref.invalidate(driverDeliveriesProvider)` to force a
/// refresh (pull-to-refresh, after a mutation, etc.).
final driverDeliveriesProvider = FutureProvider<List<Order>>((ref) async {
  final service = ref.watch(deliveryServiceProvider);
  return service.deliveries();
});

/// A single delivery, fetched by order id. Used by the detail and navigation
/// screens (reuses the driver's order detail endpoint).
final driverDeliveryProvider =
    FutureProvider.family<Order, int>((ref, orderId) async {
  final service = ref.watch(deliveryServiceProvider);
  return service.delivery(orderId);
});

/// Splits a flat task list into the two buckets the UI shows.
///
/// A task is "assigned to me" once it carries a [Order.driverId]; everything
/// else is offered to the pool of available drivers.
class DeliveryBuckets {
  const DeliveryBuckets({required this.available, required this.assigned});

  final List<Order> available;
  final List<Order> assigned;

  bool get isEmpty => available.isEmpty && assigned.isEmpty;

  factory DeliveryBuckets.split(List<Order> orders, int? driverId) {
    final available = <Order>[];
    final assigned = <Order>[];
    for (final order in orders) {
      final mine = driverId != null && order.driverId == driverId;
      if (mine) {
        assigned.add(order);
      } else {
        available.add(order);
      }
    }
    // Newest first within each bucket for a stable, predictable order.
    int byRecency(Order a, Order b) {
      final da = a.placedAt;
      final db = b.placedAt;
      if (da == null && db == null) return b.id.compareTo(a.id);
      if (da == null) return 1;
      if (db == null) return -1;
      return db.compareTo(da);
    }

    available.sort(byRecency);
    assigned.sort(byRecency);
    return DeliveryBuckets(available: available, assigned: assigned);
  }
}

/// Ordered driver status transitions and the label/action to advance from each.
///
/// Mirrors the order status machine (API_CONTRACT.md) as the driver experiences
/// it: a claimed order sits at `ready_for_pickup`, is picked up (→
/// `out_for_delivery` after `picked_up`), then delivered.
class DeliveryStep {
  const DeliveryStep({
    required this.action,
    required this.resultingStatus,
  });

  /// The `status` value sent to `PATCH /driver/deliveries/{order}/status`.
  final String action;

  /// The `orders.status` the order reaches after this action succeeds.
  final String resultingStatus;
}

/// Returns the next driver action for [order], or null when there is nothing
/// left for the driver to do (already delivered / terminal / not yet claimable).
DeliveryStep? nextDeliveryStep(Order order) {
  switch (order.status) {
    case OrderStatuses.readyForPickup:
      return const DeliveryStep(
        action: DriverStatusActions.pickedUp,
        resultingStatus: OrderStatuses.outForDelivery,
      );
    case OrderStatuses.outForDelivery:
      return const DeliveryStep(
        action: DriverStatusActions.delivered,
        resultingStatus: OrderStatuses.delivered,
      );
    default:
      return null;
  }
}
