import 'bid.dart';
import 'json.dart';
import 'vehicle.dart';

/// A customer's reverse-auction request (`part_requests`, UC-07 / FR-7.*).
/// Detail responses include the [bids] received.
class PartRequest {
  const PartRequest({
    required this.id,
    required this.customerId,
    this.categoryId,
    this.vehicleId,
    this.vin,
    required this.partName,
    this.description,
    this.photoPath,
    required this.status,
    this.expiresAt,
    this.createdAt,
    this.categoryName,
    this.vehicle,
    this.bids = const [],
    this.bidsCount = 0,
  });

  final int id;
  final int customerId;
  final int? categoryId;
  final int? vehicleId;
  final String? vin;
  final String partName;
  final String? description;
  final String? photoPath;

  /// `open` | `fulfilled` | `expired` | `closed`.
  final String status;
  final DateTime? expiresAt;
  final DateTime? createdAt;

  final String? categoryName;
  final Vehicle? vehicle;
  final List<Bid> bids;
  final int bidsCount;

  bool get isOpen => status == 'open';
  bool get isExpired => status == 'expired';
  int get effectiveBidsCount => bids.isNotEmpty ? bids.length : bidsCount;

  factory PartRequest.fromJson(dynamic json) {
    final map = asMap(json);
    final category = asMapOrNull(map['category']);
    return PartRequest(
      id: asInt(map['id']),
      customerId: asInt(map['customer_id']),
      categoryId: asIntOrNull(map['category_id']),
      vehicleId: asIntOrNull(map['vehicle_id']),
      vin: asStringOrNull(map['vin']),
      partName: asString(map['part_name']),
      description: asStringOrNull(map['description']),
      photoPath: asStringOrNull(map['photo_path']),
      status: asString(map['status']),
      expiresAt: asDateTime(map['expires_at']),
      createdAt: asDateTime(map['created_at']),
      categoryName: asStringOrNull(map['category_name']) ??
          (category == null ? null : asStringOrNull(category['name'])),
      vehicle: map['vehicle'] == null ? null : Vehicle.fromJson(map['vehicle']),
      bids: asList<Bid>(map['bids'], Bid.fromJson),
      bidsCount: asInt(map['bids_count']),
    );
  }
}
