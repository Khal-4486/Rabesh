# Rabesh — Requirements Traceability Matrix

Maps every use case (UC-01 … UC-18) and its functional requirements (FR-*) to the concrete
artifacts that implement it: the REST endpoint (`API_CONTRACT.md`), the backend controller +
service + policy/enum (`ARCHITECTURE.md` layering), and the presentation layer — a **Flutter**
screen (`mobile/lib/features/**`) for Customer/Driver, or a **Blade** view
(`backend/resources/views/**`) for Merchant/Admin.

Path conventions (per `ARCHITECTURE.md`):
- API controllers: `backend/app/Http/Controllers/Api/*`
- Web (Blade) controllers: `backend/app/Http/Controllers/Web/*`
- Form Requests: `backend/app/Http/Requests/*`
- Services: `backend/app/Services/*`
- Policies: `backend/app/Policies/*` · RBAC middleware: `role:<role>` on routes
- API Resources: `backend/app/Http/Resources/*`
- Blade views: `backend/resources/views/{merchant,admin,auth}/*`
- Flutter screens: `mobile/lib/features/{auth,customer,driver}/*`

Enum classes referenced throughout live in `backend/app/Enums/*`
(`Role`, `UserStatus`, `PartCondition`, `PartStatus`, `OrderStatus`, `PartRequestStatus`,
`BidStatus`, `ReturnStatus`, `ReviewStatus`).

---

## UC-01 — Register (FR-1.1 … FR-1.4)
Create a Customer/Merchant/Driver account; Customer → `active`, Merchant/Driver → `pending`.

| Layer | Artifact |
|-------|----------|
| Endpoint | `POST /api/v1/auth/register` |
| API Controller | `app/Http/Controllers/Api/Auth/RegisterController.php` |
| Form Request | `app/Http/Requests/Auth/RegisterRequest.php` (name, phone unique, email unique, password confirmed, role, locale) |
| Service | `app/Services/AuthService.php` (assigns `UserStatus::Active` for customers, `UserStatus::Pending` for `Role::requiresApproval()` roles — FR-1.4) |
| Enums | `App\Enums\Role`, `App\Enums\UserStatus` |
| Resource | `app/Http/Resources/UserResource.php` |
| Blade (portal signup) | `resources/views/auth/register.blade.php` + `app/Http/Controllers/Web/Auth/RegisterController.php` (merchant self-registration) |
| Flutter | `mobile/lib/features/auth/register/register_screen.dart` · `mobile/lib/services/auth_service.dart` |

## UC-02 — Login / Authentication (FR-2.1 … FR-2.5)
Authenticate by email or phone; reject `pending`/`banned`; issue Sanctum token; password reset.

| Layer | Artifact |
|-------|----------|
| Endpoints | `POST /api/v1/auth/login`, `POST /api/v1/auth/logout`, `GET /api/v1/auth/me`, `POST /api/v1/auth/forgot-password`, `POST /api/v1/auth/fcm-token` |
| API Controller | `app/Http/Controllers/Api/Auth/LoginController.php`, `.../Auth/PasswordResetController.php`, `.../Auth/FcmTokenController.php` |
| Form Request | `app/Http/Requests/Auth/LoginRequest.php`, `.../Auth/ForgotPasswordRequest.php` |
| Service | `app/Services/AuthService.php` (rejects non-`active` status — FR-2.4; issues token) |
| Enums | `App\Enums\UserStatus` |
| Blade (portal login) | `resources/views/auth/login.blade.php` + `app/Http/Controllers/Web/Auth/LoginController.php` (session guard, merchant/admin only) |
| Flutter | `mobile/lib/features/auth/login/login_screen.dart`, `mobile/lib/features/auth/splash/splash_screen.dart` (token bootstrap + role routing) · `mobile/lib/services/auth_service.dart` |

## UC-03 — VIN Smart Matching (FR-3.1 … FR-3.4)
Decode a 17-char VIN → vehicle, then rank compatible parts.

| Layer | Artifact |
|-------|----------|
| Endpoint | `GET /api/v1/vin/{vin}` |
| API Controller | `app/Http/Controllers/Api/VinController.php` |
| Form Request | `app/Http/Requests/VinLookupRequest.php` (17-char VIN validation) |
| Service | `app/Services/VinMatchingService.php` (looks up `vin_matrix` → `Vehicle`, then ranks compatible `Part`s via `part_compatibilities`) |
| Models | `App\Models\VinEntry` (`vin_matrix`), `App\Models\Vehicle`, `App\Models\Part::compatibleVehicles()` |
| Resource | `app/Http/Resources/VehicleResource.php`, `app/Http/Resources/PartResource.php` |
| Flutter | `mobile/lib/features/customer/vin_search/vin_search_screen.dart` · `mobile/lib/services/catalog_service.dart` |

## UC-04 — Browse / Filter / Sort catalog (FR-4.1 … FR-4.5)
List parts with filters (make, model, category, condition, brand, price, city, `q`) and sort.

| Layer | Artifact |
|-------|----------|
| Endpoint | `GET /api/v1/parts` |
| API Controller | `app/Http/Controllers/Api/PartController.php@index` |
| Form Request | `app/Http/Requests/PartBrowseRequest.php` (filter/sort query validation) |
| Service | `app/Services/CatalogService.php` (applies filters + `sort=price_asc\|price_desc\|rating\|newest`; only `PartStatus::Active`) |
| Enums | `App\Enums\PartCondition`, `App\Enums\PartStatus` |
| Resource | `app/Http/Resources/PartResource.php` (paginated collection) |
| Flutter | `mobile/lib/features/customer/catalog/catalog_screen.dart`, `.../catalog/widgets/part_filter_sheet.dart` · `mobile/lib/services/catalog_service.dart` |

## UC-05 — View part details (FR-5.1 … FR-5.3)
Full listing incl. images, compatibility, merchant rating; increments `views_count`.

| Layer | Artifact |
|-------|----------|
| Endpoint | `GET /api/v1/parts/{id}` |
| API Controller | `app/Http/Controllers/Api/PartController.php@show` |
| Service | `app/Services/CatalogService.php@details` (eager-loads `images`, `compatibleVehicles`, `merchant.merchantProfile`) |
| Models | `App\Models\Part`, `App\Models\PartImage`, `App\Models\MerchantProfile` |
| Resource | `app/Http/Resources/PartResource.php` (detailed variant) |
| Flutter | `mobile/lib/features/customer/part_details/part_details_screen.dart` |

## UC-06 — Cart & Checkout / Place order (FR-6.1 … FR-6.5)
Manage cart, then convert cart → COD order with delivery address.

| Layer | Artifact |
|-------|----------|
| Endpoints | `GET/POST /api/v1/cart`, `PATCH/DELETE /api/v1/cart/{item}`, `POST /api/v1/orders` |
| API Controller | `app/Http/Controllers/Api/CartController.php`, `app/Http/Controllers/Api/OrderController.php@store` |
| Form Requests | `app/Http/Requests/Cart/AddCartItemRequest.php`, `.../Cart/UpdateCartItemRequest.php`, `app/Http/Requests/Orders/PlaceOrderRequest.php` (delivery_address, city, lat, lng) |
| Service | `app/Services/OrderService.php@placeFromCart` (subtotal/delivery_fee/total, generates `code` e.g. `RB-2026-000123`, sets `buyer_protection_until`, writes initial `order_status_history`, clears cart) |
| Enums | `App\Enums\OrderStatus` (initial `Pending`) |
| Models | `App\Models\CartItem`, `App\Models\Order`, `App\Models\OrderItem` |
| Resource | `app/Http/Resources/CartItemResource.php`, `app/Http/Resources/OrderResource.php` |
| Flutter | `mobile/lib/features/customer/cart/cart_screen.dart`, `mobile/lib/features/customer/checkout/checkout_screen.dart` · `mobile/lib/services/orders_service.dart` |

## UC-07 — Part Request & Reverse Auction / Bidding (FR-7.1 … FR-7.4)
Customer posts a request; merchants bid; customer accepts a bid → creates an order.

| Layer | Artifact |
|-------|----------|
| Endpoints | `POST/GET /api/v1/part-requests`, `GET /api/v1/part-requests/{id}`, `POST /api/v1/part-requests/{id}/bids/{bid}/accept` |
| API Controller | `app/Http/Controllers/Api/PartRequestController.php`, `app/Http/Controllers/Api/BidController.php@accept` |
| Form Request | `app/Http/Requests/PartRequests/CreatePartRequestRequest.php` (part_name, vehicle_id?, vin?, category_id?, description, photo?) |
| Service | `app/Services/BidService.php@acceptBid` (marks `BidStatus::Accepted`, other bids `Rejected`, request `PartRequestStatus::Fulfilled`, creates the `Order` via `OrderService` — FR-7.4/13.4) |
| Enums | `App\Enums\PartRequestStatus`, `App\Enums\BidStatus`, `App\Enums\PartCondition` |
| Models | `App\Models\PartRequest`, `App\Models\Bid` |
| Resource | `app/Http/Resources/PartRequestResource.php`, `app/Http/Resources/BidResource.php` |
| Flutter | `mobile/lib/features/customer/part_requests/part_requests_screen.dart`, `.../part_requests/part_request_detail_screen.dart` (bids list + accept) · `mobile/lib/services/requests_service.dart` |

## UC-08 — Consultation Chat (FR-8.1 … FR-8.4)
Customer ↔ merchant/specialist messaging with images; push on offline recipient.

| Layer | Artifact |
|-------|----------|
| Endpoints | `GET/POST /api/v1/conversations`, `GET/POST /api/v1/conversations/{id}/messages`, `POST /api/v1/conversations/{id}/read` |
| API Controller | `app/Http/Controllers/Api/ConversationController.php`, `app/Http/Controllers/Api/MessageController.php` |
| Form Request | `app/Http/Requests/Chat/StartConversationRequest.php`, `.../Chat/SendMessageRequest.php` (body?, image?) |
| Service | `app/Services/ChatService.php` (persists message, updates `last_message_at`, triggers push on offline recipient — FR-8.4) + `app/Services/NotificationService.php` |
| Models | `App\Models\Conversation`, `App\Models\Message` |
| Resource | `app/Http/Resources/ConversationResource.php`, `app/Http/Resources/MessageResource.php` |
| Flutter | `mobile/lib/features/customer/chat/conversations_screen.dart`, `.../chat/chat_screen.dart` · `mobile/lib/services/chat_service.dart` |

## UC-09 — Order tracking & history (FR-9.1 … FR-9.3)
Customer views order history, status timeline, and live driver location.

| Layer | Artifact |
|-------|----------|
| Endpoints | `GET /api/v1/orders`, `GET /api/v1/orders/{id}`, `GET /api/v1/orders/{id}/tracking` |
| API Controller | `app/Http/Controllers/Api/OrderController.php@index,@show,@tracking` |
| Service | `app/Services/OrderService.php@tracking` (status history + `latestDriverLocation`) |
| Models | `App\Models\Order::statusHistory()`, `App\Models\Order::latestDriverLocation()`, `App\Models\OrderStatusHistory`, `App\Models\DriverLocation` |
| Resource | `app/Http/Resources/OrderResource.php`, `app/Http/Resources/OrderTrackingResource.php` |
| Flutter | `mobile/lib/features/customer/orders/orders_screen.dart`, `.../orders/order_detail_screen.dart`, `.../tracking/tracking_screen.dart` (map + polling) |

## UC-10 — Return request / Buyer Protection (FR-10.1 … FR-10.4)
Customer files a return within the protection window; order → `under_review`.

| Layer | Artifact |
|-------|----------|
| Endpoint | `POST /api/v1/orders/{id}/return` |
| API Controller | `app/Http/Controllers/Api/ReturnRequestController.php@store` |
| Form Request | `app/Http/Requests/Returns/CreateReturnRequest.php` (reason, description, images[]) |
| Service | `app/Services/OrderService.php@openReturn` (checks `Order::withinBuyerProtection()`, sets `OrderStatus::UnderReview`, creates `ReturnRequest` `ReturnStatus::UnderReview`) |
| Enums | `App\Enums\ReturnStatus`, `App\Enums\OrderStatus` |
| Models | `App\Models\ReturnRequest`, `App\Models\ReturnRequestImage` |
| Resource | `app/Http/Resources/ReturnRequestResource.php` |
| Flutter | `mobile/lib/features/customer/returns/return_request_screen.dart` |

## UC-11 — Rate & Review merchant (FR-11.1 … FR-11.3)
Customer reviews a completed order; review is moderated before publishing.

| Layer | Artifact |
|-------|----------|
| Endpoint (submit) | `POST /api/v1/orders/{id}/review` |
| Endpoint (moderation) | `GET /api/v1/admin/reviews/pending`, `PATCH /api/v1/admin/reviews/{id}/approve\|reject` (FR-11.3) |
| API Controller | `app/Http/Controllers/Api/ReviewController.php@store`, `app/Http/Controllers/Api/Admin/ReviewModerationController.php` |
| Form Request | `app/Http/Requests/Reviews/CreateReviewRequest.php` (rating 1..5, comment) |
| Service | `app/Services/ReviewService.php` (creates `ReviewStatus::Pending`; on approve recomputes `MerchantProfile.avg_rating`/`ratings_count`) |
| Enums | `App\Enums\ReviewStatus` |
| Models | `App\Models\Review`, `App\Models\MerchantProfile` |
| Resource | `app/Http/Resources/ReviewResource.php` |
| Flutter | `mobile/lib/features/customer/reviews/review_screen.dart` |
| Blade (moderation) | `resources/views/admin/reviews/index.blade.php` + `app/Http/Controllers/Web/Admin/ReviewController.php` |

## UC-12 — Merchant inventory management (FR-12.1 … FR-12.5)
Merchant CRUDs listings (new → `pending`, ≥1 photo required) and updates stock.

| Layer | Artifact |
|-------|----------|
| Endpoints | `GET/POST /api/v1/merchant/parts`, `GET/PUT/DELETE /api/v1/merchant/parts/{id}`, `POST/DELETE /api/v1/merchant/parts/{id}/images[/{img}]`, `PATCH /api/v1/merchant/parts/{id}/stock` |
| API Controller | `app/Http/Controllers/Api/Merchant/PartController.php`, `.../Merchant/PartImageController.php` |
| Form Request | `app/Http/Requests/Merchant/StorePartRequest.php`, `.../Merchant/UpdatePartRequest.php` (≥1 image — FR-12.3), `.../Merchant/UpdateStockRequest.php` |
| Service | `app/Services/PartService.php` (creates as `PartStatus::Pending`; `markSold`/`markOutOfStock` — FR-12.5) |
| Policy | `app/Policies/PartPolicy.php` (merchant owns the part) + `role:merchant` middleware (must be `active`) |
| Enums | `App\Enums\PartStatus`, `App\Enums\PartCondition` |
| Models | `App\Models\Part`, `App\Models\PartImage`, `App\Models\PartCompatibility` (pivot) |
| Blade | `resources/views/merchant/parts/{index,create,edit}.blade.php` + `app/Http/Controllers/Web/Merchant/PartController.php` |

## UC-13 — Merchant responds to part requests / bids (FR-13.1 … FR-13.4)
Merchant views open requests matching inventory and submits bids.

| Layer | Artifact |
|-------|----------|
| Endpoints | `GET /api/v1/merchant/part-requests`, `POST /api/v1/merchant/part-requests/{id}/bids` |
| API Controller | `app/Http/Controllers/Api/Merchant/PartRequestController.php`, `.../Merchant/BidController.php@store` |
| Form Request | `app/Http/Requests/Merchant/StoreBidRequest.php` (price, condition, availability, photo?) |
| Service | `app/Services/BidService.php@placeBid` (creates `BidStatus::Submitted`, notifies customer) |
| Enums | `App\Enums\BidStatus`, `App\Enums\PartCondition`, `App\Enums\PartRequestStatus` |
| Models | `App\Models\Bid`, `App\Models\PartRequest` |
| Blade | `resources/views/merchant/requests/{index,show}.blade.php` + `app/Http/Controllers/Web/Merchant/PartRequestController.php` |

## UC-14 — Merchant order fulfillment (FR-14.1 … FR-14.3)
Merchant reviews incoming orders and transitions accept/reject/ready-for-pickup.

| Layer | Artifact |
|-------|----------|
| Endpoints | `GET /api/v1/merchant/orders`, `GET /api/v1/merchant/orders/{id}`, `PATCH /api/v1/merchant/orders/{id}/accept\|reject\|ready` |
| API Controller | `app/Http/Controllers/Api/Merchant/OrderController.php` |
| Service | `app/Services/OrderService.php@transition` (validates via `OrderStatus::canTransitionTo()`, writes `order_status_history`, fires notification — FR-14.2/14.3) |
| Policy | `app/Policies/OrderPolicy.php` (merchant owns the order) |
| Enums | `App\Enums\OrderStatus` (`Pending→Accepted\|Rejected`, `Accepted→ReadyForPickup`) |
| Models | `App\Models\Order`, `App\Models\OrderStatusHistory` |
| Blade | `resources/views/merchant/orders/{index,show}.blade.php` + `app/Http/Controllers/Web/Merchant/OrderController.php` |

## UC-15 — Driver delivery workflow (FR-15.1 … FR-15.4)
Driver views tasks, claims one, updates delivery status, and pushes live location.

| Layer | Artifact |
|-------|----------|
| Endpoints | `GET /api/v1/driver/deliveries`, `POST /api/v1/driver/deliveries/{order}/accept`, `PATCH /api/v1/driver/deliveries/{order}/status`, `POST /api/v1/driver/deliveries/{order}/location` |
| API Controller | `app/Http/Controllers/Api/Driver/DeliveryController.php`, `.../Driver/DriverLocationController.php` |
| Form Request | `app/Http/Requests/Driver/UpdateDeliveryStatusRequest.php` (picked_up\|out_for_delivery\|delivered, cod_collected?), `.../Driver/LocationPingRequest.php` (lat, lng) |
| Service | `app/Services/OrderService.php@driverTransition` (assigns `driver_id`, `ReadyForPickup→OutForDelivery→Delivered`, sets `cod_collected`) + `app/Services/DeliveryService.php` |
| Policy | `app/Policies/OrderPolicy.php` (assigned driver) + `role:driver` middleware (`active`) |
| Enums | `App\Enums\OrderStatus` |
| Models | `App\Models\Order`, `App\Models\DriverLocation`, `App\Models\OrderStatusHistory` |
| Flutter | `mobile/lib/features/driver/deliveries/deliveries_screen.dart`, `.../delivery_detail/delivery_detail_screen.dart`, `.../status_update/status_update_screen.dart`, `.../navigation/navigation_screen.dart` · `mobile/lib/services/delivery_service.dart` |

## UC-16 — Admin: user & listing approval (FR-16.1 … FR-16.4)
Admin approves/rejects/bans users and moderates pending listings.

| Layer | Artifact |
|-------|----------|
| Endpoints | `GET /api/v1/admin/users`, `PATCH /api/v1/admin/users/{id}/approve\|reject\|ban`, `GET /api/v1/admin/parts/pending`, `PATCH /api/v1/admin/parts/{id}/approve\|reject` |
| API Controller | `app/Http/Controllers/Api/Admin/UserController.php`, `.../Admin/PartModerationController.php` |
| Service | `app/Services/Admin/ModerationService.php` (sets `UserStatus`/`PartStatus`, stamps `approved_at`/`rejected_reason`, writes `audit_logs`, notifies) |
| Policy | `role:admin` middleware |
| Enums | `App\Enums\UserStatus`, `App\Enums\PartStatus` |
| Models | `App\Models\User`, `App\Models\Part`, `App\Models\AuditLog` |
| Blade | `resources/views/admin/users/index.blade.php`, `resources/views/admin/parts/pending.blade.php` + `app/Http/Controllers/Web/Admin/UserController.php`, `.../Admin/PartController.php` |

## UC-17 — Admin: dispute resolution (FR-17.1 … FR-17.4)
Admin reviews return disputes, approves/rejects, and views analytics.

| Layer | Artifact |
|-------|----------|
| Endpoints | `GET /api/v1/admin/disputes`, `PATCH /api/v1/admin/disputes/{id}/approve\|reject`, `GET /api/v1/admin/analytics` |
| API Controller | `app/Http/Controllers/Api/Admin/DisputeController.php`, `.../Admin/AnalyticsController.php` |
| Service | `app/Services/Admin/DisputeService.php` (sets `ReturnStatus::Approved\|Rejected`, drives order back to `Completed`/refund, records `resolved_by`/`resolution_note`, `audit_logs`), `app/Services/AnalyticsService.php` (orders/users/listings counts — FR-17.4) |
| Enums | `App\Enums\ReturnStatus`, `App\Enums\OrderStatus` |
| Models | `App\Models\ReturnRequest`, `App\Models\Order`, `App\Models\AuditLog` |
| Blade | `resources/views/admin/disputes/{index,show}.blade.php`, `resources/views/admin/analytics/index.blade.php` + `app/Http/Controllers/Web/Admin/DisputeController.php`, `.../Admin/DashboardController.php` |

## UC-18 — Admin: chat moderation (FR-18.1 … FR-18.3)
Admin reviews flagged conversations and takes moderation action.

| Layer | Artifact |
|-------|----------|
| Endpoints | `GET /api/v1/admin/conversations/flagged`, `POST /api/v1/admin/conversations/{id}/action` |
| API Controller | `app/Http/Controllers/Api/Admin/ConversationModerationController.php` |
| Form Request | `app/Http/Requests/Admin/ConversationActionRequest.php` (action: warn\|close\|unflag, note) |
| Service | `app/Services/Admin/ChatModerationService.php` (reads `is_flagged`/`flagged_reason`, applies action, writes `audit_logs`) |
| Models | `App\Models\Conversation`, `App\Models\Message`, `App\Models\AuditLog` |
| Blade | `resources/views/admin/conversations/{index,show}.blade.php` + `app/Http/Controllers/Web/Admin/ConversationController.php` |

---

## Cross-cutting concerns

| Concern | FR / SRS | Artifacts |
|---------|----------|-----------|
| RBAC enforcement | SRS §2.13 | `role:<role>` middleware on `routes/api.php` + `routes/web.php`; `App\Enums\Role`; `App\Models\User::hasRole()/isActive()`; policies in `app/Policies/*` |
| Order state machine | API_CONTRACT "Order status machine" | `App\Enums\OrderStatus::canTransitionTo()/allowedNext()`; enforced in `app/Services/OrderService.php`; every transition writes `App\Models\OrderStatusHistory` |
| Notifications (in-app + FCM) | FR-8.4/9.1/9.2/13.x/17.x | `app/Services/NotificationService.php`, `app/Notifications/*`, `users.fcm_token` + `User::routeNotificationForFcm()`; `GET /api/v1/notifications`, `POST /api/v1/notifications/{id}/read` |
| Live tracking | FR-9.3 / FR-15.3 | `App\Models\DriverLocation`, `Order::latestDriverLocation()`; polling in `mobile/lib/features/customer/tracking/*` and `mobile/lib/features/driver/navigation/*` |
| Buyer protection window | FR-6.5 / FR-10.* | `orders.buyer_protection_until`, `Order::withinBuyerProtection()`, `settings.buyer_protection_hours` |
| Part-request expiry | FR-7.* | `part_requests.expires_at`, `App\Enums\PartRequestStatus::Expired`, `settings.part_request_expiry_hours` (scheduled sweep in `routes/console.php`) |
| Localization (ar/en, RTL) | SRS §2.14 | `resources/lang/{ar,en}`, `Accept-Language` handling; Flutter `mobile/lib/core/l10n` |
| Reference data | API_CONTRACT "Reference data" | `GET /api/v1/categories\|makes\|makes/{make}/models` → `app/Http/Controllers/Api/ReferenceController.php`; `App\Models\Category`, `VehicleMake`, `VehicleModel` |
| Audit trail | SRS §2.14.3 | `App\Models\AuditLog` written by all admin/dispute/moderation services |
| Seed data (accounts, catalog, VINs) | RUN_GUIDE §1.7–1.8 | `database/seeders/DatabaseSeeder.php` and per-domain seeders (`UserSeeder`, `VehicleSeeder`, `VinMatrixSeeder`, `CategorySeeder`, `PartSeeder`) |
