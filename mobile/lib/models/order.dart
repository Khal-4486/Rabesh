import 'driver_location.dart';
import 'json.dart';
import 'order_item.dart';
import 'order_status_event.dart';

/// A customer order (`orders`). Payment is always COD (DATA_MODEL.md).
/// The same DTO backs the customer order history, tracking, and driver
/// delivery views; not every field is populated on every endpoint.
class Order {
  const Order({
    required this.id,
    required this.code,
    required this.customerId,
    required this.merchantId,
    this.driverId,
    required this.status,
    required this.paymentMethod,
    required this.subtotal,
    required this.deliveryFee,
    required this.total,
    required this.deliveryAddress,
    required this.deliveryCity,
    this.deliveryLatitude,
    this.deliveryLongitude,
    this.buyerProtectionUntil,
    required this.codCollected,
    this.placedAt,
    this.items = const [],
    this.statusHistory = const [],
    this.latestDriverLocation,
    this.customerName,
    this.customerPhone,
    this.merchantName,
    this.driverName,
    this.hasReturnRequest = false,
    this.hasReview = false,
  });

  final int id;
  final String code;
  final int customerId;
  final int merchantId;
  final int? driverId;

  /// One of the `orders.status` values.
  final String status;
  final String paymentMethod;
  final double subtotal;
  final double deliveryFee;
  final double total;
  final String deliveryAddress;
  final String deliveryCity;
  final double? deliveryLatitude;
  final double? deliveryLongitude;
  final DateTime? buyerProtectionUntil;
  final bool codCollected;
  final DateTime? placedAt;

  final List<OrderItem> items;
  final List<OrderStatusEvent> statusHistory;
  final DriverLocation? latestDriverLocation;

  final String? customerName;
  final String? customerPhone;
  final String? merchantName;
  final String? driverName;

  final bool hasReturnRequest;
  final bool hasReview;

  bool get isDelivered => status == 'delivered';
  bool get isCompleted => status == 'completed';
  bool get isCancelled => status == 'cancelled';
  bool get isRejected => status == 'rejected';

  /// Buyer protection window is still open (drives return eligibility, FR-10.*).
  bool get withinBuyerProtection {
    final until = buyerProtectionUntil;
    return until != null && DateTime.now().isBefore(until);
  }

  /// A customer may review once the order is delivered/completed and has none.
  bool get canReview => (isDelivered || isCompleted) && !hasReview;

  /// A return may be filed while delivered and within buyer protection.
  bool get canReturn => isDelivered && withinBuyerProtection && !hasReturnRequest;

  int get itemCount =>
      items.fold(0, (sum, item) => sum + item.quantity);

  factory Order.fromJson(dynamic json) {
    final map = asMap(json);
    return Order(
      id: asInt(map['id']),
      code: asString(map['code']),
      customerId: asInt(map['customer_id']),
      merchantId: asInt(map['merchant_id']),
      driverId: asIntOrNull(map['driver_id']),
      status: asString(map['status']),
      paymentMethod: asString(map['payment_method'], 'cod'),
      subtotal: asDouble(map['subtotal']),
      deliveryFee: asDouble(map['delivery_fee']),
      total: asDouble(map['total']),
      deliveryAddress: asString(map['delivery_address']),
      deliveryCity: asString(map['delivery_city']),
      deliveryLatitude: asDoubleOrNull(map['delivery_latitude']),
      deliveryLongitude: asDoubleOrNull(map['delivery_longitude']),
      buyerProtectionUntil: asDateTime(map['buyer_protection_until']),
      codCollected: asBool(map['cod_collected']),
      placedAt: asDateTime(map['placed_at']),
      items: asList<OrderItem>(map['items'], OrderItem.fromJson),
      statusHistory: asList<OrderStatusEvent>(
        map['status_history'],
        OrderStatusEvent.fromJson,
      ),
      latestDriverLocation: map['latest_driver_location'] == null
          ? null
          : DriverLocation.fromJson(map['latest_driver_location']),
      customerName: _nested(map, 'customer', 'name') ??
          asStringOrNull(map['customer_name']),
      customerPhone: _nested(map, 'customer', 'phone') ??
          asStringOrNull(map['customer_phone']),
      merchantName: asStringOrNull(map['merchant_name']) ??
          _nested(map, 'merchant', 'shop_name') ??
          _nested(map, 'merchant', 'name'),
      driverName:
          _nested(map, 'driver', 'name') ?? asStringOrNull(map['driver_name']),
      hasReturnRequest: asBool(map['has_return_request']) ||
          map['return_request'] != null,
      hasReview: asBool(map['has_review']) || map['review'] != null,
    );
  }

  static String? _nested(Map<String, dynamic> map, String key, String field) {
    final nested = asMapOrNull(map[key]);
    return nested == null ? null : asStringOrNull(nested[field]);
  }
}
