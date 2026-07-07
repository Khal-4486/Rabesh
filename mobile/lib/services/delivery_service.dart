import '../core/api_client.dart';
import '../models/order.dart';

/// Driver deliveries (API_CONTRACT.md → Delivery Driver, UC-15 / FR-15.*).
/// All endpoints require an active `driver` role, enforced server-side.
class DeliveryService {
  DeliveryService(this._api);

  final ApiClient _api;

  /// `GET /driver/deliveries` — available + assigned tasks (FR-15.1).
  ///
  /// The API returns the driver's queue; the response may be a bare list or a
  /// `{ available: [...], assigned: [...] }` object. Both are flattened here.
  Future<List<Order>> deliveries() async {
    final data = await _api.get('/driver/deliveries');
    return _flattenOrders(data);
  }

  /// A single delivery, reusing the order detail endpoint for the driver view.
  Future<Order> delivery(int orderId) async {
    final data = await _api.get('/driver/deliveries/$orderId');
    return Order.fromJson(data);
  }

  /// `POST /driver/deliveries/{order}/accept` — claim a task (FR-15.2).
  Future<Order> accept(int orderId) async {
    final data = await _api.post('/driver/deliveries/$orderId/accept');
    return Order.fromJson(data);
  }

  /// `PATCH /driver/deliveries/{order}/status` — advance the delivery (FR-15.4).
  /// [action] is one of `picked_up` | `out_for_delivery` | `delivered`. When
  /// marking delivered, pass [codCollected] to record the cash-on-delivery.
  Future<Order> updateStatus({
    required int orderId,
    required String action,
    bool? codCollected,
  }) async {
    final data = await _api.patch(
      '/driver/deliveries/$orderId/status',
      body: {
        'status': action,
        if (codCollected != null) 'cod_collected': codCollected,
      },
    );
    return Order.fromJson(data);
  }

  /// `POST /driver/deliveries/{order}/location` — push a live GPS sample
  /// (FR-9.3 / FR-15.3).
  Future<void> pushLocation({
    required int orderId,
    required double latitude,
    required double longitude,
  }) async {
    await _api.post('/driver/deliveries/$orderId/location', body: {
      'lat': latitude,
      'lng': longitude,
    });
  }

  static List<Order> _flattenOrders(dynamic data) {
    if (data is List) {
      return data.map(Order.fromJson).toList(growable: false);
    }
    if (data is Map) {
      final map = data.cast<String, dynamic>();
      final available = map['available'];
      final assigned = map['assigned'];
      final orders = <Order>[];
      if (available is List) orders.addAll(available.map(Order.fromJson));
      if (assigned is List) orders.addAll(assigned.map(Order.fromJson));
      return orders;
    }
    return const [];
  }
}
