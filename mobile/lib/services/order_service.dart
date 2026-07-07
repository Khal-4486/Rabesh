import 'package:dio/dio.dart';

import '../core/api_client.dart';
import '../models/order.dart';
import '../models/order_status_event.dart';
import '../models/driver_location.dart';
import '../models/paginated.dart';
import '../models/return_request.dart';
import '../models/review.dart';

/// Order-related result: the status history plus the latest driver location,
/// returned by `GET /orders/{id}/tracking` (FR-9.3).
class OrderTracking {
  const OrderTracking({
    required this.history,
    this.latestLocation,
    this.status,
  });

  final List<OrderStatusEvent> history;
  final DriverLocation? latestLocation;
  final String? status;

  factory OrderTracking.fromJson(dynamic json) {
    if (json is List) {
      return OrderTracking(
        history: json.map(OrderStatusEvent.fromJson).toList(growable: false),
      );
    }
    final map = json is Map<String, dynamic>
        ? json
        : (json is Map ? json.cast<String, dynamic>() : const <String, dynamic>{});
    final rawHistory = map['history'] ?? map['status_history'];
    final rawLocation = map['latest_driver_location'] ?? map['latest_location'];
    return OrderTracking(
      history: rawHistory is List
          ? rawHistory.map(OrderStatusEvent.fromJson).toList(growable: false)
          : const [],
      latestLocation:
          rawLocation == null ? null : DriverLocation.fromJson(rawLocation),
      status: map['status'] is String ? map['status'] as String : null,
    );
  }
}

/// Customer order lifecycle: checkout, history, tracking, returns, reviews
/// (API_CONTRACT.md → Customer orders, UC-06/09/10/11).
class OrderService {
  OrderService(this._api);

  final ApiClient _api;

  /// `POST /orders` — turn the cart into a COD order (FR-6.2..6.5).
  Future<Order> checkout({
    required String deliveryAddress,
    required String city,
    double? latitude,
    double? longitude,
  }) async {
    final data = await _api.post('/orders', body: {
      'delivery_address': deliveryAddress,
      'city': city,
      'lat': latitude,
      'lng': longitude,
    });
    return Order.fromJson(data);
  }

  /// `GET /orders` — the customer's order history (paginated).
  Future<Paginated<Order>> myOrders({int page = 1, int perPage = 15}) async {
    final data = await _api.get('/orders', query: {
      'page': page,
      'per_page': perPage,
    });
    return Paginated.fromJson<Order>(data, Order.fromJson);
  }

  /// `GET /orders/{id}` — a single order with items + status history.
  Future<Order> order(int orderId) async {
    final data = await _api.get('/orders/$orderId');
    return Order.fromJson(data);
  }

  /// `GET /orders/{id}/tracking` — status history + latest driver location.
  Future<OrderTracking> tracking(int orderId) async {
    final data = await _api.get('/orders/$orderId/tracking');
    return OrderTracking.fromJson(data);
  }

  /// `POST /orders/{id}/return` — file a return with reason + evidence images
  /// (UC-10 / FR-10.*). [images] are local file paths uploaded as multipart.
  Future<ReturnRequest> requestReturn({
    required int orderId,
    required String reason,
    String? description,
    List<String> images = const [],
  }) async {
    if (images.isEmpty) {
      final data = await _api.post('/orders/$orderId/return', body: {
        'reason': reason,
        if (description != null) 'description': description,
      });
      return ReturnRequest.fromJson(data);
    }

    final files = <String, MultipartFile>{};
    for (var i = 0; i < images.length; i++) {
      files['images[$i]'] = await MultipartFile.fromFile(images[i]);
    }
    final data = await _api.upload(
      '/orders/$orderId/return',
      fields: {
        'reason': reason,
        if (description != null) 'description': description,
      },
      files: files,
    );
    return ReturnRequest.fromJson(data);
  }

  /// `POST /orders/{id}/review` — rate a completed order (UC-11 / FR-11.*).
  Future<Review> submitReview({
    required int orderId,
    required int rating,
    String? comment,
  }) async {
    final data = await _api.post('/orders/$orderId/review', body: {
      'rating': rating,
      if (comment != null && comment.isNotEmpty) 'comment': comment,
    });
    return Review.fromJson(data);
  }
}
