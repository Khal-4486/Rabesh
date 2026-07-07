import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../core/api_client.dart';
import '../../l10n/app_localizations.dart';
import '../../models/order.dart';
import '../../providers.dart';
import '../../shared/widgets/widgets.dart';
import 'customer_providers.dart';
import 'widgets/rating_stars.dart';

/// Write a review for a completed order (UC-11 / FR-11.*). Eligibility
/// (delivered/completed + not already reviewed) is checked on the order; the
/// server re-validates. A submitted review is moderated before appearing.
class WriteReviewScreen extends ConsumerStatefulWidget {
  const WriteReviewScreen({super.key, required this.orderId});

  final int orderId;

  @override
  ConsumerState<WriteReviewScreen> createState() => _WriteReviewScreenState();
}

class _WriteReviewScreenState extends ConsumerState<WriteReviewScreen> {
  int _rating = 0;
  final _commentController = TextEditingController();
  bool _submitting = false;

  @override
  void dispose() {
    _commentController.dispose();
    super.dispose();
  }

  Future<void> _submit() async {
    final l10n = AppLocalizations.of(context);
    if (_rating < 1) {
      _snack(l10n.reviewRating);
      return;
    }

    setState(() => _submitting = true);
    try {
      await ref.read(orderServiceProvider).submitReview(
            orderId: widget.orderId,
            rating: _rating,
            comment: _commentController.text.trim().isEmpty
                ? null
                : _commentController.text.trim(),
          );
      ref.invalidate(orderProvider(widget.orderId));
      ref.invalidate(ordersProvider);
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(l10n.reviewSubmitted)),
      );
      context.pop();
    } on ApiException catch (e) {
      if (!mounted) return;
      _snack(e.firstErrorFor('rating') ?? e.message);
    } catch (_) {
      if (!mounted) return;
      _snack(l10n.commonSomethingWentWrong);
    } finally {
      if (mounted) setState(() => _submitting = false);
    }
  }

  void _snack(String message) {
    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(
        content: Text(message),
        backgroundColor: Theme.of(context).colorScheme.error,
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context);
    final order = ref.watch(orderProvider(widget.orderId));

    return Scaffold(
      appBar: AppBar(title: Text(l10n.reviewTitle)),
      body: AsyncValueView<Order>(
        value: order,
        onRetry: () => ref.invalidate(orderProvider(widget.orderId)),
        data: (order) {
          if (order.hasReview) {
            return EmptyView(
              icon: Icons.rate_review_outlined,
              title: l10n.reviewSubmitted,
            );
          }
          return _buildForm(l10n, order);
        },
      ),
    );
  }

  Widget _buildForm(AppLocalizations l10n, Order order) {
    final scheme = Theme.of(context).colorScheme;
    return ListView(
      padding: const EdgeInsets.all(16),
      children: [
        if (order.merchantName != null && order.merchantName!.isNotEmpty)
          Center(
            child: Column(
              children: [
                CircleAvatar(
                  radius: 28,
                  backgroundColor: scheme.primaryContainer,
                  child: Icon(Icons.storefront_rounded,
                      color: scheme.onPrimaryContainer),
                ),
                const SizedBox(height: 8),
                Text(
                  order.merchantName!,
                  style: Theme.of(context).textTheme.titleMedium,
                ),
              ],
            ),
          ),
        const SizedBox(height: 24),
        Text(
          l10n.reviewRating,
          textAlign: TextAlign.center,
          style: Theme.of(context).textTheme.titleMedium,
        ),
        const SizedBox(height: 12),
        RatingSelector(
          value: _rating,
          onChanged: (v) => setState(() => _rating = v),
        ),
        const SizedBox(height: 24),
        TextField(
          controller: _commentController,
          minLines: 4,
          maxLines: 8,
          decoration: InputDecoration(
            labelText: '${l10n.reviewComment} (${l10n.commonOptional})',
            alignLabelWithHint: true,
          ),
        ),
        const SizedBox(height: 28),
        PrimaryButton(
          label: l10n.reviewSubmit,
          icon: Icons.send_rounded,
          loading: _submitting,
          onPressed: _submit,
        ),
      ],
    );
  }
}
