import 'json.dart';

/// A single chat message (`messages`, FR-8.1 / FR-8.2).
class Message {
  const Message({
    required this.id,
    required this.conversationId,
    required this.senderId,
    this.body,
    this.imagePath,
    this.imageUrl,
    this.readAt,
    this.createdAt,
    this.senderName,
  });

  final int id;
  final int conversationId;
  final int senderId;
  final String? body;
  final String? imagePath;
  final String? imageUrl;
  final DateTime? readAt;
  final DateTime? createdAt;
  final String? senderName;

  bool get isRead => readAt != null;
  bool get hasImage =>
      (imageUrl != null && imageUrl!.isNotEmpty) ||
      (imagePath != null && imagePath!.isNotEmpty);
  String? get displayImageUrl =>
      (imageUrl != null && imageUrl!.isNotEmpty) ? imageUrl : imagePath;

  /// True when [userId] authored this message (right-aligned in the thread).
  bool isMine(int userId) => senderId == userId;

  factory Message.fromJson(dynamic json) {
    final map = asMap(json);
    final sender = asMapOrNull(map['sender']);
    return Message(
      id: asInt(map['id']),
      conversationId: asInt(map['conversation_id']),
      senderId: asInt(map['sender_id']),
      body: asStringOrNull(map['body']),
      imagePath: asStringOrNull(map['image_path']),
      imageUrl: asStringOrNull(map['image_url']),
      readAt: asDateTime(map['read_at']),
      createdAt: asDateTime(map['created_at']),
      senderName: asStringOrNull(map['sender_name']) ??
          (sender == null ? null : asStringOrNull(sender['name'])),
    );
  }
}
