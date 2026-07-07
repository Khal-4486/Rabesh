/// Build-time environment configuration for the Rabesh mobile app.
///
/// The API base URL can be overridden at build time without touching source:
///
/// ```bash
/// flutter run --dart-define=RABESH_API_BASE_URL=https://api.rabesh.example/api/v1
/// ```
///
/// The default targets a Laravel `php artisan serve` running on the host machine
/// as seen from the Android emulator (`10.0.2.2` maps to the host's `localhost`).
class Env {
  const Env._();

  /// Base URL of the Laravel REST API (see `docs/API_CONTRACT.md`, base `/api/v1`).
  static const String apiBaseUrl = String.fromEnvironment(
    'RABESH_API_BASE_URL',
    defaultValue: 'http://10.0.2.2:8000/api/v1',
  );

  /// Origin of the web portal merchants/admins are pointed to on mobile.
  static const String webPortalUrl = String.fromEnvironment(
    'RABESH_WEB_PORTAL_URL',
    defaultValue: 'http://10.0.2.2:8000',
  );

  /// Connection / receive timeouts for HTTP calls, in milliseconds.
  static const int connectTimeoutMs = int.fromEnvironment(
    'RABESH_CONNECT_TIMEOUT_MS',
    defaultValue: 20000,
  );

  static const int receiveTimeoutMs = int.fromEnvironment(
    'RABESH_RECEIVE_TIMEOUT_MS',
    defaultValue: 30000,
  );

  /// When true, dio logs request/response bodies. Off in release by default.
  static const bool enableHttpLogging = bool.fromEnvironment(
    'RABESH_HTTP_LOGGING',
    defaultValue: !bool.fromEnvironment('dart.vm.product'),
  );
}
