import 'package:dio/dio.dart';

import '../core/api_client.dart';
import '../models/conversation.dart';
import '../models/message.dart';

/// Consultation chat (API_CONTRACT.md → Consultation chat, UC-08 / FR-8.*).
class ChatService {
  ChatService(this._api);

  final ApiClient _api;

  /// `GET /conversations` — the current user's conversations.
  Future<List<Conversation>> conversations() async {
    final data = await _api.get('/conversations');
    if (data is! List) return const [];
    return data.map(Conversation.fromJson).toList(growable: false);
  }

  /// `POST /conversations` — start a thread with a merchant or specialist,
  /// optionally about a specific part.
  Future<Conversation> startConversation({
    int? merchantId,
    int? specialistId,
    int? partId,
    String? subject,
  }) async {
    final data = await _api.post('/conversations', body: {
      'merchant_id': merchantId,
      'specialist_id': specialistId,
      'part_id': partId,
      'subject': subject,
    });
    return Conversation.fromJson(data);
  }

  /// `GET /conversations/{id}/messages` — full history (FR-8.3).
  Future<List<Message>> messages(int conversationId) async {
    final data = await _api.get('/conversations/$conversationId/messages');
    if (data is! List) return const [];
    return data.map(Message.fromJson).toList(growable: false);
  }

  /// `POST /conversations/{id}/messages` — send a text and/or image message
  /// (FR-8.1 / FR-8.2). [imagePath] is an optional local file path.
  Future<Message> sendMessage({
    required int conversationId,
    String? body,
    String? imagePath,
  }) async {
    if (imagePath == null) {
      final data = await _api.post(
        '/conversations/$conversationId/messages',
        body: {if (body != null) 'body': body},
      );
      return Message.fromJson(data);
    }

    final data = await _api.upload(
      '/conversations/$conversationId/messages',
      fields: {if (body != null) 'body': body},
      files: {'image': await MultipartFile.fromFile(imagePath)},
    );
    return Message.fromJson(data);
  }

  /// `POST /conversations/{id}/read` — mark the thread read.
  Future<void> markRead(int conversationId) async {
    await _api.post('/conversations/$conversationId/read');
  }
}
