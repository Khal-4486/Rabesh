import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:intl/intl.dart';

import '../../core/router.dart';
import '../../l10n/app_localizations.dart';
import '../../models/part_request.dart';
import '../../shared/widgets/widgets.dart';
import 'customer_providers.dart';
import 'widgets/request_status_chip.dart';

/// The customer's reverse-auction requests (UC-07 / FR-7.*). Lists each request
/// with its status and bid count, and offers a FAB to post a new request.
class PartRequestsListScreen extends ConsumerWidget {
  const PartRequestsListScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final l10n = AppLocalizations.of(context);
    final requests = ref.watch(partRequestsProvider);

    return Scaffold(
      appBar: AppBar(title: Text(l10n.requestsTitle)),
      floatingActionButton: FloatingActionButton.extended(
        onPressed: () => context.pushNamed(AppRoute.createPartRequest.name),
        icon: const Icon(Icons.add_rounded),
        label: Text(l10n.requestCreate),
      ),
      body: AsyncValueView<List<PartRequest>>(
        value: requests,
        onRetry: () => ref.invalidate(partRequestsProvider),
        data: (requests) {
          if (requests.isEmpty) {
            return EmptyView(
              icon: Icons.gavel_outlined,
              title: l10n.requestsEmpty,
              actionLabel: l10n.requestCreate,
              onAction: () => context.pushNamed(AppRoute.createPartRequest.name),
            );
          }
          return RefreshIndicator(
            onRefresh: () async {
              ref.invalidate(partRequestsProvider);
              await ref.read(partRequestsProvider.future);
            },
            child: ListView.separated(
              padding: const EdgeInsets.fromLTRB(16, 16, 16, 88),
              itemCount: requests.length,
              separatorBuilder: (_, __) => const SizedBox(height: 12),
              itemBuilder: (context, i) =>
                  _RequestCard(request: requests[i]),
            ),
          );
        },
      ),
    );
  }
}

class _RequestCard extends StatelessWidget {
  const _RequestCard({required this.request});

  final PartRequest request;

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context);
    final scheme = Theme.of(context).colorScheme;
    final locale = Localizations.localeOf(context).toString();

    return Card(
      child: InkWell(
        onTap: () => context.pushNamed(
          AppRoute.partRequestDetail.name,
          pathParameters: {'requestId': request.id.toString()},
        ),
        child: Padding(
          padding: const EdgeInsets.all(16),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Row(
                children: [
                  Expanded(
                    child: Text(
                      request.partName,
                      style: Theme.of(context).textTheme.titleSmall?.copyWith(
                            fontWeight: FontWeight.w700,
                          ),
                    ),
                  ),
                  RequestStatusChip(status: request.status),
                ],
              ),
              if (request.vehicle != null &&
                  request.vehicle!.label.isNotEmpty) ...[
                const SizedBox(height: 6),
                Row(
                  children: [
                    Icon(Icons.directions_car_outlined,
                        size: 15, color: scheme.onSurfaceVariant),
                    const SizedBox(width: 4),
                    Expanded(
                      child: Text(
                        request.vehicle!.label,
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                        style: Theme.of(context).textTheme.bodySmall?.copyWith(
                              color: scheme.onSurfaceVariant,
                            ),
                      ),
                    ),
                  ],
                ),
              ],
              const SizedBox(height: 10),
              Row(
                children: [
                  Icon(Icons.local_offer_outlined,
                      size: 16, color: scheme.primary),
                  const SizedBox(width: 4),
                  Text(
                    l10n.requestBidsCount(request.effectiveBidsCount),
                    style: Theme.of(context).textTheme.bodyMedium?.copyWith(
                          color: scheme.primary,
                          fontWeight: FontWeight.w600,
                        ),
                  ),
                  const Spacer(),
                  if (request.expiresAt != null)
                    Text(
                      l10n.requestExpiresOn(
                        DateFormat.yMMMd(locale).format(
                          request.expiresAt!.toLocal(),
                        ),
                      ),
                      style: Theme.of(context).textTheme.labelSmall?.copyWith(
                            color: scheme.onSurfaceVariant,
                          ),
                    ),
                ],
              ),
            ],
          ),
        ),
      ),
    );
  }
}
