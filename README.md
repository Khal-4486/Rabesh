# Rabesh — Integrated Marketplace for Used Automotive Parts

Rabesh digitizes the used automotive-parts trade ("Rabesh") into a single, technically
verified digital marketplace with VIN-based smart matching, expert consultation, a
reverse-auction part-request mechanism, and Cash-on-Delivery order & delivery management.

This repository is the implementation of the **Milestone 2 SRS** and follows its mandated
technology stack exactly.

## Architecture at a glance

| Component | Users | Technology |
|-----------|-------|------------|
| **Backend REST API** | all clients | Laravel 11 (PHP), Sanctum auth, MySQL |
| **Web Dashboards** | Merchant, Administrator | Laravel Blade (server-rendered) |
| **Mobile App** | Customer, Delivery Driver | Flutter (Dart), single codebase |
| **Database** | — | MySQL 8 relational DB + localized VIN matrix |
| **Real-time / Push** | chat, tracking | Firebase Cloud Messaging + broadcasting |
| **Maps** | delivery navigation | Mapping SDK (google_maps_flutter) |

```
rabesh/
├── backend/         Laravel 11 app: REST API (/api/v1) + Blade dashboards (/merchant, /admin)
├── mobile/          Flutter app: Customer + Delivery Driver (role-based)
└── docs/            Architecture, data model (ERD), API contract, run guide
```

## The four roles (SRS §2.9.3)

- **Customer** (mobile) — VIN smart search, browse/filter, part details, cart + COD order,
  post part requests (reverse auction), consultation chat, order/delivery tracking,
  returns/refunds (Buyer Protection), ratings & reviews.
- **Merchant** (web) — inventory management (verified listings w/ mandatory real photos),
  bid on part requests, process orders through hand-off to delivery.
- **Delivery Driver** (mobile) — receive/accept delivery tasks, map navigation, status
  updates, confirm COD collection.
- **Administrator** (web) — approve merchants/drivers, moderate listings, manage users,
  resolve Buyer-Protection disputes, supervise consultations, platform analytics.

## Getting started

See **[docs/RUN_GUIDE.md](docs/RUN_GUIDE.md)** for full setup. Quick version:

```bash
# Backend (Laravel API + Blade dashboards)
cd backend
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan serve            # http://127.0.0.1:8000

# Mobile (Flutter — Customer & Driver)
cd ../mobile
flutter pub get
flutter run                  # pick a device/emulator
```

Seeded demo accounts (password `password` for all) are listed in
[docs/RUN_GUIDE.md](docs/RUN_GUIDE.md).

## Traceability

Every feature maps to an SRS use case (UC-01…UC-18) and functional requirement (FR-x.y).
See [docs/TRACEABILITY.md](docs/TRACEABILITY.md) for the full matrix, and
[docs/BUILD_STATUS.md](docs/BUILD_STATUS.md) for what has been implemented and verified running.
