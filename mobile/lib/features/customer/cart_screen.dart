import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../core/api_client.dart';
import '../../core/router.dart';
import '../../l10n/app_localizations.dart';
import '../../models/cart_item.dart';
import '../../providers.dart';
import '../../shared/widgets/widgets.dart';
import 'customer_providers.dart';
import 'widgets/part_thumbnail.dart';

/// The shopping cart (UC-06 / FR-6.1): line items with quantity steppers and
/// remove, a subtotal, and a checkout call-to-action. Mutations go through the
/// cart service and invalidate [cartProvider] so the totals and app-bar badge
/// stay in sync.
class CartScreen extends ConsumerWidget {
  const CartScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final l10n = AppLocalizations.of(context);
    final cart = ref.watch(cartProvider);

    return Scaffold(
      appBar: AppBar(title: Text(l10n.cartTitle)),
      body: AsyncValueView<Cart>(
        value: cart,
        onRetry: () => ref.invalidate(cartProvider),
        data: (cart) {
          if (cart.isEmpty) {
            return EmptyView(
              icon: Icons.shopping_cart_outlined,
              title: l10n.cartEmpty,
              actionLabel: l10n.homeBrowseCatalog,
              onAction: () => context.goNamed(AppRoute.catalog.name),
            );
          }
          return _CartBody(cart: cart);
        },
      ),
    );
  }
}

class _CartBody extends ConsumerStatefulWidget {
  const _CartBody({required this.cart});

  final Cart cart;

  @override
  ConsumerState<_CartBody> createState() => _CartBodyState();
}

class _CartBodyState extends ConsumerState<_CartBody> {
  /// Ids of items with an in-flight mutation, to disable their controls.
  final Set<int> _busyItems = {};

  Future<void> _updateQuantity(CartItem item, int quantity) async {
    if (quantity < 1) return;
    setState(() => _busyItems.add(item.id));
    try {
      await ref
          .read(cartServiceProvider)
          .updateItem(itemId: item.id, quantity: quantity);
      ref.invalidate(cartProvider);
    } on ApiException catch (e) {
      if (mounted) _snack(e.message);
    } finally {
      if (mounted) setState(() => _busyItems.remove(item.id));
    }
  }

  Future<void> _remove(CartItem item) async {
    setState(() => _busyItems.add(item.id));
    try {
      await ref.read(cartServiceProvider).removeItem(item.id);
      ref.invalidate(cartProvider);
    } on ApiException catch (e) {
      if (mounted) _snack(e.message);
    } finally {
      if (mounted) setState(() => _busyItems.remove(item.id));
    }
  }

  void _snack(String message) {
    ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(message)));
  }

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context);
    final cart = widget.cart;

    return Column(
      children: [
        Expanded(
          child: ListView.separated(
            padding: const EdgeInsets.all(16),
            itemCount: cart.items.length,
            separatorBuilder: (_, __) => const SizedBox(height: 12),
            itemBuilder: (context, i) {
              final item = cart.items[i];
              return _CartLine(
                item: item,
                busy: _busyItems.contains(item.id),
                onIncrease: () => _updateQuantity(item, item.quantity + 1),
                onDecrease: () => _updateQuantity(item, item.quantity - 1),
                onRemove: () => _remove(item),
              );
            },
          ),
        ),
        _CartSummary(
          cart: cart,
          onCheckout: () => context.pushNamed(AppRoute.checkout.name),
          checkoutLabel: l10n.cartCheckout,
        ),
      ],
    );
  }
}

class _CartLine extends StatelessWidget {
  const _CartLine({
    required this.item,
    required this.busy,
    required this.onIncrease,
    required this.onDecrease,
    required this.onRemove,
  });

  final CartItem item;
  final bool busy;
  final VoidCallback onIncrease;
  final VoidCallback onDecrease;
  final VoidCallback onRemove;

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context);
    final scheme = Theme.of(context).colorScheme;

    return Card(
      child: Padding(
        padding: const EdgeInsets.all(10),
        child: Row(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            PartThumbnail(
              url: item.part?.primaryImageUrl,
              width: 72,
              height: 72,
            ),
            const SizedBox(width: 12),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    item.title,
                    maxLines: 2,
                    overflow: TextOverflow.ellipsis,
                    style: Theme.of(context).textTheme.titleSmall,
                  ),
                  const SizedBox(height: 4),
                  PriceText(
                    amount: item.unitPrice,
                    currency: item.part?.currency ?? 'LYD',
                    style: Theme.of(context).textTheme.bodyMedium?.copyWith(
                          color: scheme.primary,
                          fontWeight: FontWeight.w700,
                        ),
                  ),
                  const SizedBox(height: 8),
                  Row(
                    children: [
                      _QtyStepper(
                        quantity: item.quantity,
                        enabled: !busy,
                        onIncrease: onIncrease,
                        onDecrease: onDecrease,
                      ),
                      const Spacer(),
                      TextButton.icon(
                        onPressed: busy ? null : onRemove,
                        icon: const Icon(Icons.delete_outline_rounded, size: 18),
                        label: Text(l10n.cartRemove),
                        style: TextButton.styleFrom(
                          foregroundColor: scheme.error,
                        ),
                      ),
                    ],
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

class _QtyStepper extends StatelessWidget {
  const _QtyStepper({
    required this.quantity,
    required this.enabled,
    required this.onIncrease,
    required this.onDecrease,
  });

  final int quantity;
  final bool enabled;
  final VoidCallback onIncrease;
  final VoidCallback onDecrease;

  @override
  Widget build(BuildContext context) {
    final scheme = Theme.of(context).colorScheme;
    return Container(
      decoration: BoxDecoration(
        border: Border.all(color: scheme.outlineVariant),
        borderRadius: BorderRadius.circular(10),
      ),
      child: Row(
        mainAxisSize: MainAxisSize.min,
        children: [
          _StepButton(
            icon: Icons.remove_rounded,
            enabled: enabled && quantity > 1,
            onPressed: onDecrease,
          ),
          SizedBox(
            width: 32,
            child: Text(
              '$quantity',
              textAlign: TextAlign.center,
              style: Theme.of(context).textTheme.titleSmall,
            ),
          ),
          _StepButton(
            icon: Icons.add_rounded,
            enabled: enabled,
            onPressed: onIncrease,
          ),
        ],
      ),
    );
  }
}

class _StepButton extends StatelessWidget {
  const _StepButton({
    required this.icon,
    required this.enabled,
    required this.onPressed,
  });

  final IconData icon;
  final bool enabled;
  final VoidCallback onPressed;

  @override
  Widget build(BuildContext context) {
    return InkWell(
      onTap: enabled ? onPressed : null,
      borderRadius: BorderRadius.circular(10),
      child: Padding(
        padding: const EdgeInsets.all(6),
        child: Icon(
          icon,
          size: 18,
          color: enabled
              ? Theme.of(context).colorScheme.onSurface
              : Theme.of(context).disabledColor,
        ),
      ),
    );
  }
}

/// A reusable subtotal + primary-action footer, shared by cart and checkout.
class _CartSummary extends StatelessWidget {
  const _CartSummary({
    required this.cart,
    required this.onCheckout,
    required this.checkoutLabel,
  });

  final Cart cart;
  final VoidCallback onCheckout;
  final String checkoutLabel;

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
          padding: const EdgeInsets.fromLTRB(16, 12, 16, 12),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              Row(
                children: [
                  Text(
                    l10n.cartSubtotal,
                    style: Theme.of(context).textTheme.titleMedium,
                  ),
                  const Spacer(),
                  PriceText(
                    amount: cart.subtotal,
                    currency: cart.currency,
                    style: Theme.of(context).textTheme.titleMedium?.copyWith(
                          fontWeight: FontWeight.w800,
                        ),
                  ),
                ],
              ),
              const SizedBox(height: 12),
              PrimaryButton(
                label: checkoutLabel,
                icon: Icons.arrow_forward_rounded,
                onPressed: onCheckout,
              ),
            ],
          ),
        ),
      ),
    );
  }
}
