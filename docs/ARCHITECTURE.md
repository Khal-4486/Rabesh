# Rabesh — Architecture & Conventions

## Topology
```
 ┌────────────────────┐        ┌────────────────────┐
 │  Flutter mobile     │        │  Blade web portal   │
 │  Customer + Driver  │        │  Merchant + Admin   │
 └─────────┬──────────┘        └─────────┬──────────┘
           │  HTTPS/JSON (Bearer)          │  session (server-rendered)
           ▼                               ▼
        ┌──────────────────────────────────────────┐
        │        Laravel 11 application              │
        │  /api/v1 REST  ·  /merchant /admin Blade   │
        │  Controllers → Services → Eloquent (MVC)   │
        └───────────────┬───────────────┬────────────┘
                        │               │
                   ┌────▼────┐     ┌────▼──────────┐
                   │  MySQL  │     │ Firebase FCM   │
                   │   8.x   │     │ + broadcasting │
                   └─────────┘     └────────────────┘
```

## Backend layering (SRS §2.14.4 — MVC, modular)
- **Routes** (`routes/api.php`, `routes/web.php`) → thin.
- **Controllers** (`app/Http/Controllers/Api/*`, `.../Web/*`) → validation + orchestration.
- **Form Requests** (`app/Http/Requests/*`) → input validation (FR error messages).
- **Services** (`app/Services/*`) → business logic: `VinMatchingService`, `OrderService`,
  `BidService`, `NotificationService`, `AnalyticsService`.
- **Policies** (`app/Policies/*`) + `role` middleware → RBAC (SRS §2.13).
- **API Resources** (`app/Http/Resources/*`) → JSON shaping per API_CONTRACT.md.
- **Notifications** (`app/Notifications/*`) → in-app + FCM channel.

## Conventions
- PHP: PSR-12, typed properties, Laravel 11 idioms. Dart: `flutter_lints`.
- Money: decimal(10,2), currency `LYD`. Never floats for money in logic.
- Enums: PHP `enum` classes in `app/Enums/*` mirroring DATA_MODEL enum tables.
- All list endpoints paginate. All writes validated by a FormRequest.
- Localization: `resources/lang/{ar,en}`; Flutter `l10n`. Arabic is RTL default.
- Auth tokens: Sanctum personal access tokens for mobile; session guard for Blade.

## Flutter structure (clean, feature-first — SRS §2.14.4)
```
mobile/lib/
  main.dart, app.dart
  core/        theme, router (go_router), api client (dio), storage, constants, l10n
  models/      dto classes mirroring API resources
  services/    auth, catalog, orders, requests, chat, delivery, notifications
  features/
    auth/      login, register, splash
    customer/  home, vin_search, catalog, part_details, cart, checkout, orders,
               tracking, part_requests, chat, returns, reviews, favorites, profile
    driver/    deliveries, delivery_detail, navigation, status_update
  shared/      widgets, error handling
```
Role after login routes to Customer or Driver shell (bottom nav). Merchant/Admin are
web-only and rejected on mobile with a message pointing to the portal.

## Real-time & push
- Push: Firebase Cloud Messaging (`fcm_token` on users). `NotificationService` sends on
  every order status change, new bid, new message, dispute decision.
- Chat & live tracking: polling fallback (implemented) + broadcasting-ready
  (`ShouldBroadcast` events) so a WebSocket driver can be added without code changes.

## Environments
- Local dev: MySQL (mandated). A SQLite fallback is documented in RUN_GUIDE for quick
  verification only. File uploads on `local` disk (`storage/app/public`, symlinked).
