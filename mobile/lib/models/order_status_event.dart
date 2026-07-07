import 'json.dart';

/// One entry in an order's status timeline (`order_status_history`).
/// Drives the tracking screen and notifications (FR-9.1 / FR-9.2).
class OrderStatusEvent {
  const OrderStatusEvent({
    required this.id,
    required this.orderId,
    required this.status,
    this.note,
    this.changedById,
    this.changedByName,
    this.createdAt,
  });

  final int id;
  final int orderId;

  /// The order status this event transitioned into.
  final String status;
  final String? note;
  final int? changedById;
  final String? changedByName;
  final DateTime? createdAt;

  factory OrderStatusEvent.fromJson(dynamic json) {
    final map = asMap(json);
    final changedBy = asMapOrNull(map['changed_by']);
    return OrderStatusEvent(
      id: asInt(map['id']),
      orderId: asInt(map['order_id']),
      status: asString(map['status']),
      note: asStringOrNull(map['note']),
      changedById: asIntOrNull(map['changed_by_id']) ??
          (changedBy == null ? null : asIntOrNull(changedBy['id'])),
      changedByName: asStringOrNull(map['changed_by_name']) ??
          (changedBy == null ? null : asStringOrNull(changedBy['name'])),
      createdAt: asDateTime(map['created_at']),
    );
  }
}
