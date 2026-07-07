import 'json.dart';

/// Mirrors the `merchant_profiles` table / resource (DATA_MODEL.md).
class MerchantProfile {
  const MerchantProfile({
    required this.id,
    required this.userId,
    required this.shopName,
    this.description,
    this.address,
    this.city,
    this.latitude,
    this.longitude,
    required this.avgRating,
    required this.ratingsCount,
  });

  final int id;
  final int userId;
  final String shopName;
  final String? description;
  final String? address;
  final String? city;
  final double? latitude;
  final double? longitude;
  final double avgRating;
  final int ratingsCount;

  factory MerchantProfile.fromJson(dynamic json) {
    final map = asMap(json);
    return MerchantProfile(
      id: asInt(map['id']),
      userId: asInt(map['user_id']),
      shopName: asString(map['shop_name']),
      description: asStringOrNull(map['description']),
      address: asStringOrNull(map['address']),
      city: asStringOrNull(map['city']),
      latitude: asDoubleOrNull(map['latitude']),
      longitude: asDoubleOrNull(map['longitude']),
      avgRating: asDouble(map['avg_rating']),
      ratingsCount: asInt(map['ratings_count']),
    );
  }
}
