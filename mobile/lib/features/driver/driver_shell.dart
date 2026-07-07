import 'package:flutter/material.dart';
import 'package:go_router/go_router.dart';

import '../../core/router.dart';
import '../../l10n/app_localizations.dart';

/// The delivery-driver shell: hosts the two top-level destinations
/// (Deliveries, Profile) in a persistent [NavigationBar] beneath the routed
/// [child] (ARCHITECTURE.md → Driver shell, bottom nav).
///
/// The router mounts this via a `ShellRoute`; tapping a destination navigates
/// the branch with `context.go(...)` so the shell (and its bottom bar) stays put.
class DriverShell extends StatelessWidget {
  const DriverShell({super.key, required this.child});

  final Widget child;

  int _indexFor(String location) {
    if (location.startsWith(AppRoute.driverProfile.path)) return 1;
    return 0; // Deliveries is the default / home tab.
  }

  void _onDestinationSelected(BuildContext context, int index) {
    switch (index) {
      case 1:
        context.goNamed(AppRoute.driverProfile.name);
        break;
      case 0:
      default:
        context.goNamed(AppRoute.deliveries.name);
        break;
    }
  }

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context);
    final location = GoRouterState.of(context).uri.path;
    final currentIndex = _indexFor(location);

    return Scaffold(
      body: child,
      bottomNavigationBar: NavigationBar(
        selectedIndex: currentIndex,
        onDestinationSelected: (index) =>
            _onDestinationSelected(context, index),
        destinations: [
          NavigationDestination(
            icon: const Icon(Icons.local_shipping_outlined),
            selectedIcon: const Icon(Icons.local_shipping_rounded),
            label: l10n.navDeliveries,
          ),
          NavigationDestination(
            icon: const Icon(Icons.person_outline_rounded),
            selectedIcon: const Icon(Icons.person_rounded),
            label: l10n.navProfile,
          ),
        ],
      ),
    );
  }
}
