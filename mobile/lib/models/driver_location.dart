import 'json.dart';

/// A live driver position sample (`driver_locations`, FR-9.3 / FR-15.3).
class DriverLocation {
  const DriverLocation({
    required this.id,
    required this.orderId,
    required this.driverId,
    required this.latitude,
    required this.longitude,
    this.recordedAt,
  });

  final int id;
  final int orderId;
  final int driverId;
  final double latitude;
  final double longitude;
  final DateTime? recordedAt;

  factory DriverLocation.fromJson(dynamic json) {
    final map = asMap(json);
    return DriverLocation(
      id: asInt(map['id']),
      orderId: asInt(map['order_id']),
      driverId: asInt(map['driver_id']),
      latitude: asDouble(map['latitude']),
      longitude: asDouble(map['longitude']),
      recordedAt: asDateTime(map['recorded_at']),
    );
  }
}
