import 'dart:convert';

import 'package:shared_preferences/shared_preferences.dart';

import 'constants.dart';

/// Thin wrapper over [SharedPreferences] for the small amount of state the app
/// persists across launches: the Sanctum bearer token, the cached authenticated
/// user JSON, the chosen locale, and the last-registered FCM token.
///
/// A single instance is created during bootstrap ([Storage.create]) and shared
/// through a Riverpod provider so callers never touch [SharedPreferences]
/// directly.
class Storage {
  Storage(this._prefs);

  final SharedPreferences _prefs;

  /// Opens shared preferences. Call once during app bootstrap.
  static Future<Storage> create() async {
    final prefs = await SharedPreferences.getInstance();
    return Storage(prefs);
  }

  // --- Auth token ---------------------------------------------------------

  String? get token => _prefs.getString(StorageKeys.token);

  bool get hasToken {
    final t = token;
    return t != null && t.isNotEmpty;
  }

  Future<void> setToken(String token) =>
      _prefs.setString(StorageKeys.token, token);

  Future<void> clearToken() => _prefs.remove(StorageKeys.token);

  // --- Cached user --------------------------------------------------------

  /// The last authenticated user as raw JSON, or null if none is cached.
  Map<String, dynamic>? get userJson {
    final raw = _prefs.getString(StorageKeys.user);
    if (raw == null || raw.isEmpty) return null;
    try {
      final decoded = jsonDecode(raw);
      return decoded is Map<String, dynamic> ? decoded : null;
    } on FormatException {
      return null;
    }
  }

  Future<void> setUserJson(Map<String, dynamic> json) =>
      _prefs.setString(StorageKeys.user, jsonEncode(json));

  Future<void> clearUser() => _prefs.remove(StorageKeys.user);

  // --- Locale -------------------------------------------------------------

  /// Persisted locale code (`ar` | `en`), or null to follow the device/default.
  String? get locale => _prefs.getString(StorageKeys.locale);

  Future<void> setLocale(String code) =>
      _prefs.setString(StorageKeys.locale, code);

  Future<void> clearLocale() => _prefs.remove(StorageKeys.locale);

  // --- FCM token ----------------------------------------------------------

  String? get fcmToken => _prefs.getString(StorageKeys.fcmToken);

  Future<void> setFcmToken(String token) =>
      _prefs.setString(StorageKeys.fcmToken, token);

  // --- Session teardown ---------------------------------------------------

  /// Clears everything tied to the authenticated session. Locale is preserved
  /// so the app keeps the user's language choice after logout.
  Future<void> clearSession() async {
    await Future.wait([
      clearToken(),
      clearUser(),
    ]);
  }
}
