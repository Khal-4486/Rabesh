import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../core/api_client.dart';
import '../../core/constants.dart';
import '../../core/router.dart';
import '../../l10n/app_localizations.dart';
import '../../models/bid.dart';
import '../../models/part_request.dart';
import '../../providers.dart';
import '../../shared/widgets/widgets.dart';
import 'customer_providers.dart';
import 'widgets/rating_stars.dart';
import 'widgets/request_status_chip.dart';

/// A single part request with the bids received (FR-7.3). The customer reviews
/// each merchant offer (price, condition, availability, rating) and accepts one,
/// which creates an order server-side (FR-7.4) and routes to its tracking.
class PartRequestDetailScreen extends ConsumerStatefulWidget {
  const PartRequestDetailScreen({super.key, required this.requestId});

  final int requestId;

  @override
  ConsumerState<PartRequestDetailScreen> createState() =>
      _PartRequestDetailScreenState();
}

class _PartRequestDetailScreenState
    extends ConsumerState<PartRequestDetailScreen> {
  int? _acceptingBidId;

  Future<void> _acceptBid(Bid bid) async {
    final l10n = AppLocalizations.of(context);
    final confirmed = await showDialog<bool>(
      context: context,
      builder: (dialogContext) => AlertDialog(
        title: Text(l10n.requestAcceptBid),
        content: Text(
          '${bid.merchantName ?? ''}\n'
          '${formatPrice(context, bid.price)}',
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.of(dialogContext).pop(false),
            child: Text(l10n.commonCancel),
          ),
          FilledButton(
            onPressed: () => Navigator.of(dialogContext).pop(true),
            child: Text(l10n.commonConfirm),
          ),
        ],
      ),
    );
    if (confirmed != true) return;

    setState(() => _acceptingBidId = bid.id);
    try {
      final order = await ref.read(partRequestServiceProvider).acceptBid(
            requestId: widget.requestId,
            bidId: bid.id,
          );
      ref.invalidate(partRequestProvider(widget.requestId));
      ref.invalidate(partRequestsProvider);
      ref.invalidate(ordersProvider);
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(l10n.requestBidAccepted)),
      );
      context.pushReplacementNamed(
        AppRoute.orderTracking.name,
        pathParameters: {'orderId': order.id.toString()},
      );
    } on ApiException catch (e) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(e.message),
          backgroundColor: Theme.of(context).colorScheme.error,
        ),
      );
    } finally {
      if (mounted) setState(() => _acceptingBidId = null);
    }
  }

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context);
    final request = ref.watch(partRequestProvider(widget.requestId));

    return Scaffold(
      appBar: AppBar(title: Text(l10n.requestsTitle)),
      body: AsyncValueView<PartRequest>(
        value: request,
        onRetry: () => ref.invalidate(partRequestProvider(widget.requestId)),
        data: (request) => RefreshIndicator(
          onRefresh: () async {
            ref.invalidate(partRequestProvider(widget.requestId));
            await ref.read(partRequestProvider(widget.requestId).future);
          },
          child: ListView(
            padding: const EdgeInsets.all(16),
            children: [
              _RequestSummary(request: request),
              const SizedBox(height: 20),
              Row(
                children: [
                  Text(
                    l10n.requestBids,
                    style: Theme.of(context).textTheme.titleMedium?.copyWith(
                          fontWeight: FontWeight.w700,
                        ),
                  ),
                  const SizedBox(width: 8),
                  Text(
                    '(${request.bids.length})',
                    style: Theme.of(context).textTheme.titleMedium?.copyWith(
                          color: Theme.of(context).colorScheme.onSurfaceVariant,
                        ),
                  ),
                ],
              ),
              const SizedBox(height: 12),
              if (request.bids.isEmpty)
                EmptyView(
                  icon: Icons.local_offer_outlined,
                  title: l10n.requestBidsCount(0),
                )
              else
                for (final bid in request.bids)
                  Padding(
                    padding: const EdgeInsets.only(bottom: 12),
                    child: _BidCard(
                      bid: bid,
                      // Only an open request with a still-submitted bid is
                      // acceptable; a fulfilled request locks the rest.
                      canAccept: request.isOpen && bid.isSubmitted,
                      accepting: _acceptingBidId == bid.id,
                      disabled: _acceptingBidId != null,
                      onAccept: () => _acceptBid(bid),
                    ),
                  ),
            ],
          ),
        ),
      ),
    );
  }
}

class _RequestSummary extends StatelessWidget {
  const _RequestSummary({required this.request});

  final PartRequest request;

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context);
    final scheme = Theme.of(context).colorScheme;

    return Card(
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
                    style: Theme.of(context).textTheme.titleMedium?.copyWith(
                          fontWeight: FontWeight.w700,
                        ),
                  ),
                ),
                RequestStatusChip(status: request.status),
              ],
            ),
            if (request.vehicle != null &&
                request.vehicle!.label.isNotEmpty) ...[
              const SizedBox(height: 8),
              _MetaRow(
                icon: Icons.directions_car_outlined,
                text: request.vehicle!.label,
              ),
            ],
            if (request.vin != null && request.vin!.isNotEmpty)
              _MetaRow(icon: Icons.tag_rounded, text: request.vin!),
            if (request.categoryName != null &&
                request.categoryName!.isNotEmpty)
              _MetaRow(
                  icon: Icons.category_outlined, text: request.categoryName!),
            if (request.description != null &&
                request.description!.isNotEmpty) ...[
              const SizedBox(height: 12),
              Text(
                request.description!,
                style: Theme.of(context).textTheme.bodyMedium?.copyWith(
                      color: scheme.onSurfaceVariant,
                      height: 1.4,
                    ),
              ),
            ],
            if (request.photoPath != null && request.photoPath!.isNotEmpty) ...[
              const SizedBox(height: 12),
              ClipRRect(
                borderRadius: BorderRadius.circular(12),
                child: AspectRatio(
                  aspectRatio: 16 / 9,
                  child: Image.network(
                    request.photoPath!,
                    fit: BoxFit.cover,
                    errorBuilder: (_, __, ___) => Container(
                      color: scheme.surfaceContainerHighest,
                      child: const Icon(Icons.broken_image_outlined),
                    ),
                  ),
                ),
              ),
            ],
            if (!request.isOpen) ...[
              const SizedBox(height: 12),
              Text(
                l10n.isRtl
                    ? 'هذا الطلب لم يعد مفتوحًا للعروض.'
                    : 'This request is no longer open for bids.',
                style: Theme.of(context).textTheme.bodySmall?.copyWith(
                      color: scheme.onSurfaceVariant,
                    ),
              ),
            ],
          ],
        ),
      ),
    );
  }
}

class _MetaRow extends StatelessWidget {
  const _MetaRow({required this.icon, required this.text});

  final IconData icon;
  final String text;

  @override
  Widget build(BuildContext context) {
    final scheme = Theme.of(context).colorScheme;
    return Padding(
      padding: const EdgeInsets.only(top: 4),
      child: Row(
        children: [
          Icon(icon, size: 16, color: scheme.onSurfaceVariant),
          const SizedBox(width: 6),
          Expanded(
            child: Text(
              text,
              style: Theme.of(context).textTheme.bodySmall?.copyWith(
                    color: scheme.onSurfaceVariant,
                  ),
            ),
          ),
        ],
      ),
    );
  }
}

class _BidCard extends StatelessWidget {
  const _BidCard({
    required this.bid,
    required this.canAccept,
    required this.accepting,
    required this.disabled,
    required this.onAccept,
  });

  final Bid bid;
  final bool canAccept;
  final bool accepting;
  final bool disabled;
  final VoidCallback onAccept;

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context);
    final scheme = Theme.of(context).colorScheme;
    final isAccepted = bid.status == BidStatuses.accepted;

    return Card(
      shape: RoundedRectangleBorder(
        borderRadius: BorderRadius.circular(14),
        side: BorderSide(
          color: isAccepted ? scheme.primary : scheme.outlineVariant,
          width: isAccepted ? 2 : 1,
        ),
      ),
      child: Padding(
        padding: const EdgeInsets.all(14),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              children: [
                CircleAvatar(
                  radius: 18,
                  backgroundColor: scheme.primaryContainer,
                  child: Icon(Icons.storefront_rounded,
                      size: 18, color: scheme.onPrimaryContainer),
                ),
                const SizedBox(width: 10),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        bid.merchantName ??
                            (l10n.isRtl ? 'تاجر' : 'Merchant'),
                        style: Theme.of(context).textTheme.titleSmall,
                      ),
                      if (bid.merchantRating != null &&
                          bid.merchantRating! > 0)
                        RatingStars(rating: bid.merchantRating!, size: 14),
                    ],
                  ),
                ),
                PriceText(
                  amount: bid.price,
                  style: Theme.of(context).textTheme.titleMedium?.copyWith(
                        fontWeight: FontWeight.w800,
                        color: scheme.primary,
                      ),
                ),
              ],
            ),
            const SizedBox(height: 12),
            Wrap(
              spacing: 8,
              runSpacing: 8,
              children: [
                _BidChip(
                  icon: Icons.verified_outlined,
                  label: l10n.conditionLabel(bid.condition),
                ),
                _BidChip(
                  icon: Icons.schedule_rounded,
                  label: bid.availability,
                ),
              ],
            ),
            if (bid.photoPath != null && bid.photoPath!.isNotEmpty) ...[
              const SizedBox(height: 12),
              ClipRRect(
                borderRadius: BorderRadius.circular(10),
                child: Image.network(
                  bid.photoPath!,
                  height: 120,
                  width: double.infinity,
                  fit: BoxFit.cover,
                  errorBuilder: (_, __, ___) => const SizedBox.shrink(),
                ),
              ),
            ],
            const SizedBox(height: 12),
            if (isAccepted)
              Row(
                children: [
                  Icon(Icons.check_circle_rounded,
                      size: 18, color: scheme.primary),
                  const SizedBox(width: 6),
                  Text(
                    l10n.statusAccepted,
                    style: Theme.of(context).textTheme.labelLarge?.copyWith(
                          color: scheme.primary,
                          fontWeight: FontWeight.w700,
                        ),
                  ),
                ],
              )
            else if (canAccept)
              SizedBox(
                width: double.infinity,
                child: FilledButton.icon(
                  onPressed: disabled ? null : onAccept,
                  icon: accepting
                      ? const SizedBox(
                          width: 18,
                          height: 18,
                          child: CircularProgressIndicator(strokeWidth: 2.5),
                        )
                      : const Icon(Icons.check_rounded),
                  label: Text(l10n.requestAcceptBid),
                ),
              ),
          ],
        ),
      ),
    );
  }
}

class _BidChip extends StatelessWidget {
  const _BidChip({required this.icon, required this.label});

  final IconData icon;
  final String label;

  @override
  Widget build(BuildContext context) {
    final scheme = Theme.of(context).colorScheme;
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 5),
      decoration: BoxDecoration(
        color: scheme.surfaceContainerHighest,
        borderRadius: BorderRadius.circular(999),
      ),
      child: Row(
        mainAxisSize: MainAxisSize.min,
        children: [
          Icon(icon, size: 14, color: scheme.onSurfaceVariant),
          const SizedBox(width: 4),
          Text(
            label,
            style: Theme.of(context).textTheme.labelSmall,
          ),
        ],
      ),
    );
  }
}
