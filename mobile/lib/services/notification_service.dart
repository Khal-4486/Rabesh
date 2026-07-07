import '../core/api_client.dart';
import '../models/notification_item.dart';
import '../models/paginated.dart';

/// In-app notification feed, mirroring FCM pushes
/// (API_CONTRACT.md → Notifications).
class NotificationService {
  NotificationService(this._api);

  final ApiClient _api;

  /// `GET /notifications` — the feed (paginated).
  Future<Paginated<NotificationItem>> feed({
    int page = 1,
    int perPage = 20,
  }) async {
    final data = await _api.get('/notifications', query: {
      'page': page,
      'per_page': perPage,
    });
    return Paginated.fromJson<NotificationItem>(
      data,
      NotificationItem.fromJson,
    );
  }

  /// `POST /notifications/{id}/read` — mark a single notification read.
  Future<void> markRead(String id) async {
    await _api.post('/notifications/$id/read');
  }
}
