import 'json.dart';

/// A buyer-protection return/dispute (`return_requests`, UC-10 / FR-10.*).
class ReturnRequest {
  const ReturnRequest({
    required this.id,
    required this.orderId,
    required this.customerId,
    required this.reason,
    this.description,
    required this.status,
    this.resolvedById,
    this.resolutionNote,
    this.imageUrls = const [],
    this.createdAt,
  });

  final int id;
  final int orderId;
  final int customerId;
  final String reason;
  final String? description;

  /// `under_review` | `approved` | `rejected`.
  final String status;
  final int? resolvedById;
  final String? resolutionNote;
  final List<String> imageUrls;
  final DateTime? createdAt;

  bool get isUnderReview => status == 'under_review';
  bool get isApproved => status == 'approved';

  factory ReturnRequest.fromJson(dynamic json) {
    final map = asMap(json);
    return ReturnRequest(
      id: asInt(map['id']),
      orderId: asInt(map['order_id']),
      customerId: asInt(map['customer_id']),
      reason: asString(map['reason']),
      description: asStringOrNull(map['description']),
      status: asString(map['status']),
      resolvedById: asIntOrNull(map['resolved_by']),
      resolutionNote: asStringOrNull(map['resolution_note']),
      imageUrls: _imageUrls(map['images']),
      createdAt: asDateTime(map['created_at']),
    );
  }

  static List<String> _imageUrls(dynamic value) {
    if (value is! List) return const [];
    return value
        .map((e) {
          if (e is String) return e;
          final map = asMapOrNull(e);
          return map == null
              ? null
              : (asStringOrNull(map['url']) ?? asStringOrNull(map['path']));
        })
        .whereType<String>()
        .toList(growable: false);
  }
}
