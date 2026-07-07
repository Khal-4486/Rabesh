import '../core/api_client.dart';
import '../core/storage.dart';
import '../models/auth_result.dart';
import '../models/user.dart';

/// Wraps the public + session auth endpoints (API_CONTRACT.md → Auth).
/// Persists the Sanctum token and cached user through [Storage] on success.
class AuthService {
  AuthService(this._api, this._storage);

  final ApiClient _api;
  final Storage _storage;

  /// `POST /auth/register`. Customer → active; Merchant/Driver → pending (FR-1.*).
  /// Only `customer` and `driver` are creatable from mobile.
  Future<AuthResult> register({
    required String name,
    required String phone,
    required String email,
    required String password,
    required String passwordConfirmation,
    required String role,
    String? locale,
  }) async {
    final data = await _api.post('/auth/register', body: {
      'name': name,
      'phone': phone,
      'email': email,
      'password': password,
      'password_confirmation': passwordConfirmation,
      'role': role,
      if (locale != null) 'locale': locale,
    });
    final result = AuthResult.fromJson(data);
    await _persist(result);
    return result;
  }

  /// `POST /auth/login`. Accepts either an email or a phone as [identifier].
  /// Rejects pending/banned accounts server-side (FR-2.*).
  Future<AuthResult> login({
    required String identifier,
    required String password,
  }) async {
    final body = <String, dynamic>{
      'password': password,
      if (_looksLikeEmail(identifier)) 'email': identifier else 'phone': identifier,
    };
    final data = await _api.post('/auth/login', body: body);
    final result = AuthResult.fromJson(data);
    await _persist(result);
    return result;
  }

  /// `GET /auth/me` — current user + profile. Refreshes the cached user.
  Future<User> me() async {
    final data = await _api.get('/auth/me');
    final user = User.fromJson(data);
    await _storage.setUserJson(user.toJson());
    return user;
  }

  /// `POST /auth/logout` — revokes the current token, then clears local session.
  /// Network failures still clear the local session so the user is signed out.
  Future<void> logout() async {
    try {
      await _api.post('/auth/logout');
    } finally {
      await _storage.clearSession();
    }
  }

  /// `POST /auth/forgot-password` — sends a reset link (FR-2.5).
  Future<void> forgotPassword(String email) async {
    await _api.post('/auth/forgot-password', body: {'email': email});
  }

  /// `POST /auth/fcm-token` — register the device push token.
  Future<void> registerFcmToken(String fcmToken) async {
    await _api.post('/auth/fcm-token', body: {'fcm_token': fcmToken});
    await _storage.setFcmToken(fcmToken);
  }

  /// Returns the cached user without a network call, if a session exists.
  User? cachedUser() {
    final json = _storage.userJson;
    return json == null ? null : User.fromJson(json);
  }

  bool get hasSession => _storage.hasToken;

  Future<void> _persist(AuthResult result) async {
    await _storage.setToken(result.token);
    await _storage.setUserJson(result.user.toJson());
  }

  static bool _looksLikeEmail(String value) => value.contains('@');
}
