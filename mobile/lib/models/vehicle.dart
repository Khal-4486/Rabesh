import 'json.dart';

/// A vehicle make (`vehicle_makes`).
class VehicleMake {
  const VehicleMake({
    required this.id,
    required this.name,
    this.country,
  });

  final int id;
  final String name;
  final String? country;

  factory VehicleMake.fromJson(dynamic json) {
    final map = asMap(json);
    return VehicleMake(
      id: asInt(map['id']),
      name: asString(map['name']),
      country: asStringOrNull(map['country']),
    );
  }
}

/// A vehicle model (`vehicle_models`).
class VehicleModel {
  const VehicleModel({
    required this.id,
    required this.makeId,
    required this.name,
  });

  final int id;
  final int makeId;
  final String name;

  factory VehicleModel.fromJson(dynamic json) {
    final map = asMap(json);
    return VehicleModel(
      id: asInt(map['id']),
      makeId: asInt(map['make_id']),
      name: asString(map['name']),
    );
  }
}

/// A decoded vehicle identity (`vehicles`). Returned nested inside compatible
/// parts and VIN decode results.
class Vehicle {
  const Vehicle({
    required this.id,
    required this.makeId,
    required this.modelId,
    required this.year,
    required this.engine,
    this.bodyType,
    this.make,
    this.model,
  });

  final int id;
  final int makeId;
  final int modelId;
  final int year;
  final String engine;
  final String? bodyType;

  /// Optionally-eager make/model names for display.
  final String? make;
  final String? model;

  /// A human label, e.g. "Toyota Corolla 2016 1.8L".
  String get label {
    final parts = <String>[
      if (make != null && make!.isNotEmpty) make!,
      if (model != null && model!.isNotEmpty) model!,
      if (year > 0) year.toString(),
      if (engine.isNotEmpty) engine,
    ];
    return parts.join(' ');
  }

  factory Vehicle.fromJson(dynamic json) {
    final map = asMap(json);
    return Vehicle(
      id: asInt(map['id']),
      makeId: asInt(map['make_id']),
      modelId: asInt(map['model_id']),
      year: asInt(map['year']),
      engine: asString(map['engine']),
      bodyType: asStringOrNull(map['body_type']),
      make: _nestedName(map['make']) ?? asStringOrNull(map['make_name']),
      model: _nestedName(map['model']) ?? asStringOrNull(map['model_name']),
    );
  }

  static String? _nestedName(dynamic value) {
    final map = asMapOrNull(value);
    return map == null ? null : asStringOrNull(map['name']);
  }
}
