import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:intl/intl.dart';

import '../../core/router.dart';
import '../../l10n/app_localizations.dart';
import '../../models/conversation.dart';
import '../../shared/widgets/widgets.dart';
import 'customer_providers.dart';

/// The customer's consultation threads (UC-08). Each row shows the counterpart,
/// a message preview, the last-activity time and an unread badge; tapping opens
/// the thread.
class ConversationsListScreen extends ConsumerWidget {
  const ConversationsListScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final l10n = AppLocalizations.of(context);
    final conversations = ref.watch(conversationsProvider);

    return Scaffold(
      appBar: AppBar(title: Text(l10n.chatTitle)),
      body: AsyncValueView<List<Conversation>>(
        value: conversations,
        onRetry: () => ref.invalidate(conversationsProvider),
        data: (conversations) {
          if (conversations.isEmpty) {
            return EmptyView(
              icon: Icons.forum_outlined,
              title: l10n.chatEmpty,
            );
          }
          return RefreshIndicator(
            onRefresh: () async {
              ref.invalidate(conversationsProvider);
              await ref.read(conversationsProvider.future);
            },
            child: ListView.separated(
              padding: const EdgeInsets.symmetric(vertical: 8),
              itemCount: conversations.length,
              separatorBuilder: (_, __) => const Divider(height: 1, indent: 72),
              itemBuilder: (context, i) =>
                  _ConversationTile(conversation: conversations[i]),
            ),
          );
        },
      ),
    );
  }
}

class _ConversationTile extends StatelessWidget {
  const _ConversationTile({required this.conversation});

  final Conversation conversation;

  String _preview() {
    final preview = conversation.lastMessagePreview;
    if (preview != null && preview.isNotEmpty) return preview;
    final latest = conversation.latestMessage;
    if (latest != null) {
      if (latest.body != null && latest.body!.isNotEmpty) return latest.body!;
      if (latest.hasImage) return '📷';
    }
    return '';
  }

  @override
  Widget build(BuildContext context) {
    final scheme = Theme.of(context).colorScheme;
    final locale = Localizations.localeOf(context).toString();
    final time = conversation.lastMessageAt;
    final unread = conversation.hasUnread;

    return ListTile(
      contentPadding: const EdgeInsets.symmetric(horizontal: 16, vertical: 4),
      leading: CircleAvatar(
        radius: 24,
        backgroundColor: scheme.primaryContainer,
        child: Icon(Icons.storefront_rounded, color: scheme.onPrimaryContainer),
      ),
      title: Text(
        conversation.title,
        maxLines: 1,
        overflow: TextOverflow.ellipsis,
        style: Theme.of(context).textTheme.titleSmall?.copyWith(
              fontWeight: unread ? FontWeight.w800 : FontWeight.w600,
            ),
      ),
      subtitle: Text(
        _preview(),
        maxLines: 1,
        overflow: TextOverflow.ellipsis,
        style: Theme.of(context).textTheme.bodySmall?.copyWith(
              color: unread ? scheme.onSurface : scheme.onSurfaceVariant,
              fontWeight: unread ? FontWeight.w600 : FontWeight.w400,
            ),
      ),
      trailing: Column(
        mainAxisAlignment: MainAxisAlignment.center,
        crossAxisAlignment: CrossAxisAlignment.end,
        children: [
          if (time != null)
            Text(
              DateFormat.Md(locale).add_jm().format(time.toLocal()),
              style: Theme.of(context).textTheme.labelSmall?.copyWith(
                    color: scheme.onSurfaceVariant,
                  ),
            ),
          const SizedBox(height: 4),
          if (unread)
            Container(
              padding: const EdgeInsets.symmetric(horizontal: 7, vertical: 2),
              decoration: BoxDecoration(
                color: scheme.primary,
                borderRadius: BorderRadius.circular(999),
              ),
              child: Text(
                '${conversation.unreadCount}',
                style: Theme.of(context).textTheme.labelSmall?.copyWith(
                      color: scheme.onPrimary,
                      fontWeight: FontWeight.w700,
                    ),
              ),
            )
          else
            const SizedBox(height: 16),
        ],
      ),
      onTap: () => context.pushNamed(
        AppRoute.chatThread.name,
        pathParameters: {'conversationId': conversation.id.toString()},
      ),
    );
  }
}
