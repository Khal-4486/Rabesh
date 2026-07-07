import 'package:flutter/widgets.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../features/auth/login_screen.dart';
import '../features/auth/portal_only_screen.dart';
import '../features/auth/register_screen.dart';
import '../features/auth/splash_screen.dart';
import '../features/customer/cart_screen.dart';
import '../features/customer/catalog_screen.dart';
import '../features/customer/checkout_screen.dart';
import '../features/customer/conversations_list_screen.dart';
import '../features/customer/chat_thread_screen.dart';
import '../features/customer/create_part_request_screen.dart';
import '../features/customer/customer_shell.dart';
import '../features/customer/favorites_screen.dart';
import '../features/customer/home_screen.dart';
import '../features/customer/order_tracking_screen.dart';
import '../features/customer/orders_list_screen.dart';
import '../features/customer/part_details_screen.dart';
import '../features/customer/part_request_detail_screen.dart';
import '../features/customer/part_requests_list_screen.dart';
import '../features/customer/profile_screen.dart';
import '../features/customer/request_return_screen.dart';
import '../features/customer/vin_search_screen.dart';
import '../features/customer/write_review_screen.dart';
import '../features/driver/deliveries_list_screen.dart';
import '../features/driver/delivery_detail_screen.dart';
import '../features/driver/driver_profile_screen.dart';
import '../features/driver/driver_shell.dart';
import '../features/driver/navigation_map_screen.dart';
import '../models/user.dart';
import '../providers.dart';

/// Named routes and their paths. Feature screens navigate via these constants
/// (e.g. `context.goNamed(AppRoute.partDetails.name, ...)`).
enum AppRoute {
  splash('/'),
  login('/login'),
  register('/register'),
  portalOnly('/portal-only'),

  // Customer
  home('/home'),
  vinSearch('/search/vin'),
  catalog('/catalog'),
  partDetails('/parts/:partId'),
  cart('/cart'),
  checkout('/checkout'),
  orders('/orders'),
  orderTracking('/orders/:orderId/tracking'),
  requestReturn('/orders/:orderId/return'),
  writeReview('/orders/:orderId/review'),
  partRequests('/part-requests'),
  createPartRequest('/part-requests/create'),
  partRequestDetail('/part-requests/:requestId'),
  conversations('/conversations'),
  chatThread('/conversations/:conversationId'),
  favorites('/favorites'),
  profile('/profile'),

  // Driver
  deliveries('/driver/deliveries'),
  deliveryDetail('/driver/deliveries/:orderId'),
  navigationMap('/driver/deliveries/:orderId/navigate'),
  driverProfile('/driver/profile');

  const AppRoute(this.path);

  final String path;
}

/// Builds the app [GoRouter]. The router refreshes whenever the auth state
/// changes (`refreshListenable`) and redirects based on authentication + role:
///  * signed-out → `/login`
///  * customer  → `CustomerShell` (bottom nav)
///  * driver    → `DriverShell`
///  * merchant/admin → `PortalOnlyScreen`
final routerProvider = Provider<GoRouter>((ref) {
  final refresh = _AuthRefreshNotifier(ref);
  ref.onDispose(refresh.dispose);

  return GoRouter(
    initialLocation: AppRoute.splash.path,
    refreshListenable: refresh,
    debugLogDiagnostics: false,
    redirect: (context, state) => _redirect(ref, state),
    routes: [
      GoRoute(
        path: AppRoute.splash.path,
        name: AppRoute.splash.name,
        builder: (context, state) => const SplashScreen(),
      ),
      GoRoute(
        path: AppRoute.login.path,
        name: AppRoute.login.name,
        builder: (context, state) => const LoginScreen(),
      ),
      GoRoute(
        path: AppRoute.register.path,
        name: AppRoute.register.name,
        builder: (context, state) => const RegisterScreen(),
      ),
      GoRoute(
        path: AppRoute.portalOnly.path,
        name: AppRoute.portalOnly.name,
        builder: (context, state) => const PortalOnlyScreen(),
      ),

      // --- Customer shell (bottom nav: Home, Search, Requests, Orders, Profile)
      ShellRoute(
        builder: (context, state, child) => CustomerShell(child: child),
        routes: [
          GoRoute(
            path: AppRoute.home.path,
            name: AppRoute.home.name,
            builder: (context, state) => const HomeScreen(),
          ),
          GoRoute(
            path: AppRoute.vinSearch.path,
            name: AppRoute.vinSearch.name,
            builder: (context, state) => const VinSearchScreen(),
          ),
          GoRoute(
            path: AppRoute.catalog.path,
            name: AppRoute.catalog.name,
            builder: (context, state) => const CatalogScreen(),
          ),
          GoRoute(
            path: AppRoute.partRequests.path,
            name: AppRoute.partRequests.name,
            builder: (context, state) => const PartRequestsListScreen(),
          ),
          GoRoute(
            path: AppRoute.orders.path,
            name: AppRoute.orders.name,
            builder: (context, state) => const OrdersListScreen(),
          ),
          GoRoute(
            path: AppRoute.favorites.path,
            name: AppRoute.favorites.name,
            builder: (context, state) => const FavoritesScreen(),
          ),
          GoRoute(
            path: AppRoute.conversations.path,
            name: AppRoute.conversations.name,
            builder: (context, state) => const ConversationsListScreen(),
          ),
          GoRoute(
            path: AppRoute.profile.path,
            name: AppRoute.profile.name,
            builder: (context, state) => const ProfileScreen(),
          ),
        ],
      ),

      // --- Customer detail routes (full screen, above the shell) ------------
      GoRoute(
        path: AppRoute.partDetails.path,
        name: AppRoute.partDetails.name,
        builder: (context, state) => PartDetailsScreen(
          partId: _intParam(state, 'partId'),
        ),
      ),
      GoRoute(
        path: AppRoute.cart.path,
        name: AppRoute.cart.name,
        builder: (context, state) => const CartScreen(),
      ),
      GoRoute(
        path: AppRoute.checkout.path,
        name: AppRoute.checkout.name,
        builder: (context, state) => const CheckoutScreen(),
      ),
      GoRoute(
        path: AppRoute.orderTracking.path,
        name: AppRoute.orderTracking.name,
        builder: (context, state) => OrderTrackingScreen(
          orderId: _intParam(state, 'orderId'),
        ),
      ),
      GoRoute(
        path: AppRoute.requestReturn.path,
        name: AppRoute.requestReturn.name,
        builder: (context, state) => RequestReturnScreen(
          orderId: _intParam(state, 'orderId'),
        ),
      ),
      GoRoute(
        path: AppRoute.writeReview.path,
        name: AppRoute.writeReview.name,
        builder: (context, state) => WriteReviewScreen(
          orderId: _intParam(state, 'orderId'),
        ),
      ),
      GoRoute(
        path: AppRoute.createPartRequest.path,
        name: AppRoute.createPartRequest.name,
        builder: (context, state) => const CreatePartRequestScreen(),
      ),
      GoRoute(
        path: AppRoute.partRequestDetail.path,
        name: AppRoute.partRequestDetail.name,
        builder: (context, state) => PartRequestDetailScreen(
          requestId: _intParam(state, 'requestId'),
        ),
      ),
      GoRoute(
        path: AppRoute.chatThread.path,
        name: AppRoute.chatThread.name,
        builder: (context, state) => ChatThreadScreen(
          conversationId: _intParam(state, 'conversationId'),
        ),
      ),

      // --- Driver shell (bottom nav: Deliveries, Profile) -------------------
      ShellRoute(
        builder: (context, state, child) => DriverShell(child: child),
        routes: [
          GoRoute(
            path: AppRoute.deliveries.path,
            name: AppRoute.deliveries.name,
            builder: (context, state) => const DeliveriesListScreen(),
          ),
          GoRoute(
            path: AppRoute.driverProfile.path,
            name: AppRoute.driverProfile.name,
            builder: (context, state) => const DriverProfileScreen(),
          ),
        ],
      ),
      GoRoute(
        path: AppRoute.deliveryDetail.path,
        name: AppRoute.deliveryDetail.name,
        builder: (context, state) => DeliveryDetailScreen(
          orderId: _intParam(state, 'orderId'),
        ),
      ),
      GoRoute(
        path: AppRoute.navigationMap.path,
        name: AppRoute.navigationMap.name,
        builder: (context, state) => NavigationMapScreen(
          orderId: _intParam(state, 'orderId'),
        ),
      ),
    ],
  );
});

/// The set of top-level auth destinations that don't require a session.
const _publicPaths = {'/', '/login', '/register'};

/// Central redirect. Runs on every navigation and whenever auth state changes.
String? _redirect(Ref ref, GoRouterState state) {
  final auth = ref.read(authControllerProvider);
  final location = state.matchedLocation;

  // While the session is still being restored, hold on the splash screen.
  final isResolving = auth.isLoading;
  if (isResolving) {
    return location == AppRoute.splash.path ? null : AppRoute.splash.path;
  }

  final User? user = auth.value;
  final isAuthed = user != null;

  // Unauthenticated: allow only the public auth screens; else go to login.
  if (!isAuthed) {
    if (_publicPaths.contains(location)) {
      // Splash has nothing to do once resolved+signed-out — send to login.
      return location == AppRoute.splash.path ? AppRoute.login.path : null;
    }
    return AppRoute.login.path;
  }

  // Authenticated but the role belongs to the web portal (merchant/admin).
  if (!user.usesMobileApp) {
    return location == AppRoute.portalOnly.path
        ? null
        : AppRoute.portalOnly.path;
  }

  // Authenticated mobile role: bounce away from auth/splash into the right home.
  final home =
      user.isDriver ? AppRoute.deliveries.path : AppRoute.home.path;
  if (_publicPaths.contains(location) ||
      location == AppRoute.portalOnly.path) {
    return home;
  }

  // Guard cross-role access to the other role's shell.
  if (user.isDriver && _isCustomerArea(location)) return home;
  if (user.isCustomer && location.startsWith('/driver')) return home;

  return null;
}

bool _isCustomerArea(String location) {
  return !location.startsWith('/driver') &&
      !_publicPaths.contains(location) &&
      location != AppRoute.portalOnly.path;
}

int _intParam(GoRouterState state, String name) {
  return int.tryParse(state.pathParameters[name] ?? '') ?? 0;
}

/// Bridges Riverpod's auth [AsyncValue] to a [Listenable] for go_router's
/// `refreshListenable`, so navigation re-evaluates the redirect on login/logout.
class _AuthRefreshNotifier extends ChangeNotifier {
  _AuthRefreshNotifier(this._ref) {
    _sub = _ref.listen(
      authControllerProvider,
      (_, __) => notifyListeners(),
      fireImmediately: false,
    );
  }

  final Ref _ref;
  late final ProviderSubscription _sub;

  @override
  void dispose() {
    _sub.close();
    super.dispose();
  }
}
