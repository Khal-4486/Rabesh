import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:intl/intl.dart';

import '../../core/router.dart';
import '../../l10n/app_localizations.dart';
import '../../models/notification_item.dart';
import '../../models/paginated.dart';
import '../../providers.dart';
import '../../shared/widgets/widgets.dart';

/// The in-app notification feed (mirrors FCM pushes, API_CONTRACT.md →
/// Notifications). Tapping a notification marks it read and deep-links to the
/// related order / conversation / part request when the payload carries an id.
final _notificationsProvider =
    FutureProvider.autoDispose<List<NotificationItem>>((ref) async {
  final Paginated<NotificationItem> page =
      await ref.watch(notificationServiceProvider).feed(perPage: 50);
  return page.items;
});

class NotificationsScreen extends ConsumerWidget {
  const NotificationsScreen({super.key});

  Future<void> _open(
    BuildContext context,
    WidgetRef ref,
    NotificationItem item,
  ) async {
    if (!item.isRead) {
      try {
        await ref.read(notificationServiceProvider).markRead(item.id);
        ref.invalidate(_notificationsProvider);
      } catch (_) {
        // Non-critical.
      }
    }
    if (!context.mounted) return;

    if (item.orderId != null) {
      context.pushNamed(
        AppRoute.orderTracking.name,
        pathParameters: {'orderId': item.orderId.toString()},
      );
    } else if (item.conversationId != null) {
      context.pushNamed(
        AppRoute.chatThread.name,
        pathParameters: {'conversationId': item.conversationId.toString()},
      );
    } else if (item.partRequestId != null) {
      context.pushNamed(
        AppRoute.partRequestDetail.name,
        pathParameters: {'requestId': item.partRequestId.toString()},
      );
    }
  }

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final l10n = AppLocalizations.of(context);
    final notifications = ref.watch(_notificationsProvider);

    return Scaffold(
      appBar: AppBar(title: Text(l10n.notificationsTitle)),
      body: AsyncValueView<List<NotificationItem>>(
        value: notifications,
        onRetry: () => ref.invalidate(_notificationsProvider),
        data: (items) {
          if (items.isEmpty) {
            return EmptyView(
              icon: Icons.notifications_off_outlined,
              title: l10n.notificationsEmpty,
            );
          }
          return RefreshIndicator(
            onRefresh: () async {
              ref.invalidate(_notificationsProvider);
              await ref.read(_notificationsProvider.future);
            },
            child: ListView.separated(
              itemCount: items.length,
              separatorBuilder: (_, __) => const Divider(height: 1),
              itemBuilder: (context, i) => _NotificationTile(
                item: items[i],
                onTap: () => _open(context, ref, items[i]),
              ),
            ),
          );
        },
      ),
    );
  }
}

class _NotificationTile extends StatelessWidget {
  const _NotificationTile({required this.item, required this.onTap});

  final NotificationItem item;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    final scheme = Theme.of(context).colorScheme;
    final locale = Localizations.localeOf(context).toString();
    final created = item.createdAt;

    return ListTile(
      onTap: onTap,
      leading: CircleAvatar(
        backgroundColor: item.isRead
            ? scheme.surfaceContainerHighest
            : scheme.primaryContainer,
        child: Icon(
          _iconFor(item),
          color: item.isRead ? scheme.onSurfaceVariant : scheme.onPrimaryContainer,
        ),
      ),
      title: Text(
        item.title.isEmpty ? item.type : item.title,
        style: Theme.of(context).textTheme.titleSmall?.copyWith(
              fontWeight: item.isRead ? FontWeight.w500 : FontWeight.w700,
            ),
      ),
      subtitle: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          if (item.body.isNotEmpty) Text(item.body),
          if (created != null)
            Padding(
              padding: const EdgeInsets.only(top: 2),
              child: Text(
                DateFormat.yMMMd(locale).add_jm().format(created.toLocal()),
                style: Theme.of(context).textTheme.labelSmall?.copyWith(
                      color: scheme.onSurfaceVariant,
                    ),
              ),
            ),
        ],
      ),
      isThreeLine: item.body.isNotEmpty,
      trailing: item.isRead
          ? null
          : Container(
              width: 10,
              height: 10,
              decoration: BoxDecoration(
                color: scheme.primary,
                shape: BoxShape.circle,
              ),
            ),
    );
  }

  IconData _iconFor(NotificationItem item) {
    if (item.orderId != null) return Icons.local_shipping_outlined;
    if (item.conversationId != null) return Icons.chat_bubble_outline_rounded;
    if (item.partRequestId != null) return Icons.gavel_outlined;
    return Icons.notifications_none_rounded;
  }
}
