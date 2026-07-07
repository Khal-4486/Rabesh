import 'json.dart';

/// A merchant's offer against a customer's part request (`bids`).
/// Accepting a bid creates an order (FR-7.4 / FR-13.4).
class Bid {
  const Bid({
    required this.id,
    required this.partRequestId,
    required this.merchantId,
    required this.price,
    required this.condition,
    required this.availability,
    this.photoPath,
    required this.status,
    this.merchantName,
    this.merchantRating,
    this.createdAt,
  });

  final int id;
  final int partRequestId;
  final int merchantId;
  final double price;

  /// `new` | `used` | `refurbished`.
  final String condition;

  /// Free-text availability, e.g. "In stock", "2-3 days".
  final String availability;
  final String? photoPath;

  /// `submitted` | `accepted` | `rejected`.
  final String status;

  final String? merchantName;
  final double? merchantRating;
  final DateTime? createdAt;

  bool get isAccepted => status == 'accepted';
  bool get isSubmitted => status == 'submitted';

  factory Bid.fromJson(dynamic json) {
    final map = asMap(json);
    final merchant = asMapOrNull(map['merchant']);
    return Bid(
      id: asInt(map['id']),
      partRequestId: asInt(map['part_request_id']),
      merchantId: asInt(map['merchant_id']),
      price: asDouble(map['price']),
      condition: asString(map['condition']),
      availability: asString(map['availability']),
      photoPath: asStringOrNull(map['photo_path']),
      status: asString(map['status']),
      merchantName: asStringOrNull(map['merchant_name']) ??
          (merchant == null ? null : asStringOrNull(merchant['shop_name'])),
      merchantRating: asDoubleOrNull(map['merchant_rating']) ??
          (merchant == null ? null : asDoubleOrNull(merchant['avg_rating'])),
      createdAt: asDateTime(map['created_at']),
    );
  }
}
