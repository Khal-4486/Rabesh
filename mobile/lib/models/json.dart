/// Small typed helpers for safely reading loosely-typed JSON coming off the API.
///
/// The Laravel API sends money as decimal *strings* and timestamps as ISO-8601
/// strings (API_CONTRACT.md), so these coercions keep the DTO `fromJson`
/// factories terse and null-safe.
library;

/// Casts a decoded JSON value to a `Map<String, dynamic>`, or an empty map.
Map<String, dynamic> asMap(dynamic value) {
  if (value is Map<String, dynamic>) return value;
  if (value is Map) return value.cast<String, dynamic>();
  return const {};
}

/// Reads [json]\[key] as a `Map<String, dynamic>`, or null if absent/not a map.
Map<String, dynamic>? asMapOrNull(dynamic value) {
  if (value is Map<String, dynamic>) return value;
  if (value is Map) return value.cast<String, dynamic>();
  return null;
}

/// Reads a JSON array, mapping each element with [item]. Non-lists yield `[]`.
List<T> asList<T>(dynamic value, T Function(dynamic e) item) {
  if (value is! List) return <T>[];
  return value.map(item).toList(growable: false);
}

/// Coerces to `int`, tolerating numeric strings and doubles. Returns [fallback]
/// when the value is null or unparseable.
int asInt(dynamic value, [int fallback = 0]) {
  if (value is int) return value;
  if (value is double) return value.toInt();
  if (value is String) return int.tryParse(value) ?? fallback;
  return fallback;
}

int? asIntOrNull(dynamic value) {
  if (value == null) return null;
  if (value is int) return value;
  if (value is double) return value.toInt();
  if (value is String) return int.tryParse(value);
  return null;
}

/// Coerces to `double`, tolerating decimal strings (the money format).
double asDouble(dynamic value, [double fallback = 0]) {
  if (value is double) return value;
  if (value is int) return value.toDouble();
  if (value is String) return double.tryParse(value) ?? fallback;
  return fallback;
}

double? asDoubleOrNull(dynamic value) {
  if (value == null) return null;
  if (value is double) return value;
  if (value is int) return value.toDouble();
  if (value is String) return double.tryParse(value);
  return null;
}

/// Reads a string, coercing numbers/bools to their textual form.
String asString(dynamic value, [String fallback = '']) {
  if (value is String) return value;
  if (value == null) return fallback;
  return value.toString();
}

String? asStringOrNull(dynamic value) {
  if (value == null) return null;
  if (value is String) return value;
  return value.toString();
}

/// Reads a boolean, tolerating `1/0` and `"true"/"false"`.
bool asBool(dynamic value, [bool fallback = false]) {
  if (value is bool) return value;
  if (value is num) return value != 0;
  if (value is String) {
    final v = value.toLowerCase();
    return v == 'true' || v == '1';
  }
  return fallback;
}

/// Parses an ISO-8601 timestamp, or null.
DateTime? asDateTime(dynamic value) {
  if (value is DateTime) return value;
  if (value is String && value.isNotEmpty) return DateTime.tryParse(value);
  return null;
}
