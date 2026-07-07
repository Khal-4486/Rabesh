import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../core/router.dart';
import '../../l10n/app_localizations.dart';
import '../../models/part.dart';
import '../../shared/widgets/widgets.dart';
import 'customer_providers.dart';
import 'widgets/cart_action.dart';
import 'widgets/part_card.dart';

/// The customer's saved parts (favorites endpoints). Uses the shared
/// [PartGridCard], whose heart toggle removes items and re-syncs this list.
class FavoritesScreen extends ConsumerWidget {
  const FavoritesScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final l10n = AppLocalizations.of(context);
    final favorites = ref.watch(favoritesProvider);

    return Scaffold(
      appBar: AppBar(
        title: Text(l10n.favoritesTitle),
        actions: const [CartAction(), SizedBox(width: 4)],
      ),
      body: AsyncValueView<List<Part>>(
        value: favorites,
        onRetry: () => ref.invalidate(favoritesProvider),
        data: (parts) {
          if (parts.isEmpty) {
            return EmptyView(
              icon: Icons.favorite_border_rounded,
              title: l10n.favoritesEmpty,
              actionLabel: l10n.homeBrowseCatalog,
              onAction: () => context.goNamed(AppRoute.catalog.name),
            );
          }
          return RefreshIndicator(
            onRefresh: () async {
              ref.invalidate(favoritesProvider);
              await ref.read(favoritesProvider.future);
            },
            child: GridView.builder(
              padding: const EdgeInsets.all(16),
              gridDelegate: const SliverGridDelegateWithMaxCrossAxisExtent(
                maxCrossAxisExtent: 220,
                mainAxisExtent: 250,
                crossAxisSpacing: 12,
                mainAxisSpacing: 12,
              ),
              itemCount: parts.length,
              itemBuilder: (context, i) => PartGridCard(part: parts[i]),
            ),
          );
        },
      ),
    );
  }
}
