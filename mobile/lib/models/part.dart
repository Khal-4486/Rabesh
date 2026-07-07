import 'json.dart';
import 'merchant_profile.dart';
import 'part_image.dart';
import 'vehicle.dart';

/// A catalog listing. Mirrors the `parts` table and the `GET /parts/{id}`
/// resource (DATA_MODEL.md, UC-05 / FR-5.*). List responses carry a lighter
/// projection; detail responses include images, compatibility and merchant.
class Part {
  const Part({
    required this.id,
    required this.merchantId,
    this.categoryId,
    required this.title,
    required this.slug,
    this.description,
    required this.condition,
    this.oemNumber,
    this.brand,
    required this.price,
    required this.currency,
    required this.stock,
    required this.status,
    this.city,
    this.latitude,
    this.longitude,
    required this.viewsCount,
    this.isFavorite = false,
    this.images = const [],
    this.compatibleVehicles = const [],
    this.merchant,
    this.categoryName,
    this.createdAt,
  });

  final int id;
  final int merchantId;
  final int? categoryId;
  final String title;
  final String slug;
  final String? description;

  /// `new` | `used` | `refurbished`.
  final String condition;
  final String? oemNumber;
  final String? brand;

  /// Money as a double parsed from the API's decimal string.
  final double price;
  final String currency;
  final int stock;

  /// `pending` | `active` | `rejected` | `sold` | `out_of_stock`.
  final String status;
  final String? city;
  final double? latitude;
  final double? longitude;
  final int viewsCount;

  /// Whether the current customer has favorited this part (when authenticated).
  final bool isFavorite;

  final List<PartImage> images;
  final List<Vehicle> compatibleVehicles;

  /// Seller info (merchant profile) when eager-loaded on detail views.
  final MerchantProfile? merchant;
  final String? categoryName;
  final DateTime? createdAt;

  bool get inStock => stock > 0;
  bool get isActive => status == 'active';

  /// Best image URL for a thumbnail: the primary image, else the first, else null.
  String? get primaryImageUrl {
    if (images.isEmpty) return null;
    final primary = images.where((i) => i.isPrimary);
    return (primary.isNotEmpty ? primary.first : images.first).displayUrl;
  }

  factory Part.fromJson(dynamic json) {
    final map = asMap(json);
    return Part(
      id: asInt(map['id']),
      merchantId: asInt(map['merchant_id']),
      categoryId: asIntOrNull(map['category_id']),
      title: asString(map['title']),
      slug: asString(map['slug']),
      description: asStringOrNull(map['description']),
      condition: asString(map['condition']),
      oemNumber: asStringOrNull(map['oem_number']),
      brand: asStringOrNull(map['brand']),
      price: asDouble(map['price']),
      currency: asString(map['currency'], 'LYD'),
      stock: asInt(map['stock']),
      status: asString(map['status']),
      city: asStringOrNull(map['city']),
      latitude: asDoubleOrNull(map['latitude']),
      longitude: asDoubleOrNull(map['longitude']),
      viewsCount: asInt(map['views_count']),
      isFavorite: asBool(map['is_favorite']),
      images: asList<PartImage>(map['images'], PartImage.fromJson),
      compatibleVehicles: asList<Vehicle>(
        map['compatible_vehicles'] ?? map['compatibilities'],
        Vehicle.fromJson,
      ),
      merchant: map['merchant'] == null
          ? null
          : MerchantProfile.fromJson(map['merchant']),
      categoryName: _categoryName(map),
      createdAt: asDateTime(map['created_at']),
    );
  }

  static String? _categoryName(Map<String, dynamic> map) {
    final direct = asStringOrNull(map['category_name']);
    if (direct != null) return direct;
    final nested = asMapOrNull(map['category']);
    return nested == null ? null : asStringOrNull(nested['name']);
  }

  Part copyWith({bool? isFavorite}) {
    return Part(
      id: id,
      merchantId: merchantId,
      categoryId: categoryId,
      title: title,
      slug: slug,
      description: description,
      condition: condition,
      oemNumber: oemNumber,
      brand: brand,
      price: price,
      currency: currency,
      stock: stock,
      status: status,
      city: city,
      latitude: latitude,
      longitude: longitude,
      viewsCount: viewsCount,
      isFavorite: isFavorite ?? this.isFavorite,
      images: images,
      compatibleVehicles: compatibleVehicles,
      merchant: merchant,
      categoryName: categoryName,
      createdAt: createdAt,
    );
  }
}
