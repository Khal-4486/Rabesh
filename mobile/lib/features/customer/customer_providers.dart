import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../models/models.dart';
import '../../providers.dart';
import '../../services/catalog_service.dart';
import '../../services/order_service.dart';

/// Riverpod providers scoped to the customer feature. These wrap the existing
/// services (wired in `lib/providers.dart`) with the small amount of read-model
/// state each screen needs — the category tree, the live cart, favorites, order
/// history, part-request feed and conversations. Keeping them here avoids
/// touching the shared `providers.dart` (owned by the scaffold) while giving the
/// screens auto-disposing, refreshable async sources.

// --- Reference data ----------------------------------------------------------

/// The category tree (`GET /categories`). Cached for the app session.
final categoriesProvider = FutureProvider<List<Category>>((ref) async {
  return ref.watch(referenceServiceProvider).categories();
});

/// All vehicle makes (`GET /makes`), used by the catalog filters and the
/// create-part-request form.
final vehicleMakesProvider = FutureProvider<List<VehicleMake>>((ref) async {
  return ref.watch(referenceServiceProvider).makes();
});

/// Models for a given make (`GET /makes/{make}/models`).
final vehicleModelsProvider =
    FutureProvider.family<List<VehicleModel>, int>((ref, makeId) async {
  return ref.watch(referenceServiceProvider).models(makeId);
});

// --- Catalog -----------------------------------------------------------------

/// A featured slice of active parts for the home screen (newest first).
final featuredPartsProvider = FutureProvider<List<Part>>((ref) async {
  final page = await ref.watch(catalogServiceProvider).browse(
        filters: const PartFilters(sort: 'newest'),
        page: 1,
        perPage: 10,
      );
  return page.items;
});

/// Full detail for a single part (`GET /parts/{id}`).
final partDetailsProvider =
    FutureProvider.family<Part, int>((ref, partId) async {
  return ref.watch(catalogServiceProvider).details(partId);
});

/// A VIN decode result (`GET /vin/{vin}`).
final vinDecodeProvider =
    FutureProvider.family<VinDecodeResult, String>((ref, vin) async {
  return ref.watch(catalogServiceProvider).decodeVin(vin);
});

// --- Cart --------------------------------------------------------------------

/// The current cart (`GET /cart`). Screens invalidate this after mutating the
/// cart so the badge and totals refresh.
final cartProvider = FutureProvider<Cart>((ref) async {
  return ref.watch(cartServiceProvider).cart();
});

/// The number of distinct+summed items in the cart, for the app-bar badge.
/// Resolves to 0 while loading or on error so the badge never blocks the UI.
final cartCountProvider = Provider<int>((ref) {
  return ref.watch(cartProvider).maybeWhen(
        data: (cart) => cart.itemCount,
        orElse: () => 0,
      );
});

// --- Favorites ---------------------------------------------------------------

/// The customer's saved parts (`GET /favorites`).
final favoritesProvider = FutureProvider<List<Part>>((ref) async {
  final page = await ref.watch(cartServiceProvider).favorites(perPage: 50);
  return page.items;
});

// --- Orders ------------------------------------------------------------------

/// The customer's order history (`GET /orders`).
final ordersProvider = FutureProvider<List<Order>>((ref) async {
  final page = await ref.watch(orderServiceProvider).myOrders(perPage: 50);
  return page.items;
});

/// A single order with items + status history (`GET /orders/{id}`).
final orderProvider = FutureProvider.family<Order, int>((ref, orderId) async {
  return ref.watch(orderServiceProvider).order(orderId);
});

/// Live tracking for an order (`GET /orders/{id}/tracking`).
final orderTrackingProvider =
    FutureProvider.family<OrderTracking, int>((ref, orderId) async {
  return ref.watch(orderServiceProvider).tracking(orderId);
});

// --- Part requests -----------------------------------------------------------

/// The customer's reverse-auction requests (`GET /part-requests`).
final partRequestsProvider = FutureProvider<List<PartRequest>>((ref) async {
  final page = await ref.watch(partRequestServiceProvider).myRequests(perPage: 50);
  return page.items;
});

/// A single request with the bids received (`GET /part-requests/{id}`).
final partRequestProvider =
    FutureProvider.family<PartRequest, int>((ref, id) async {
  return ref.watch(partRequestServiceProvider).request(id);
});

// --- Chat --------------------------------------------------------------------

/// The customer's conversations (`GET /conversations`).
final conversationsProvider = FutureProvider<List<Conversation>>((ref) async {
  return ref.watch(chatServiceProvider).conversations();
});

/// The message history for a conversation (`GET /conversations/{id}/messages`).
final conversationMessagesProvider =
    FutureProvider.family<List<Message>, int>((ref, conversationId) async {
  return ref.watch(chatServiceProvider).messages(conversationId);
});
