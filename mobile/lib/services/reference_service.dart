import '../core/api_client.dart';
import '../models/category.dart';
import '../models/vehicle.dart';

/// Reference data endpoints (API_CONTRACT.md → Reference data): the category
/// tree and the vehicle make/model lists used by search and part requests.
class ReferenceService {
  ReferenceService(this._api);

  final ApiClient _api;

  /// `GET /categories` — the category tree (roots with nested children).
  Future<List<Category>> categories() async {
    final data = await _api.get('/categories');
    return _list(data, Category.fromJson);
  }

  /// `GET /makes` — all vehicle makes.
  Future<List<VehicleMake>> makes() async {
    final data = await _api.get('/makes');
    return _list(data, VehicleMake.fromJson);
  }

  /// `GET /makes/{make}/models` — models for a make.
  Future<List<VehicleModel>> models(int makeId) async {
    final data = await _api.get('/makes/$makeId/models');
    return _list(data, VehicleModel.fromJson);
  }

  static List<T> _list<T>(dynamic data, T Function(dynamic) fromJson) {
    if (data is! List) return <T>[];
    return data.map(fromJson).toList(growable: false);
  }
}
