import 'json.dart';
import 'user.dart';

/// The payload returned by `/auth/login` and `/auth/register`: a Sanctum token
/// and the authenticated user (API_CONTRACT.md, UC-01 / UC-02).
class AuthResult {
  const AuthResult({
    required this.token,
    required this.user,
  });

  final String token;
  final User user;

  factory AuthResult.fromJson(dynamic json) {
    final map = asMap(json);
    return AuthResult(
      token: asString(map['token'] ?? map['access_token']),
      user: User.fromJson(map['user'] ?? map),
    );
  }
}
