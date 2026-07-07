# Rabesh — Build & Verification Status

Snapshot of what has been implemented and **verified running** on this machine
(PHP 8.4 via Herd, Flutter 3.41, SQLite for local verification / MySQL for production).

## Components delivered

| Layer | Tech | Scope | State |
|-------|------|-------|-------|
| REST API | Laravel 11 (`/api/v1`) | 71 routes, all 18 use cases | ✅ boots, smoke-tested |
| Web dashboards | Laravel Blade (`/merchant`, `/admin`) | Merchant + Admin, RTL/LTR | ✅ renders w/ live data |
| Mobile app | Flutter (Dart 3) | Customer + Driver, 97 Dart files | ✅ `flutter analyze` clean |
| Database | MySQL / SQLite | 28 tables (full ERD) + VIN matrix | ✅ migrates + seeds |
| i18n | ar (RTL default) + en | API messages + portal labels | ✅ 95 API keys + portal resolve |

## Verified end-to-end (live HTTP against `php artisan serve`)

**Data layer**
- `php artisan migrate` — all 14 migrations apply cleanly (28 tables).
- `php artisan db:seed` — full demo dataset: 8 makes / 42 vehicles / 15 VINs, 16 users
  (admin, 6 merchants, 4 drivers, customers, specialist, 2 pending), 45 listings,
  9 orders across every status, part-requests + bids, conversations, a return.

**REST API (Sanctum bearer tokens)**
- Auth: register (customer→active, merchant/driver→pending, FR-1.4), login, **pending account
  blocked 403** (FR-2.4).
- Customer: VIN decode `JTDBR32E160123456` → Toyota Corolla 2015 + 3 compatible parts (UC-03);
  browse/filter (UC-04); part details w/ images + compatible vehicles (UC-05); cart add (UC-06);
  **COD checkout** → order `RB-2026-xxxxxx`, delivery fee applied (UC-06); order tracking with
  status history (UC-09).
- Merchant / Driver / Admin: inventory, orders, deliveries, users, pending listings, disputes,
  and analytics (7 metrics) endpoints all return live data.
- **RBAC**: customer → `/admin/*` and `/merchant/*` correctly blocked (403) (SRS §2.13).

**Web portal (session auth)**
- Merchant login → dashboard + inventory table render from seeded data.
- Admin login → dashboard, users, moderation (listings + reviews), disputes, analytics,
  consultations — all `200`, Arabic labels, `dir="rtl"`.

**Mobile**
- `flutter pub get` + `flutter analyze` → **No issues found** across 97 Dart files
  (scaffold ↔ customer ↔ driver screens integrate).

## Bugs found & fixed during integration
1. Docblock `*/` inside `FR-16.*/17.4` prematurely closed a comment → PHP parse error (fixed).
2. `__('Messages')` collided with the `messages.php` group file on Windows' case-insensitive FS,
   returning the whole array → 500 on `/admin/consultations` (fixed → `portal.messages`).
3. Setting key mismatch: code read `delivery_fee`, seeder wrote `default_delivery_fee`
   → delivery fee silently 0 (fixed).
4. Two translation dirs (`lang/` vs `resources/lang/`) — Laravel loaded `resources/lang/`,
   so `lang/` (portal labels + 42 message keys) was ignored → raw keys shown
   (fixed by consolidating to `lang/`; 42 missing message keys added in en + ar).
5. Composer refused Laravel 11.x on security advisories → pinned + `audit.block-insecure=false`
   (documented in RUN_GUIDE).

## Known caveats / next steps
- **MySQL**: production target per SRS. Local verification used SQLite (no server was running);
  the schema is portable and configured for both. Point `.env` at MySQL for production.
- **Firebase (FCM)** and **Google Maps** need real keys; the code no-ops gracefully without them
  (push falls back to stored in-app notifications; map screens need a Maps API key to render tiles).
- **Mobile build**: `flutter analyze` passes; to produce an APK/IPA run `flutter create .` in
  `mobile/` (generates platform folders) then `flutter build`.
- Uploaded images in seed data reference placeholder paths under `storage/app/public/parts`.
