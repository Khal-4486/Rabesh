/// App-wide constant values that mirror the backend enums and contract.
///
/// Enum *values* here are the raw strings the API sends and expects; they match
/// `backend/app/Enums/*` exactly. Do not localize these — they are wire values.
class AppConstants {
  const AppConstants._();

  static const String appName = 'Rabesh';
  static const String currency = 'LYD';

  static const int defaultPerPage = 15;
  static const int maxPartImages = 8;

  /// Polling interval used by chat/tracking fallbacks (see ARCHITECTURE.md).
  static const Duration pollInterval = Duration(seconds: 6);

  /// Locales the app supports. Arabic is the default and renders RTL.
  static const String localeAr = 'ar';
  static const String localeEn = 'en';
}

/// `shared_preferences` keys (single source of truth for [Storage]).
class StorageKeys {
  const StorageKeys._();

  static const String token = 'rabesh.auth.token';
  static const String user = 'rabesh.auth.user';
  static const String locale = 'rabesh.locale';
  static const String fcmToken = 'rabesh.fcm.token';
}

/// `users.role` — mirrors `App\Enums\Role`.
class Roles {
  const Roles._();

  static const String customer = 'customer';
  static const String merchant = 'merchant';
  static const String driver = 'driver';
  static const String admin = 'admin';

  /// Roles served by the mobile app; the rest are pointed to the web portal.
  static const Set<String> mobile = {customer, driver};
}

/// `users.status` — mirrors `App\Enums\UserStatus`.
class UserStatuses {
  const UserStatuses._();

  static const String active = 'active';
  static const String pending = 'pending';
  static const String rejected = 'rejected';
  static const String banned = 'banned';
}

/// `parts.condition` — mirrors `App\Enums\PartCondition`.
class PartConditions {
  const PartConditions._();

  static const String isNew = 'new';
  static const String used = 'used';
  static const String refurbished = 'refurbished';

  static const List<String> all = [isNew, used, refurbished];
}

/// `parts.status` — mirrors `App\Enums\PartStatus`.
class PartStatuses {
  const PartStatuses._();

  static const String pending = 'pending';
  static const String active = 'active';
  static const String rejected = 'rejected';
  static const String sold = 'sold';
  static const String outOfStock = 'out_of_stock';
}

/// `orders.status` — mirrors `App\Enums\OrderStatus`.
class OrderStatuses {
  const OrderStatuses._();

  static const String pending = 'pending';
  static const String accepted = 'accepted';
  static const String rejected = 'rejected';
  static const String readyForPickup = 'ready_for_pickup';
  static const String outForDelivery = 'out_for_delivery';
  static const String delivered = 'delivered';
  static const String completed = 'completed';
  static const String cancelled = 'cancelled';
  static const String underReview = 'under_review';

  /// Statuses at which an order is still "live" for a driver.
  static const Set<String> driverActive = {
    readyForPickup,
    outForDelivery,
  };

  /// Statuses at which the customer can no longer expect movement.
  static const Set<String> terminal = {completed, rejected, cancelled};
}

/// Driver status-update actions accepted by
/// `PATCH /driver/deliveries/{order}/status` (API_CONTRACT.md).
class DriverStatusActions {
  const DriverStatusActions._();

  static const String pickedUp = 'picked_up';
  static const String outForDelivery = 'out_for_delivery';
  static const String delivered = 'delivered';
}

/// `part_requests.status` — mirrors `App\Enums\PartRequestStatus`.
class PartRequestStatuses {
  const PartRequestStatuses._();

  static const String open = 'open';
  static const String fulfilled = 'fulfilled';
  static const String expired = 'expired';
  static const String closed = 'closed';
}

/// `bids.status` — mirrors `App\Enums\BidStatus`.
class BidStatuses {
  const BidStatuses._();

  static const String submitted = 'submitted';
  static const String accepted = 'accepted';
  static const String rejected = 'rejected';
}

/// `return_requests.status` — mirrors `App\Enums\ReturnStatus`.
class ReturnStatuses {
  const ReturnStatuses._();

  static const String underReview = 'under_review';
  static const String approved = 'approved';
  static const String rejected = 'rejected';
}

/// `reviews.status` — mirrors `App\Enums\ReviewStatus`.
class ReviewStatuses {
  const ReviewStatuses._();

  static const String pending = 'pending';
  static const String approved = 'approved';
  static const String rejected = 'rejected';
}

/// Sort keys accepted by `GET /parts?sort=` (API_CONTRACT.md, UC-04).
class PartSort {
  const PartSort._();

  static const String priceAsc = 'price_asc';
  static const String priceDesc = 'price_desc';
  static const String rating = 'rating';
  static const String newest = 'newest';

  static const List<String> all = [priceAsc, priceDesc, rating, newest];
}
