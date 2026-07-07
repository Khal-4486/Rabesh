import 'json.dart';
import 'part.dart';
import 'vehicle.dart';

/// Result of `GET /vin/{vin}` — the decoded vehicle plus compatible parts
/// ranked by relevance (UC-03 / FR-3.*).
class VinDecodeResult {
  const VinDecodeResult({
    required this.vin,
    this.vehicle,
    this.compatibleParts = const [],
  });

  final String vin;
  final Vehicle? vehicle;
  final List<Part> compatibleParts;

  bool get decoded => vehicle != null;

  factory VinDecodeResult.fromJson(dynamic json, {String? requestedVin}) {
    final map = asMap(json);
    return VinDecodeResult(
      vin: asString(map['vin'], requestedVin ?? ''),
      vehicle: map['vehicle'] == null ? null : Vehicle.fromJson(map['vehicle']),
      compatibleParts: asList<Part>(
        map['parts'] ?? map['compatible_parts'],
        Part.fromJson,
      ),
    );
  }
}
