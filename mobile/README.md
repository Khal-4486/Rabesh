# Rabesh — Mobile App

Flutter (Dart 3) client for **Rabesh**, the marketplace for used automotive parts.
It serves the two mobile-facing roles from the SRS: **Customer** and **Delivery Driver**.
Merchants and administrators use the Blade web portal.

## Stack

| Concern        | Choice |
|----------------|--------|
| Language       | Dart 3 (`sdk: ^3.5.0`) |
| HTTP           | `dio` (bearer interceptor, typed `ApiException`) |
| Routing        | `go_router` (auth + role redirect) |
| State          | `flutter_riverpod` |
| Persistence    | `shared_preferences` (Sanctum token + cached user) |
| i18n           | `flutter_localizations` + `intl` (Arabic RTL default, English) |
| Images         | `cached_network_image`, `image_picker` |
| Maps           | `google_maps_flutter` (live delivery tracking) |
| Push           | `firebase_messaging` (mirrors in-app notifications) |

## Backend

The app talks to the Laravel 11 REST API at `/api/v1` (see `../docs/API_CONTRACT.md`).
The base URL is a compile-time constant in `lib/core/env.dart`. The default,
`http://10.0.2.2:8000/api/v1`, targets a host machine `php artisan serve` from the
Android emulator.

Override it at build time without editing source:

```bash
flutter run --dart-define=RABESH_API_BASE_URL=https://api.rabesh.example/api/v1
```

## Project layout

```
lib/
  main.dart              app entrypoint (ProviderScope + bootstrap)
  app.dart               MaterialApp.router, theme, localization, RTL

  core/
    env.dart             API base URL + build config
    constants.dart       storage keys, roles, order statuses, pagination
    theme.dart           light + dark automotive themes
    storage.dart         token + user persistence (shared_preferences)
    api_client.dart      dio instance, bearer interceptor, ApiException mapping
    router.dart          go_router: all routes + auth/role redirect
    l10n/                app_en.arb, app_ar.arb

  models/                plain DTOs mirroring the API resources
  services/              one class per API area, returns typed models
  providers.dart         Riverpod providers wiring services + auth state

  features/
    auth/                SplashScreen, LoginScreen, RegisterScreen, PortalOnlyScreen
    customer/            (owned by the customer feature agent)
    driver/              (owned by the driver feature agent)

  shared/
    widgets/             loading / error / empty state widgets
```

## Getting started

```bash
flutter pub get
flutter gen-l10n      # generates lib/l10n/generated/app_localizations.dart
flutter run
```

## Localization

Arabic (`ar`) is the default locale and renders right-to-left. English (`en`) is the
fallback. Strings live in `lib/core/l10n/app_{ar,en}.arb` and are surfaced through the
generated `AppLocalizations`. Add a key to **both** ARB files, then re-run
`flutter gen-l10n`.

## Auth & roles

On launch `SplashScreen` restores any persisted Sanctum token and calls `/auth/me`.
`go_router` then redirects:

- **customer** → `CustomerShell`
- **driver** → `DriverShell`
- **merchant / admin** → `PortalOnlyScreen` (points to the web portal)
- unauthenticated → `LoginScreen`
