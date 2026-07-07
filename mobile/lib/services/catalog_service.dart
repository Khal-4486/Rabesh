import '../core/api_client.dart';
import '../core/constants.dart';
import '../models/paginated.dart';
import '../models/part.dart';
import '../models/vin_decode_result.dart';

/// Filters accepted by `GET /parts` (API_CONTRACT.md, UC-04 / FR-4.*).
class PartFilters {
  const PartFilters({
    this.makeId,
    this.modelId,
    this.categoryId,
    this.condition,
    this.brand,
    this.minPrice,
    this.maxPrice,
    this.city,
    this.query,
    this.sort,
  });

  final int? makeId;
  final int? modelId;
  final int? categoryId;
  final String? condition;
  final String? brand;
  final double? minPrice;
  final double? maxPrice;
  final String? city;
  final String? query;

  /// One of [PartSort]: `price_asc` | `price_desc` | `rating` | `newest`.
  final String? sort;

  Map<String, dynamic> toQuery() => {
        'make_id': makeId,
        'model_id': modelId,
        'category_id': categoryId,
        'condition': condition,
        'brand': brand,
        'min_price': minPrice,
        'max_price': maxPrice,
        'city': city,
        'q': (query != null && query!.trim().isNotEmpty) ? query!.trim() : null,
        'sort': sort,
      };

  PartFilters copyWith({
    int? makeId,
    int? modelId,
    int? categoryId,
    String? condition,
    String? brand,
    double? minPrice,
    double? maxPrice,
    String? city,
    String? query,
    String? sort,
    bool clearMake = false,
    bool clearModel = false,
    bool clearCategory = false,
    bool clearCondition = false,
  }) {
    return PartFilters(
      makeId: clearMake ? null : (makeId ?? this.makeId),
      modelId: clearModel ? null : (modelId ?? this.modelId),
      categoryId: clearCategory ? null : (categoryId ?? this.categoryId),
      condition: clearCondition ? null : (condition ?? this.condition),
      brand: brand ?? this.brand,
      minPrice: minPrice ?? this.minPrice,
      maxPrice: maxPrice ?? this.maxPrice,
      city: city ?? this.city,
      query: query ?? this.query,
      sort: sort ?? this.sort,
    );
  }
}

/// Catalog browsing + VIN decode (API_CONTRACT.md → Customer catalog).
class CatalogService {
  CatalogService(this._api);

  final ApiClient _api;

  /// `GET /parts` — paginated browse/filter/sort.
  Future<Paginated<Part>> browse({
    PartFilters filters = const PartFilters(),
    int page = 1,
    int perPage = AppConstants.defaultPerPage,
  }) async {
    final query = <String, dynamic>{
      ...filters.toQuery(),
      'page': page,
      'per_page': perPage,
    };
    final data = await _api.get('/parts', query: query);
    return Paginated.fromJson<Part>(data, Part.fromJson);
  }

  /// `GET /parts/{id}` — full details incl. images, compatibility, merchant.
  Future<Part> details(int partId) async {
    final data = await _api.get('/parts/$partId');
    return Part.fromJson(data);
  }

  /// `GET /vin/{vin}` — decode a 17-char VIN to a vehicle + ranked parts.
  Future<VinDecodeResult> decodeVin(String vin) async {
    final normalized = vin.trim().toUpperCase();
    final data = await _api.get('/vin/$normalized');
    return VinDecodeResult.fromJson(data, requestedVin: normalized);
  }
}
