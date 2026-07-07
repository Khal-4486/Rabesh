import 'json.dart';
import 'message.dart';

/// A consultation thread (`conversations`, UC-08 / UC-18).
class Conversation {
  const Conversation({
    required this.id,
    required this.customerId,
    this.merchantId,
    this.specialistId,
    this.partId,
    this.subject,
    required this.isFlagged,
    this.lastMessageAt,
    this.lastMessagePreview,
    this.counterpartName,
    this.unreadCount = 0,
    this.latestMessage,
  });

  final int id;
  final int customerId;
  final int? merchantId;
  final int? specialistId;
  final int? partId;
  final String? subject;
  final bool isFlagged;
  final DateTime? lastMessageAt;

  /// Short preview text for the conversations list.
  final String? lastMessagePreview;

  /// Display name of the other participant, for list rows.
  final String? counterpartName;
  final int unreadCount;
  final Message? latestMessage;

  bool get hasUnread => unreadCount > 0;

  String get title {
    if (subject != null && subject!.isNotEmpty) return subject!;
    if (counterpartName != null && counterpartName!.isNotEmpty) {
      return counterpartName!;
    }
    return 'Conversation #$id';
  }

  factory Conversation.fromJson(dynamic json) {
    final map = asMap(json);
    final latest = map['latest_message'] ?? map['last_message'];
    return Conversation(
      id: asInt(map['id']),
      customerId: asInt(map['customer_id']),
      merchantId: asIntOrNull(map['merchant_id']),
      specialistId: asIntOrNull(map['specialist_id']),
      partId: asIntOrNull(map['part_id']),
      subject: asStringOrNull(map['subject']),
      isFlagged: asBool(map['is_flagged']),
      lastMessageAt: asDateTime(map['last_message_at']),
      lastMessagePreview: asStringOrNull(map['last_message_preview']),
      counterpartName: asStringOrNull(map['counterpart_name']),
      unreadCount: asInt(map['unread_count']),
      latestMessage: latest == null ? null : Message.fromJson(latest),
    );
  }
}
