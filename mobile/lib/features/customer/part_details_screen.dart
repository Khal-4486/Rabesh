import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../core/api_client.dart';
import '../../core/router.dart';
import '../../l10n/app_localizations.dart';
import '../../models/part.dart';
import '../../providers.dart';
import '../../shared/widgets/widgets.dart';
import 'customer_providers.dart';
import 'widgets/cart_action.dart';
import 'widgets/part_thumbnail.dart';
import 'widgets/rating_stars.dart';

/// Full part detail (UC-05 / FR-5.*): an image gallery, condition/OEM/brand
/// metadata, compatible vehicles, the seller card with rating, and the primary
/// actions — favorite, add-to-cart, and start a consultation chat.
class PartDetailsScreen extends ConsumerWidget {
  const PartDetailsScreen({super.key, required this.partId});

  final int partId;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final l10n = AppLocalizations.of(context);
    final part = ref.watch(partDetailsProvider(partId));

    return Scaffold(
      appBar: AppBar(
        title: Text(l10n.catalogTitle),
        actions: const [CartAction(), SizedBox(width: 4)],
      ),
      body: AsyncValueView<Part>(
        value: part,
        onRetry: () => ref.invalidate(partDetailsProvider(partId)),
        data: (part) => _PartDetailBody(part: part),
      ),
    );
  }
}

class _PartDetailBody extends ConsumerStatefulWidget {
  const _PartDetailBody({required this.part});

  final Part part;

  @override
  ConsumerState<_PartDetailBody> createState() => _PartDetailBodyState();
}

class _PartDetailBodyState extends ConsumerState<_PartDetailBody> {
  late bool _isFavorite = widget.part.isFavorite;
  bool _favoriteBusy = false;
  bool _addingToCart = false;
  bool _startingChat = false;

  Future<void> _toggleFavorite() async {
    if (_favoriteBusy) return;
    setState(() => _favoriteBusy = true);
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
      _snack(e.message, isError: true);
    } finally {
      if (mounted) setState(() => _favoriteBusy = false);
    }
  }

  Future<void> _addToCart() async {
    if (_addingToCart) return;
    final l10n = AppLocalizations.of(context);
    setState(() => _addingToCart = true);
    try {
      await ref.read(cartServiceProvider).addItem(partId: widget.part.id);
      ref.invalidate(cartProvider);
      if (!mounted) return;
      _snack(l10n.partAddedToCart);
    } on ApiException catch (e) {
      if (!mounted) return;
      _snack(e.message, isError: true);
    } finally {
      if (mounted) setState(() => _addingToCart = false);
    }
  }

  Future<void> _startChat() async {
    if (_startingChat) return;
    final l10n = AppLocalizations.of(context);
    setState(() => _startingChat = true);
    try {
      final conversation = await ref.read(chatServiceProvider).startConversation(
            merchantId: widget.part.merchantId,
            partId: widget.part.id,
            subject: widget.part.title,
          );
      ref.invalidate(conversationsProvider);
      if (!mounted) return;
      context.pushNamed(
        AppRoute.chatThread.name,
        pathParameters: {'conversationId': conversation.id.toString()},
      );
    } on ApiException catch (e) {
      if (!mounted) return;
      _snack(e.message, isError: true);
    } catch (_) {
      if (!mounted) return;
      _snack(l10n.commonSomethingWentWrong, isError: true);
    } finally {
      if (mounted) setState(() => _startingChat = false);
    }
  }

  void _snack(String message, {bool isError = false}) {
    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(
        content: Text(message),
        backgroundColor:
            isError ? Theme.of(context).colorScheme.error : null,
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context);
    final scheme = Theme.of(context).colorScheme;
    final part = widget.part;

    return Column(
      children: [
        Expanded(
          child: ListView(
            padding: EdgeInsets.zero,
            children: [
              _Gallery(part: part),
              Padding(
                padding: const EdgeInsets.all(16),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Row(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Expanded(
                          child: Text(
                            part.title,
                            style: Theme.of(context)
                                .textTheme
                                .headlineSmall
                                ?.copyWith(fontWeight: FontWeight.w700),
                          ),
                        ),
                        IconButton(
                          onPressed: _favoriteBusy ? null : _toggleFavorite,
                          icon: Icon(
                            _isFavorite
                                ? Icons.favorite_rounded
                                : Icons.favorite_border_rounded,
                            color: _isFavorite ? scheme.error : null,
                          ),
                        ),
                      ],
                    ),
                    const SizedBox(height: 4),
                    PriceText(
                      amount: part.price,
                      currency: part.currency,
                      style: Theme.of(context).textTheme.headlineSmall?.copyWith(
                            color: scheme.primary,
                            fontWeight: FontWeight.w800,
                          ),
                    ),
                    const SizedBox(height: 8),
                    _StockLine(part: part),
                    const SizedBox(height: 20),
                    _SpecsSection(part: part),
                    if (part.description != null &&
                        part.description!.isNotEmpty) ...[
                      const SizedBox(height: 20),
                      Text(
                        l10n.requestDescription,
                        style: Theme.of(context).textTheme.titleMedium,
                      ),
                      const SizedBox(height: 8),
                      Text(
                        part.description!,
                        style: Theme.of(context).textTheme.bodyMedium?.copyWith(
                              height: 1.5,
                            ),
                      ),
                    ],
                    if (part.compatibleVehicles.isNotEmpty) ...[
                      const SizedBox(height: 20),
                      Text(
                        l10n.partCompatibility,
                        style: Theme.of(context).textTheme.titleMedium,
                      ),
                      const SizedBox(height: 8),
                      Wrap(
                        spacing: 8,
                        runSpacing: 8,
                        children: [
                          for (final v in part.compatibleVehicles)
                            Chip(
                              avatar: const Icon(
                                  Icons.directions_car_outlined,
                                  size: 16),
                              label: Text(
                                v.label.isEmpty ? '#${v.id}' : v.label,
                              ),
                            ),
                        ],
                      ),
                    ],
                    const SizedBox(height: 20),
                    if (part.merchant != null)
                      _SellerCard(
                        part: part,
                        onContact: _startingChat ? null : _startChat,
                        contacting: _startingChat,
                      ),
                  ],
                ),
              ),
            ],
          ),
        ),
        _BottomBar(
          part: part,
          adding: _addingToCart,
          onAddToCart: part.inStock ? _addToCart : null,
        ),
      ],
    );
  }
}

class _Gallery extends StatefulWidget {
  const _Gallery({required this.part});

  final Part part;

  @override
  State<_Gallery> createState() => _GalleryState();
}

class _GalleryState extends State<_Gallery> {
  final _pageController = PageController();
  int _index = 0;

  @override
  void dispose() {
    _pageController.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final scheme = Theme.of(context).colorScheme;
    final images = widget.part.images;

    if (images.isEmpty) {
      return const AspectRatio(
        aspectRatio: 1.2,
        child: PartThumbnail(
          url: null,
          borderRadius: BorderRadius.zero,
          width: double.infinity,
        ),
      );
    }

    return Column(
      children: [
        AspectRatio(
          aspectRatio: 1.2,
          child: Stack(
            children: [
              PageView.builder(
                controller: _pageController,
                itemCount: images.length,
                onPageChanged: (i) => setState(() => _index = i),
                itemBuilder: (context, i) => PartThumbnail(
                  url: images[i].displayUrl,
                  borderRadius: BorderRadius.zero,
                  width: double.infinity,
                  fit: BoxFit.cover,
                ),
              ),
              if (images.length > 1)
                PositionedDirectional(
                  bottom: 10,
                  start: 0,
                  end: 0,
                  child: Row(
                    mainAxisAlignment: MainAxisAlignment.center,
                    children: [
                      for (var i = 0; i < images.length; i++)
                        AnimatedContainer(
                          duration: const Duration(milliseconds: 200),
                          margin: const EdgeInsets.symmetric(horizontal: 3),
                          width: i == _index ? 20 : 8,
                          height: 8,
                          decoration: BoxDecoration(
                            color: i == _index
                                ? scheme.primary
                                : scheme.onSurface.withValues(alpha: 0.3),
                            borderRadius: BorderRadius.circular(4),
                          ),
                        ),
                    ],
                  ),
                ),
            ],
          ),
        ),
      ],
    );
  }
}

class _StockLine extends StatelessWidget {
  const _StockLine({required this.part});

  final Part part;

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context);
    final scheme = Theme.of(context).colorScheme;
    final inStock = part.inStock;
    return Row(
      children: [
        Icon(
          inStock ? Icons.check_circle_rounded : Icons.remove_circle_rounded,
          size: 18,
          color: inStock ? Colors.green.shade600 : scheme.error,
        ),
        const SizedBox(width: 6),
        Text(
          inStock ? l10n.partStock : l10n.partOutOfStock,
          style: Theme.of(context).textTheme.bodyMedium?.copyWith(
                color: inStock ? Colors.green.shade700 : scheme.error,
                fontWeight: FontWeight.w600,
              ),
        ),
        if (part.city != null && part.city!.isNotEmpty) ...[
          const SizedBox(width: 16),
          Icon(Icons.place_outlined, size: 16, color: scheme.onSurfaceVariant),
          const SizedBox(width: 4),
          Text(
            part.city!,
            style: Theme.of(context).textTheme.bodyMedium?.copyWith(
                  color: scheme.onSurfaceVariant,
                ),
          ),
        ],
      ],
    );
  }
}

class _SpecsSection extends StatelessWidget {
  const _SpecsSection({required this.part});

  final Part part;

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context);
    final rows = <_SpecRow>[
      _SpecRow(l10n.partCondition, l10n.conditionLabel(part.condition)),
      if (part.brand != null && part.brand!.isNotEmpty)
        _SpecRow(l10n.partBrand, part.brand!),
      if (part.oemNumber != null && part.oemNumber!.isNotEmpty)
        _SpecRow(l10n.partOemNumber, part.oemNumber!),
      if (part.categoryName != null && part.categoryName!.isNotEmpty)
        _SpecRow(l10n.filterCategory, part.categoryName!),
    ];

    return Card(
      child: Padding(
        padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 8),
        child: Column(
          children: [
            for (var i = 0; i < rows.length; i++) ...[
              if (i > 0) const Divider(height: 1),
              Padding(
                padding: const EdgeInsets.symmetric(vertical: 12),
                child: Row(
                  children: [
                    Text(
                      rows[i].label,
                      style: Theme.of(context).textTheme.bodyMedium?.copyWith(
                            color:
                                Theme.of(context).colorScheme.onSurfaceVariant,
                          ),
                    ),
                    const Spacer(),
                    Flexible(
                      child: Text(
                        rows[i].value,
                        textAlign: TextAlign.end,
                        style: Theme.of(context)
                            .textTheme
                            .bodyMedium
                            ?.copyWith(fontWeight: FontWeight.w600),
                      ),
                    ),
                  ],
                ),
              ),
            ],
          ],
        ),
      ),
    );
  }
}

class _SpecRow {
  const _SpecRow(this.label, this.value);

  final String label;
  final String value;
}

class _SellerCard extends StatelessWidget {
  const _SellerCard({
    required this.part,
    required this.onContact,
    required this.contacting,
  });

  final Part part;
  final VoidCallback? onContact;
  final bool contacting;

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context);
    final scheme = Theme.of(context).colorScheme;
    final merchant = part.merchant!;

    return Card(
      child: Padding(
        padding: const EdgeInsets.all(16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(
              l10n.partSeller,
              style: Theme.of(context).textTheme.labelMedium?.copyWith(
                    color: scheme.onSurfaceVariant,
                  ),
            ),
            const SizedBox(height: 8),
            Row(
              children: [
                CircleAvatar(
                  radius: 22,
                  backgroundColor: scheme.primaryContainer,
                  child: Icon(Icons.storefront_rounded,
                      color: scheme.onPrimaryContainer),
                ),
                const SizedBox(width: 12),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        merchant.shopName,
                        style: Theme.of(context).textTheme.titleSmall,
                      ),
                      const SizedBox(height: 4),
                      RatingStars(
                        rating: merchant.avgRating,
                        count: merchant.ratingsCount,
                      ),
                    ],
                  ),
                ),
              ],
            ),
            const SizedBox(height: 12),
            SizedBox(
              width: double.infinity,
              child: OutlinedButton.icon(
                onPressed: onContact,
                icon: contacting
                    ? const SizedBox(
                        width: 18,
                        height: 18,
                        child: CircularProgressIndicator(strokeWidth: 2.5),
                      )
                    : const Icon(Icons.chat_bubble_outline_rounded),
                label: Text(l10n.partContactSeller),
              ),
            ),
          ],
        ),
      ),
    );
  }
}

class _BottomBar extends StatelessWidget {
  const _BottomBar({
    required this.part,
    required this.adding,
    required this.onAddToCart,
  });

  final Part part;
  final bool adding;
  final VoidCallback? onAddToCart;

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context);
    final scheme = Theme.of(context).colorScheme;

    return Material(
      elevation: 8,
      color: scheme.surface,
      child: SafeArea(
        top: false,
        child: Padding(
          padding: const EdgeInsets.fromLTRB(16, 10, 16, 10),
          child: Row(
            children: [
              Expanded(
                child: PriceText(
                  amount: part.price,
                  currency: part.currency,
                  style: Theme.of(context).textTheme.titleLarge?.copyWith(
                        fontWeight: FontWeight.w800,
                        color: scheme.primary,
                      ),
                ),
              ),
              const SizedBox(width: 12),
              Expanded(
                flex: 2,
                child: ElevatedButton.icon(
                  onPressed: adding ? null : onAddToCart,
                  icon: adding
                      ? const SizedBox(
                          width: 18,
                          height: 18,
                          child: CircularProgressIndicator(
                            strokeWidth: 2.5,
                            color: Colors.white,
                          ),
                        )
                      : const Icon(Icons.add_shopping_cart_rounded, size: 20),
                  label: Text(
                    part.inStock ? l10n.partAddToCart : l10n.partOutOfStock,
                  ),
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}
