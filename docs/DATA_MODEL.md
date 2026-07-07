# Rabesh — Data Model (ERD)

The canonical relational schema. Every migration and Eloquent model **must** match this.
MySQL 8, InnoDB, `utf8mb4`. All tables have `id` BIGINT PK and `created_at/updated_at`
timestamps unless noted.

## Enumerations (stored as string columns, validated in code)

| Enum | Values |
|------|--------|
| `users.role` | `customer`, `merchant`, `driver`, `admin` |
| `users.status` | `active`, `pending`, `rejected`, `banned` |
| `parts.condition` | `new`, `used`, `refurbished` |
| `parts.status` | `pending`, `active`, `rejected`, `sold`, `out_of_stock` |
| `orders.status` | `pending`, `accepted`, `rejected`, `ready_for_pickup`, `out_for_delivery`, `delivered`, `completed`, `cancelled`, `under_review` |
| `part_requests.status` | `open`, `fulfilled`, `expired`, `closed` |
| `bids.status` | `submitted`, `accepted`, `rejected` |
| `return_requests.status` | `under_review`, `approved`, `rejected` |
| `reviews.status` | `pending`, `approved`, `rejected` |
| `orders.payment_method` | `cod` (only) |

## Tables

### Identity & access
- **users** — `id, name, phone (unique), email (unique), password, role, status,
  avatar_path, locale (ar|en, default ar), fcm_token, last_login_at, timestamps`
- **merchant_profiles** — `id, user_id → users, shop_name, description, address, city,
  latitude, longitude, avg_rating (decimal 3,2 default 0), ratings_count (default 0),
  timestamps`
- **personal_access_tokens** — Sanctum default.
- **password_reset_tokens**, **sessions** — Laravel defaults (sessions used by Blade portal).

### Vehicles & localized VIN matrix (SRS §2.8.3 localized, manually seeded)
- **vehicle_makes** — `id, name (unique), country`
- **vehicle_models** — `id, make_id → vehicle_makes, name`
- **vehicles** — decoded vehicle identity: `id, make_id → vehicle_makes,
  model_id → vehicle_models, year (smallint), engine (string), body_type (nullable)`
  · unique(make_id, model_id, year, engine)
- **vin_matrix** — localized decode table: `id, vin (char 17, unique), vehicle_id → vehicles,
  notes` (prototype: seeded sample VINs → vehicle)

### Catalog
- **categories** — `id, name, slug (unique), parent_id (nullable → categories), icon`
- **parts** — the listing: `id, merchant_id → users, category_id → categories, title,
  slug, description, condition, oem_number (nullable), brand (nullable), price (decimal 10,2),
  currency (default LYD), stock (int default 1), status, city, latitude, longitude,
  views_count (default 0), rejected_reason (nullable), approved_at (nullable), timestamps`
- **part_images** — `id, part_id → parts, path, is_primary (bool)` (≥1 required, FR-12.3)
- **part_compatibilities** — pivot parts↔vehicles: `id, part_id → parts, vehicle_id → vehicles`
  · unique(part_id, vehicle_id)
- **favorites** — `id, customer_id → users, part_id → parts` · unique(customer_id, part_id)

### Cart & orders
- **cart_items** — `id, customer_id → users, part_id → parts, quantity` · unique(customer_id, part_id)
- **orders** — `id, code (unique, e.g. RB-2026-000123), customer_id → users,
  merchant_id → users, driver_id (nullable → users), status, payment_method (cod),
  subtotal, delivery_fee (default 0), total, delivery_address, delivery_city,
  delivery_latitude, delivery_longitude, buyer_protection_until (datetime nullable),
  cod_collected (bool default false), placed_at, timestamps`
- **order_items** — `id, order_id → orders, part_id (nullable → parts), title_snapshot,
  price_snapshot, quantity`
- **order_status_history** — `id, order_id → orders, status, note (nullable),
  changed_by (nullable → users), created_at` (drives tracking + notifications, FR-9.1/9.2)
- **driver_locations** — live tracking: `id, order_id → orders, driver_id → users,
  latitude, longitude, recorded_at` (FR-9.3)

### Reverse auction
- **part_requests** — `id, customer_id → users, category_id (nullable), vehicle_id (nullable),
  vin (nullable), part_name, description, photo_path (nullable), status, expires_at, timestamps`
- **bids** — `id, part_request_id → part_requests, merchant_id → users, price, condition,
  availability (string), photo_path (nullable), status, timestamps`
  (accepting a bid → creates an order, FR-7.4/13.4)

### Consultation chat (SRS §2.7 UC-08, UC-18)
- **conversations** — `id, customer_id → users, merchant_id (nullable → users),
  specialist_id (nullable → users), part_id (nullable → parts), subject,
  is_flagged (bool default false), flagged_reason (nullable), last_message_at, timestamps`
- **messages** — `id, conversation_id → conversations, sender_id → users, body (nullable),
  image_path (nullable), read_at (nullable), created_at`

### Buyer protection, reviews, moderation
- **return_requests** — `id, order_id → orders, customer_id → users, reason,
  description (nullable), status, resolved_by (nullable → users), resolution_note (nullable),
  timestamps`
- **return_request_images** — `id, return_request_id → return_requests, path`
- **reviews** — `id, order_id → orders, customer_id → users, merchant_id → users,
  rating (tinyint 1..5), comment (nullable), status, timestamps` · unique(order_id)
- **audit_logs** — `id, user_id (nullable → users), action, subject_type, subject_id,
  meta (json nullable), ip, created_at` (admin/dispute accountability, SRS §2.14.3)
- **settings** — `id, key (unique), value, type` (buyer_protection_hours,
  part_request_expiry_hours, delivery_fee, etc.)
- **notifications** — Laravel default notifications table (in-app + FCM mirror).

## Key relationships
- user (merchant) 1—1 merchant_profile; 1—N parts; 1—N bids; 1—N orders (as merchant).
- user (customer) 1—N orders, cart_items, part_requests, favorites, reviews.
- user (driver) 1—N orders (as driver), driver_locations.
- part N—N vehicles (via part_compatibilities); 1—N part_images.
- order 1—N order_items, order_status_history, driver_locations; 1—1 return_request; 1—1 review.
- part_request 1—N bids.
- conversation 1—N messages.

## ERD (Mermaid)
```mermaid
erDiagram
  users ||--o| merchant_profiles : has
  users ||--o{ parts : sells
  users ||--o{ orders : places
  users ||--o{ cart_items : owns
  users ||--o{ part_requests : posts
  users ||--o{ bids : submits
  users ||--o{ favorites : saves
  users ||--o{ reviews : writes
  categories ||--o{ parts : classifies
  parts ||--o{ part_images : has
  parts ||--o{ part_compatibilities : fits
  vehicles ||--o{ part_compatibilities : fitted_by
  vehicle_makes ||--o{ vehicle_models : has
  vehicle_makes ||--o{ vehicles : of
  vehicle_models ||--o{ vehicles : of
  vehicles ||--o{ vin_matrix : decoded_as
  orders ||--o{ order_items : contains
  orders ||--o{ order_status_history : tracks
  orders ||--o{ driver_locations : located
  orders ||--o| return_requests : may_have
  orders ||--o| reviews : may_have
  part_requests ||--o{ bids : receives
  conversations ||--o{ messages : holds
  return_requests ||--o{ return_request_images : evidence
```
