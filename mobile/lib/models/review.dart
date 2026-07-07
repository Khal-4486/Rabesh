import 'json.dart';

/// A customer review of a completed order/merchant (`reviews`, UC-11 / FR-11.*).
class Review {
  const Review({
    required this.id,
    required this.orderId,
    required this.customerId,
    required this.merchantId,
    required this.rating,
    this.comment,
    required this.status,
    this.customerName,
    this.createdAt,
  });

  final int id;
  final int orderId;
  final int customerId;
  final int merchantId;

  /// 1..5.
  final int rating;
  final String? comment;

  /// `pending` | `approved` | `rejected`.
  final String status;
  final String? customerName;
  final DateTime? createdAt;

  bool get isApproved => status == 'approved';

  factory Review.fromJson(dynamic json) {
    final map = asMap(json);
    final customer = asMapOrNull(map['customer']);
    return Review(
      id: asInt(map['id']),
      orderId: asInt(map['order_id']),
      customerId: asInt(map['customer_id']),
      merchantId: asInt(map['merchant_id']),
      rating: asInt(map['rating']),
      comment: asStringOrNull(map['comment']),
      status: asString(map['status']),
      customerName: asStringOrNull(map['customer_name']) ??
          (customer == null ? null : asStringOrNull(customer['name'])),
      createdAt: asDateTime(map['created_at']),
    );
  }
}
