import 'json.dart';

/// A line in an order (`order_items`). Title and price are snapshotted at
/// purchase time so historical orders stay accurate if the part later changes.
class OrderItem {
  const OrderItem({
    required this.id,
    required this.orderId,
    this.partId,
    required this.titleSnapshot,
    required this.priceSnapshot,
    required this.quantity,
    this.imageUrl,
  });

  final int id;
  final int orderId;
  final int? partId;
  final String titleSnapshot;
  final double priceSnapshot;
  final int quantity;

  /// Optional thumbnail carried by the resource for display.
  final String? imageUrl;

  double get lineTotal => priceSnapshot * quantity;

  factory OrderItem.fromJson(dynamic json) {
    final map = asMap(json);
    return OrderItem(
      id: asInt(map['id']),
      orderId: asInt(map['order_id']),
      partId: asIntOrNull(map['part_id']),
      titleSnapshot: asString(map['title_snapshot']),
      priceSnapshot: asDouble(map['price_snapshot']),
      quantity: asInt(map['quantity'], 1),
      imageUrl: asStringOrNull(map['image_url']),
    );
  }
}
