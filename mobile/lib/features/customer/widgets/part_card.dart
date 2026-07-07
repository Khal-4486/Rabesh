import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../../core/api_client.dart';
import '../../../core/router.dart';
import '../../../l10n/app_localizations.dart';
import '../../../models/part.dart';
import '../../../providers.dart';
import '../../../shared/widgets/price_text.dart';
import '../customer_providers.dart';
import 'part_thumbnail.dart';

/// A grid tile for a catalog part: image, title, condition, price and a
/// favorite toggle. Tapping navigates to [PartDetailsScreen]. The favorite
/// toggle calls the cart service and invalidates the favorites list.
class PartGridCard extends ConsumerStatefulWidget {
  const PartGridCard({super.key, required this.part});

  final Part part;

  @override
  ConsumerState<PartGridCard> createState() => _PartGridCardState();
}

class _PartGridCardState extends ConsumerState<PartGridCard> {
  late bool _isFavorite = widget.part.isFavorite;
  bool _busy = false;

  Future<void> _toggleFavorite() async {
    if (_busy) return;
    setState(() => _busy = true);
    final previous = _isFavorite;
    setState(() => _isFavorite = !previous);
    try {
      await ref
          .read(cartServiceProvider)
          .toggleFavorite(widget.part.id, isFavorite: previous);
      ref.invalidate(favoritesProvider);
    } on ApiException catch (e) {
      if (!mounted) return;
      setState(() => _isFavorite = previous);
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(e.message)),
      );
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context);
    final scheme = Theme.of(context).colorScheme;
    final part = widget.part;

    return Card(
      child: InkWell(
        onTap: () => context.pushNamed(
          AppRoute.partDetails.name,
          pathParameters: {'partId': part.id.toString()},
        ),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Stack(
              children: [
                AspectRatio(
                  aspectRatio: 1.3,
                  child: PartThumbnail(
                    url: part.primaryImageUrl,
                    borderRadius: BorderRadius.zero,
                    width: double.infinity,
                  ),
                ),
                PositionedDirectional(
                  top: 4,
                  end: 4,
                  child: Material(
                    color: scheme.surface.withValues(alpha: 0.85),
                    shape: const CircleBorder(),
                    child: IconButton(
                      visualDensity: VisualDensity.compact,
                      iconSize: 20,
                      onPressed: _busy ? null : _toggleFavorite,
                      icon: Icon(
                        _isFavorite
                            ? Icons.favorite_rounded
                            : Icons.favorite_border_rounded,
                        color: _isFavorite ? scheme.error : scheme.onSurface,
                      ),
                    ),
                  ),
                ),
                if (!part.inStock)
                  PositionedDirectional(
                    bottom: 0,
                    start: 0,
                    end: 0,
                    child: Container(
                      color: scheme.error.withValues(alpha: 0.85),
                      padding: const EdgeInsets.symmetric(vertical: 3),
                      alignment: Alignment.center,
                      child: Text(
                        l10n.partOutOfStock,
                        style: Theme.of(context).textTheme.labelSmall?.copyWith(
                              color: scheme.onError,
                              fontWeight: FontWeight.w700,
                            ),
                      ),
                    ),
                  ),
              ],
            ),
            Padding(
              padding: const EdgeInsets.all(10),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    part.title,
                    maxLines: 2,
                    overflow: TextOverflow.ellipsis,
                    style: Theme.of(context).textTheme.bodyMedium?.copyWith(
                          fontWeight: FontWeight.w600,
                          height: 1.2,
                        ),
                  ),
                  const SizedBox(height: 6),
                  _ConditionChip(condition: part.condition),
                  const SizedBox(height: 8),
                  PriceText(
                    amount: part.price,
                    currency: part.currency,
                    style: Theme.of(context).textTheme.titleSmall?.copyWith(
                          fontWeight: FontWeight.w800,
                          color: scheme.primary,
                        ),
                  ),
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }
}

/// A horizontal list row for a part — used in favorites and VIN results.
class PartListTile extends StatelessWidget {
  const PartListTile({super.key, required this.part, this.trailing});

  final Part part;
  final Widget? trailing;

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context);
    final scheme = Theme.of(context).colorScheme;

    return Card(
      child: InkWell(
        onTap: () => context.pushNamed(
          AppRoute.partDetails.name,
          pathParameters: {'partId': part.id.toString()},
        ),
        child: Padding(
          padding: const EdgeInsets.all(10),
          child: Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              PartThumbnail(url: part.primaryImageUrl, width: 84, height: 84),
              const SizedBox(width: 12),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      part.title,
                      maxLines: 2,
                      overflow: TextOverflow.ellipsis,
                      style: Theme.of(context).textTheme.titleSmall,
                    ),
                    const SizedBox(height: 4),
                    Row(
                      children: [
                        _ConditionChip(condition: part.condition),
                        if (part.city != null && part.city!.isNotEmpty) ...[
                          const SizedBox(width: 8),
                          Icon(Icons.place_outlined,
                              size: 14, color: scheme.onSurfaceVariant),
                          const SizedBox(width: 2),
                          Flexible(
                            child: Text(
                              part.city!,
                              maxLines: 1,
                              overflow: TextOverflow.ellipsis,
                              style: Theme.of(context)
                                  .textTheme
                                  .labelSmall
                                  ?.copyWith(color: scheme.onSurfaceVariant),
                            ),
                          ),
                        ],
                      ],
                    ),
                    const SizedBox(height: 8),
                    PriceText(
                      amount: part.price,
                      currency: part.currency,
                      style: Theme.of(context).textTheme.titleSmall?.copyWith(
                            fontWeight: FontWeight.w800,
                            color: scheme.primary,
                          ),
                    ),
                    if (!part.inStock)
                      Padding(
                        padding: const EdgeInsets.only(top: 4),
                        child: Text(
                          l10n.partOutOfStock,
                          style: Theme.of(context)
                              .textTheme
                              .labelSmall
                              ?.copyWith(color: scheme.error),
                        ),
                      ),
                  ],
                ),
              ),
              if (trailing != null) ...[
                const SizedBox(width: 8),
                trailing!,
              ],
            ],
          ),
        ),
      ),
    );
  }
}

/// A small condition pill (New / Used / Refurbished).
class _ConditionChip extends StatelessWidget {
  const _ConditionChip({required this.condition});

  final String condition;

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context);
    final scheme = Theme.of(context).colorScheme;
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 2),
      decoration: BoxDecoration(
        color: scheme.secondaryContainer,
        borderRadius: BorderRadius.circular(999),
      ),
      child: Text(
        l10n.conditionLabel(condition),
        style: Theme.of(context).textTheme.labelSmall?.copyWith(
              color: scheme.onSecondaryContainer,
              fontWeight: FontWeight.w600,
            ),
      ),
    );
  }
}
