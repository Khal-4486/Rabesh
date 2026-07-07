import 'dart:ui';

import 'package:flutter_riverpod/flutter_riverpod.dart';

import 'core/api_client.dart';
import 'core/auth_controller.dart';
import 'core/locale_controller.dart';
import 'core/storage.dart';
import 'models/user.dart';
import 'services/auth_service.dart';
import 'services/cart_service.dart';
import 'services/catalog_service.dart';
import 'services/chat_service.dart';
import 'services/delivery_service.dart';
import 'services/notification_service.dart';
import 'services/order_service.dart';
import 'services/part_request_service.dart';
import 'services/reference_service.dart';

/// Central Riverpod wiring for infrastructure, services, and app state.
///
/// [storageProvider] and [apiClientProvider] are *overridden* at the root of the
/// widget tree in `main.dart` once [Storage] has been created asynchronously, so
/// their default bodies here simply throw to catch a missing override early.

// --- Infrastructure -----------------------------------------------------------

/// Overridden in `main.dart` after [Storage.create] resolves.
final storageProvider = Provider<Storage>((ref) {
  throw UnimplementedError('storageProvider must be overridden in main()');
});

/// The shared dio-backed API client. The `onUnauthorized` callback is wired by
/// [authControllerProvider] (not here) to keep the provider dependency graph
/// acyclic — the client must not reference the auth controller it feeds.
final apiClientProvider = Provider<ApiClient>((ref) {
  return ApiClient(ref.watch(storageProvider));
});

// --- Services -----------------------------------------------------------------

final authServiceProvider = Provider<AuthService>((ref) {
  return AuthService(ref.watch(apiClientProvider), ref.watch(storageProvider));
});

final referenceServiceProvider = Provider<ReferenceService>((ref) {
  return ReferenceService(ref.watch(apiClientProvider));
});

final catalogServiceProvider = Provider<CatalogService>((ref) {
  return CatalogService(ref.watch(apiClientProvider));
});

final cartServiceProvider = Provider<CartService>((ref) {
  return CartService(ref.watch(apiClientProvider));
});

final orderServiceProvider = Provider<OrderService>((ref) {
  return OrderService(ref.watch(apiClientProvider));
});

final partRequestServiceProvider = Provider<PartRequestService>((ref) {
  return PartRequestService(ref.watch(apiClientProvider));
});

final chatServiceProvider = Provider<ChatService>((ref) {
  return ChatService(ref.watch(apiClientProvider));
});

final deliveryServiceProvider = Provider<DeliveryService>((ref) {
  return DeliveryService(ref.watch(apiClientProvider));
});

final notificationServiceProvider = Provider<NotificationService>((ref) {
  return NotificationService(ref.watch(apiClientProvider));
});

// --- App state ----------------------------------------------------------------

/// Authentication state. The router watches this for its redirect logic.
///
/// This is also where the API client's 401 handler is wired: when the server
/// reports an expired token, the client asks this controller to sign out. The
/// wiring lives here (rather than in [apiClientProvider]) so the provider graph
/// stays acyclic.
final authControllerProvider =
    StateNotifierProvider<AuthController, AsyncValue<User?>>((ref) {
  final controller = AuthController(
    ref.watch(authServiceProvider),
    ref.watch(storageProvider),
  );
  ref.watch(apiClientProvider).onUnauthorized = controller.onUnauthorized;
  return controller;
});

/// Convenience: the current user (or null) without the AsyncValue wrapper.
final currentUserProvider = Provider<User?>((ref) {
  return ref.watch(authControllerProvider).value;
});

/// Active app locale (Arabic default, RTL). Persisted.
final localeControllerProvider =
    StateNotifierProvider<LocaleController, Locale>((ref) {
  return LocaleController(ref.watch(storageProvider));
});
