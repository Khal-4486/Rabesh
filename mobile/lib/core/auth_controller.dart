import 'package:flutter/foundation.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../models/user.dart';
import '../services/auth_service.dart';
import 'storage.dart';

/// The app's authentication state: the current [User] (or null when signed out),
/// wrapped in an [AsyncValue] so the UI can show loading/error during auth.
///
/// This controller is the single source of truth the router listens to for its
/// auth + role redirect. It is deliberately a plain [ChangeNotifier]-free
/// [StateNotifier] so `go_router` can `refreshListenable` on it.
class AuthController extends StateNotifier<AsyncValue<User?>> {
  AuthController(this._authService, this._storage)
      : super(const AsyncValue.loading());

  final AuthService _authService;
  final Storage _storage;

  User? get user => state.value;
  bool get isAuthenticated => state.value != null;

  /// Restores any persisted session on launch: if a token exists, validate it
  /// via `/auth/me`; otherwise fall to signed-out. Called once from Splash.
  Future<void> bootstrap() async {
    if (!_storage.hasToken) {
      state = const AsyncValue.data(null);
      return;
    }

    // Optimistically surface the cached user for a fast first paint, then
    // confirm with the server.
    final cached = _authService.cachedUser();
    if (cached != null) {
      state = AsyncValue.data(cached);
    }

    try {
      final fresh = await _authService.me();
      state = AsyncValue.data(fresh);
    } catch (error, stack) {
      // A failed /me almost always means the token is stale — sign out cleanly.
      debugPrint('Auth bootstrap failed: $error');
      await _storage.clearSession();
      state = AsyncValue.error(error, stack);
      state = const AsyncValue.data(null);
    }
  }

  /// Signs in with an email or phone identifier.
  Future<void> login({
    required String identifier,
    required String password,
  }) async {
    state = const AsyncValue.loading();
    try {
      final result =
          await _authService.login(identifier: identifier, password: password);
      state = AsyncValue.data(result.user);
    } catch (error, stack) {
      state = AsyncValue.error(error, stack);
      // Keep the app usable: revert to signed-out so the login screen stays.
      state = const AsyncValue.data(null);
      rethrow;
    }
  }

  /// Registers a new customer or driver and signs them in.
  Future<User> register({
    required String name,
    required String phone,
    required String email,
    required String password,
    required String passwordConfirmation,
    required String role,
    String? locale,
  }) async {
    state = const AsyncValue.loading();
    try {
      final result = await _authService.register(
        name: name,
        phone: phone,
        email: email,
        password: password,
        passwordConfirmation: passwordConfirmation,
        role: role,
        locale: locale,
      );
      state = AsyncValue.data(result.user);
      return result.user;
    } catch (error, stack) {
      state = AsyncValue.error(error, stack);
      state = const AsyncValue.data(null);
      rethrow;
    }
  }

  /// Refreshes the current user from `/auth/me` without disturbing routing.
  Future<void> refresh() async {
    if (!_storage.hasToken) return;
    try {
      final fresh = await _authService.me();
      state = AsyncValue.data(fresh);
    } catch (_) {
      // Leave existing state intact on a transient refresh failure.
    }
  }

  /// Signs out, clearing the local session regardless of network result.
  Future<void> logout() async {
    await _authService.logout();
    state = const AsyncValue.data(null);
  }

  /// Called by the [ApiClient] on a 401 to force a clean signed-out state.
  Future<void> onUnauthorized() async {
    await _storage.clearSession();
    if (mounted) {
      state = const AsyncValue.data(null);
    }
  }
}
