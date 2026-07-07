import 'json.dart';

/// An in-app notification (mirrors the Laravel `notifications` table and the
/// FCM push, API_CONTRACT.md → `GET /notifications`).
class NotificationItem {
  const NotificationItem({
    required this.id,
    required this.type,
    required this.title,
    required this.body,
    this.data = const {},
    this.readAt,
    this.createdAt,
  });

  /// Laravel notification UUID (string, not int).
  final String id;
  final String type;
  final String title;
  final String body;

  /// Arbitrary payload — e.g. `{ "order_id": 12 }` for deep links.
  final Map<String, dynamic> data;
  final DateTime? readAt;
  final DateTime? createdAt;

  bool get isRead => readAt != null;

  int? get orderId => asIntOrNull(data['order_id']);
  int? get conversationId => asIntOrNull(data['conversation_id']);
  int? get partRequestId => asIntOrNull(data['part_request_id']);

  factory NotificationItem.fromJson(dynamic json) {
    final map = asMap(json);
    // Laravel stores the notification payload under `data`; some fields may be
    // promoted to the top level by a resource.
    final data = asMap(map['data']);
    return NotificationItem(
      id: asString(map['id']),
      type: asString(map['type'], _shortType(map)),
      title: asString(map['title']) .isNotEmpty
          ? asString(map['title'])
          : asString(data['title']),
      body: asString(map['body']).isNotEmpty
          ? asString(map['body'])
          : asString(data['body'] ?? data['message']),
      data: data,
      readAt: asDateTime(map['read_at']),
      createdAt: asDateTime(map['created_at']),
    );
  }

  static String _shortType(Map<String, dynamic> map) {
    final type = asStringOrNull(map['type']);
    if (type == null) return 'notification';
    final segments = type.split('\\');
    return segments.isEmpty ? type : segments.last;
  }
}
