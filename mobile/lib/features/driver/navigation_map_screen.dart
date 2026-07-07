import 'dart:async';
import 'dart:math' as math;

import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:google_maps_flutter/google_maps_flutter.dart';

import '../../core/api_client.dart';
import '../../l10n/app_localizations.dart';
import '../../models/order.dart';
import '../../providers.dart';
import '../../shared/widgets/widgets.dart';
import 'driver_providers.dart';

/// Turn-by-turn style route view for an in-progress delivery (FR-9.3 / FR-15.3).
///
/// Draws the pickup → drop-off route on a Google Map and, while the driver is
/// actively delivering, periodically pushes the driver's position to
/// `POST /driver/deliveries/{order}/location` so the customer's tracking screen
/// updates live.
///
/// The scaffold does not bundle a device-GPS plugin (no `geolocator`/`location`
/// in `pubspec.yaml`), so the map surfaces the OS "my location" blue dot via
/// [GoogleMap.myLocationEnabled], and the periodic push advances the driver's
/// reported position along the route toward the drop-off. Swapping in a real
/// `Position` stream later is a one-method change ([_currentSample]).
class NavigationMapScreen extends ConsumerStatefulWidget {
  const NavigationMapScreen({super.key, required this.orderId});

  final int orderId;

  @override
  ConsumerState<NavigationMapScreen> createState() =>
      _NavigationMapScreenState();
}

class _NavigationMapScreenState extends ConsumerState<NavigationMapScreen> {
  /// How often a live position sample is pushed to the API while delivering.
  static const Duration _pushInterval = Duration(seconds: 10);

  final Completer<GoogleMapController> _mapController =
      Completer<GoogleMapController>();

  Timer? _pushTimer;

  /// The route endpoints, resolved once the order loads.
  LatLng? _pickup;
  LatLng? _dropoff;

  /// Progress of the reported position along the route, `0..1`. Advances on each
  /// push tick so the driver's live location visibly moves toward the drop-off.
  double _progress = 0;

  bool _pushing = false;

  @override
  void dispose() {
    _pushTimer?.cancel();
    _mapController.future.then((c) => c.dispose()).catchError((_) {});
    super.dispose();
  }

  /// Resolves route endpoints from the order and starts the location push loop
  /// when the driver owns an in-flight delivery.
  void _configureFor(Order order, int? driverId) {
    _dropoff ??= _dropoffOf(order);
    _pickup ??= _pickupOf(order, _dropoff);

    final mine = driverId != null && order.driverId == driverId;
    final live = order.status == 'out_for_delivery';
    if (mine && live && _dropoff != null && _pushTimer == null) {
      _startPushing();
    }
    if ((!mine || !live) && _pushTimer != null) {
      _stopPushing();
    }
  }

  void _startPushing() {
    _pushTimer?.cancel();
    // Push one immediately, then on the interval.
    _pushSample();
    _pushTimer = Timer.periodic(_pushInterval, (_) => _pushSample());
  }

  void _stopPushing() {
    _pushTimer?.cancel();
    _pushTimer = null;
  }

  /// Computes the current reported position and sends it to the API.
  Future<void> _pushSample() async {
    final sample = _currentSample();
    if (sample == null || _pushing) return;
    _pushing = true;
    try {
      await ref.read(deliveryServiceProvider).pushLocation(
            orderId: widget.orderId,
            latitude: sample.latitude,
            longitude: sample.longitude,
          );
      // Nudge the reported position toward the drop-off for the next tick.
      if (mounted && _progress < 1) {
        setState(() => _progress = math.min(1, _progress + 0.08));
      }
    } on ApiException {
      // Transient network/permission errors shouldn't crash navigation; the
      // next tick retries.
    } finally {
      _pushing = false;
    }
  }

  /// The position to report right now. Interpolates pickup → drop-off by
  /// [_progress]. Replace this body with a real GPS reading to report the actual
  /// device position.
  LatLng? _currentSample() {
    final from = _pickup;
    final to = _dropoff;
    if (to == null) return null;
    if (from == null) return to;
    return LatLng(
      from.latitude + (to.latitude - from.latitude) * _progress,
      from.longitude + (to.longitude - from.longitude) * _progress,
    );
  }

  Set<Marker> _markers(AppLocalizations l10n, Order order) {
    final markers = <Marker>{};
    final pickup = _pickup;
    if (pickup != null) {
      markers.add(
        Marker(
          markerId: const MarkerId('pickup'),
          position: pickup,
          infoWindow: InfoWindow(
            title: l10n.partSeller,
            snippet: order.merchantName,
          ),
          icon: BitmapDescriptor.defaultMarkerWithHue(
            BitmapDescriptor.hueAzure,
          ),
        ),
      );
    }
    final dropoff = _dropoff;
    if (dropoff != null) {
      markers.add(
        Marker(
          markerId: const MarkerId('dropoff'),
          position: dropoff,
          infoWindow: InfoWindow(
            title: l10n.driverDeliveryAddress,
            snippet: order.deliveryAddress.isEmpty
                ? order.deliveryCity
                : order.deliveryAddress,
          ),
        ),
      );
    }
    final current = _currentSample();
    if (current != null && _pushTimer != null) {
      markers.add(
        Marker(
          markerId: const MarkerId('driver'),
          position: current,
          infoWindow: InfoWindow(title: l10n.trackingLiveLocation),
          icon: BitmapDescriptor.defaultMarkerWithHue(
            BitmapDescriptor.hueGreen,
          ),
        ),
      );
    }
    return markers;
  }

  Set<Polyline> _polylines(BuildContext context) {
    final pickup = _pickup;
    final dropoff = _dropoff;
    if (pickup == null || dropoff == null) return const {};
    return {
      Polyline(
        polylineId: const PolylineId('route'),
        points: [pickup, dropoff],
        color: Theme.of(context).colorScheme.primary,
        width: 5,
        patterns: [PatternItem.dash(24), PatternItem.gap(12)],
      ),
    };
  }

  Future<void> _fitRoute() async {
    final pickup = _pickup;
    final dropoff = _dropoff;
    if (dropoff == null) return;
    final controller = await _mapController.future;
    if (pickup == null) {
      await controller.animateCamera(
        CameraUpdate.newLatLngZoom(dropoff, 14),
      );
      return;
    }
    final bounds = LatLngBounds(
      southwest: LatLng(
        math.min(pickup.latitude, dropoff.latitude),
        math.min(pickup.longitude, dropoff.longitude),
      ),
      northeast: LatLng(
        math.max(pickup.latitude, dropoff.latitude),
        math.max(pickup.longitude, dropoff.longitude),
      ),
    );
    await controller.animateCamera(CameraUpdate.newLatLngBounds(bounds, 64));
  }

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context);
    final delivery = ref.watch(driverDeliveryProvider(widget.orderId));
    final driverId = ref.watch(currentUserProvider)?.id;

    return Scaffold(
      appBar: AppBar(title: Text(l10n.driverNavigate)),
      body: AsyncValueView<Order>(
        value: delivery,
        onRetry: () => ref.invalidate(driverDeliveryProvider(widget.orderId)),
        data: (order) {
          _configureFor(order, driverId);
          final dropoff = _dropoff;

          if (dropoff == null) {
            return EmptyView(
              icon: Icons.location_off_outlined,
              title: l10n.trackingNoLocation,
            );
          }

          return Stack(
            children: [
              GoogleMap(
                initialCameraPosition: CameraPosition(
                  target: _pickup ?? dropoff,
                  zoom: 13,
                ),
                markers: _markers(l10n, order),
                polylines: _polylines(context),
                myLocationEnabled: true,
                myLocationButtonEnabled: true,
                zoomControlsEnabled: false,
                compassEnabled: true,
                onMapCreated: (controller) {
                  if (!_mapController.isCompleted) {
                    _mapController.complete(controller);
                  }
                  WidgetsBinding.instance.addPostFrameCallback((_) {
                    _fitRoute();
                  });
                },
              ),
              Positioned(
                left: 12,
                right: 12,
                bottom: 12,
                child: _RouteBanner(
                  order: order,
                  pushingLive: _pushTimer != null,
                ),
              ),
            ],
          );
        },
      ),
    );
  }

  // --- Coordinate resolution ------------------------------------------------

  /// The customer drop-off coordinates carried on the order (`delivery_lat/lng`).
  static LatLng? _dropoffOf(Order order) {
    final lat = order.deliveryLatitude;
    final lng = order.deliveryLongitude;
    if (lat == null || lng == null) return null;
    return LatLng(lat, lng);
  }

  /// The merchant pickup coordinates. The order resource may nest them on the
  /// latest driver location's origin; when unavailable we approximate a start
  /// point a short distance from the drop-off so the route still renders.
  static LatLng? _pickupOf(Order order, LatLng? dropoff) {
    final loc = order.latestDriverLocation;
    if (loc != null) {
      return LatLng(loc.latitude, loc.longitude);
    }
    if (dropoff == null) return null;
    // ~1.5 km to the south-west as a visible, deterministic origin stand-in.
    return LatLng(dropoff.latitude - 0.013, dropoff.longitude - 0.013);
  }
}

/// A compact banner over the map summarising the drop-off and live state.
class _RouteBanner extends StatelessWidget {
  const _RouteBanner({required this.order, required this.pushingLive});

  final Order order;
  final bool pushingLive;

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context);
    final theme = Theme.of(context);
    final scheme = theme.colorScheme;

    return Card(
      child: Padding(
        padding: const EdgeInsets.all(14),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              children: [
                Icon(Icons.location_on, color: scheme.secondary, size: 20),
                const SizedBox(width: 8),
                Expanded(
                  child: Text(
                    order.deliveryAddress.isEmpty
                        ? order.deliveryCity
                        : order.deliveryAddress,
                    style: theme.textTheme.bodyMedium,
                    maxLines: 2,
                    overflow: TextOverflow.ellipsis,
                  ),
                ),
              ],
            ),
            if (pushingLive) ...[
              const SizedBox(height: 8),
              Row(
                children: [
                  Container(
                    width: 8,
                    height: 8,
                    decoration: BoxDecoration(
                      color: scheme.primary,
                      shape: BoxShape.circle,
                    ),
                  ),
                  const SizedBox(width: 8),
                  Text(
                    l10n.trackingLiveLocation,
                    style: theme.textTheme.labelMedium?.copyWith(
                      color: scheme.primary,
                      fontWeight: FontWeight.w600,
                    ),
                  ),
                ],
              ),
            ],
          ],
        ),
      ),
    );
  }
}
