import 'json.dart';

/// Mirrors `part_images`. Each part has ≥1 image; exactly one is primary
/// (DATA_MODEL.md, FR-12.3).
class PartImage {
  const PartImage({
    required this.id,
    required this.partId,
    required this.path,
    required this.isPrimary,
    this.url,
  });

  final int id;
  final int partId;

  /// Storage-relative path.
  final String path;
  final bool isPrimary;

  /// Fully-qualified URL when the resource provides one; falls back to [path].
  final String? url;

  String get displayUrl => (url != null && url!.isNotEmpty) ? url! : path;

  factory PartImage.fromJson(dynamic json) {
    final map = asMap(json);
    return PartImage(
      id: asInt(map['id']),
      partId: asInt(map['part_id']),
      path: asString(map['path']),
      isPrimary: asBool(map['is_primary']),
      url: asStringOrNull(map['url']),
    );
  }
}
