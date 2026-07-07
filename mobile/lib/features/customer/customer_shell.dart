import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../core/router.dart';
import '../../l10n/app_localizations.dart';

/// The customer bottom-navigation scaffold. Wraps the [ShellRoute] child and
/// switches the five top-level destinations (Home, Search, Requests, Orders,
/// Profile). The selected index is derived from the current location so deep
/// links and back navigation keep the bar in sync.
class CustomerShell extends ConsumerWidget {
  const CustomerShell({super.key, required this.child});

  final Widget child;

  static const _destinations = <_Destination>[
    _Destination(AppRoute.home, Icons.home_outlined, Icons.home_rounded),
    _Destination(AppRoute.catalog, Icons.search_outlined, Icons.search_rounded),
    _Destination(AppRoute.partRequests, Icons.gavel_outlined, Icons.gavel_rounded),
    _Destination(
        AppRoute.orders, Icons.receipt_long_outlined, Icons.receipt_long_rounded),
    _Destination(
        AppRoute.profile, Icons.person_outline_rounded, Icons.person_rounded),
  ];

  int _indexFor(String location) {
    // Longest-prefix match so nested detail locations still highlight a tab.
    for (var i = _destinations.length - 1; i >= 0; i--) {
      if (location.startsWith(_destinations[i].route.path)) return i;
    }
    return 0;
  }

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final l10n = AppLocalizations.of(context);
    final location = GoRouterState.of(context).matchedLocation;
    final index = _indexFor(location);

    final labels = <String>[
      l10n.navHome,
      l10n.navSearch,
      l10n.navRequests,
      l10n.navOrders,
      l10n.navProfile,
    ];

    return Scaffold(
      body: child,
      bottomNavigationBar: NavigationBar(
        selectedIndex: index,
        onDestinationSelected: (i) {
          if (i == index) return;
          context.goNamed(_destinations[i].route.name);
        },
        destinations: [
          for (var i = 0; i < _destinations.length; i++)
            NavigationDestination(
              icon: Icon(_destinations[i].icon),
              selectedIcon: Icon(_destinations[i].selectedIcon),
              label: labels[i],
            ),
        ],
      ),
    );
  }
}

class _Destination {
  const _Destination(this.route, this.icon, this.selectedIcon);

  final AppRoute route;
  final IconData icon;
  final IconData selectedIcon;
}
