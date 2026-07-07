import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../core/api_client.dart';
import '../../core/router.dart';
import '../../l10n/app_localizations.dart';
import '../../models/cart_item.dart';
import '../../models/order.dart';
import '../../providers.dart';
import '../../shared/widgets/widgets.dart';
import 'customer_providers.dart';

/// Checkout (UC-06 / FR-6.2..6.5): the customer confirms a delivery address and
/// city, reviews the cash-on-delivery total, and places the order. On success
/// the cart is cleared (invalidated) and the app routes to order tracking.
class CheckoutScreen extends ConsumerStatefulWidget {
  const CheckoutScreen({super.key});

  @override
  ConsumerState<CheckoutScreen> createState() => _CheckoutScreenState();
}

class _CheckoutScreenState extends ConsumerState<CheckoutScreen> {
  final _formKey = GlobalKey<FormState>();
  final _addressController = TextEditingController();
  final _cityController = TextEditingController();
  bool _placing = false;

  @override
  void initState() {
    super.initState();
    // Prefill the city from the merchant profile / cached user when available.
    final user = ref.read(currentUserProvider);
    final city = user?.merchantProfile?.city;
    if (city != null && city.isNotEmpty) _cityController.text = city;
  }

  @override
  void dispose() {
    _addressController.dispose();
    _cityController.dispose();
    super.dispose();
  }

  Future<void> _placeOrder() async {
    final l10n = AppLocalizations.of(context);
    if (!_formKey.currentState!.validate()) return;

    setState(() => _placing = true);
    try {
      final order = await ref.read(orderServiceProvider).checkout(
            deliveryAddress: _addressController.text.trim(),
            city: _cityController.text.trim(),
          );
      // The cart is now empty server-side; refresh local views.
      ref.invalidate(cartProvider);
      ref.invalidate(ordersProvider);
      if (!mounted) return;
      _showSuccess(order);
    } on ApiException catch (e) {
      if (!mounted) return;
      _snack(
        e.firstErrorFor('delivery_address') ??
            e.firstErrorFor('city') ??
            e.message,
      );
    } catch (_) {
      if (!mounted) return;
      _snack(l10n.commonSomethingWentWrong);
    } finally {
      if (mounted) setState(() => _placing = false);
    }
  }

  Future<void> _showSuccess(Order order) async {
    final l10n = AppLocalizations.of(context);
    await showDialog<void>(
      context: context,
      barrierDismissible: false,
      builder: (dialogContext) => AlertDialog(
        icon: Icon(
          Icons.check_circle_rounded,
          color: Colors.green.shade600,
          size: 48,
        ),
        title: Text(l10n.checkoutOrderPlaced),
        content: Text(l10n.orderCode(order.code)),
        actions: [
          TextButton(
            onPressed: () {
              Navigator.of(dialogContext).pop();
              context.goNamed(AppRoute.orders.name);
            },
            child: Text(l10n.ordersTitle),
          ),
          FilledButton(
            onPressed: () {
              Navigator.of(dialogContext).pop();
              context.goNamed(
                AppRoute.orderTracking.name,
                pathParameters: {'orderId': order.id.toString()},
              );
            },
            child: Text(l10n.orderTrack),
          ),
        ],
      ),
    );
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
    final cart = ref.watch(cartProvider);

    return Scaffold(
      appBar: AppBar(title: Text(l10n.checkoutTitle)),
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
          return _buildCheckoutBody(cart: cart);
        },
      ),
    );
  }

  Widget _buildCheckoutBody({required Cart cart}) {
    final l10n = AppLocalizations.of(context);
    return Column(
      children: [
        Expanded(
          child: Form(
            key: _formKey,
            child: ListView(
              padding: const EdgeInsets.all(16),
              children: [
                Text(
                  l10n.checkoutDeliveryAddress,
                  style: Theme.of(context).textTheme.titleMedium,
                ),
                const SizedBox(height: 12),
                TextFormField(
                  controller: _addressController,
                  minLines: 2,
                  maxLines: 4,
                  textInputAction: TextInputAction.next,
                  decoration: InputDecoration(
                    labelText: l10n.checkoutDeliveryAddress,
                    prefixIcon: const Icon(Icons.location_on_outlined),
                    alignLabelWithHint: true,
                  ),
                  validator: (v) => (v == null || v.trim().isEmpty)
                      ? l10n.validationRequiredField
                      : null,
                ),
                const SizedBox(height: 16),
                TextFormField(
                  controller: _cityController,
                  textInputAction: TextInputAction.done,
                  decoration: InputDecoration(
                    labelText: l10n.checkoutCity,
                    prefixIcon: const Icon(Icons.location_city_outlined),
                  ),
                  validator: (v) => (v == null || v.trim().isEmpty)
                      ? l10n.validationRequiredField
                      : null,
                ),
                const SizedBox(height: 24),
                const _PaymentMethodCard(),
                const SizedBox(height: 24),
                Text(
                  l10n.orderItems,
                  style: Theme.of(context).textTheme.titleMedium,
                ),
                const SizedBox(height: 8),
                _OrderSummaryCard(cart: cart),
              ],
            ),
          ),
        ),
        _CheckoutFooter(
          cart: cart,
          placing: _placing,
          onPlaceOrder: _placeOrder,
        ),
      ],
    );
  }
}

class _PaymentMethodCard extends StatelessWidget {
  const _PaymentMethodCard();

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context);
    final scheme = Theme.of(context).colorScheme;
    return Card(
      child: ListTile(
        leading: CircleAvatar(
          backgroundColor: scheme.secondaryContainer,
          child: Icon(Icons.payments_outlined,
              color: scheme.onSecondaryContainer),
        ),
        title: Text(l10n.checkoutPaymentCod),
        trailing: Icon(Icons.check_circle_rounded, color: scheme.primary),
      ),
    );
  }
}

class _OrderSummaryCard extends StatelessWidget {
  const _OrderSummaryCard({required this.cart});

  final Cart cart;

  @override
  Widget build(BuildContext context) {
    return Card(
      child: Padding(
        padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 8),
        child: Column(
          children: [
            for (var i = 0; i < cart.items.length; i++) ...[
              if (i > 0) const Divider(height: 1),
              _SummaryLine(item: cart.items[i]),
            ],
          ],
        ),
      ),
    );
  }
}

class _SummaryLine extends StatelessWidget {
  const _SummaryLine({required this.item});

  final CartItem item;

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 10),
      child: Row(
        children: [
          Text(
            '${item.quantity}×',
            style: Theme.of(context).textTheme.bodyMedium?.copyWith(
                  fontWeight: FontWeight.w700,
                ),
          ),
          const SizedBox(width: 8),
          Expanded(
            child: Text(
              item.title,
              maxLines: 1,
              overflow: TextOverflow.ellipsis,
              style: Theme.of(context).textTheme.bodyMedium,
            ),
          ),
          const SizedBox(width: 8),
          PriceText(
            amount: item.lineTotal,
            currency: item.part?.currency ?? 'LYD',
            style: Theme.of(context).textTheme.bodyMedium?.copyWith(
                  fontWeight: FontWeight.w600,
                ),
          ),
        ],
      ),
    );
  }
}

class _CheckoutFooter extends StatelessWidget {
  const _CheckoutFooter({
    required this.cart,
    required this.placing,
    required this.onPlaceOrder,
  });

  final Cart cart;
  final bool placing;
  final VoidCallback onPlaceOrder;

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
                  Text(l10n.cartTotal,
                      style: Theme.of(context).textTheme.titleMedium),
                  const Spacer(),
                  PriceText(
                    amount: cart.subtotal,
                    currency: cart.currency,
                    style: Theme.of(context).textTheme.titleLarge?.copyWith(
                          fontWeight: FontWeight.w800,
                          color: scheme.primary,
                        ),
                  ),
                ],
              ),
              const SizedBox(height: 12),
              PrimaryButton(
                label: l10n.checkoutPlaceOrder,
                icon: Icons.check_rounded,
                loading: placing,
                onPressed: onPlaceOrder,
              ),
            ],
          ),
        ),
      ),
    );
  }
}
