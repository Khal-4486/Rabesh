import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../core/router.dart';
import '../../l10n/app_localizations.dart';
import '../../models/category.dart';
import '../../models/part.dart';
import '../../shared/widgets/widgets.dart';
import 'customer_providers.dart';
import 'widgets/cart_action.dart';
import 'widgets/part_card.dart';

/// The customer home screen: quick actions (VIN search / browse), the category
/// tree, and a strip of featured (newest active) parts. Pull-to-refresh
/// re-fetches both the categories and the featured slice.
class HomeScreen extends ConsumerWidget {
  const HomeScreen({super.key});

  Future<void> _refresh(WidgetRef ref) async {
    ref.invalidate(categoriesProvider);
    ref.invalidate(featuredPartsProvider);
    await Future.wait([
      ref.read(categoriesProvider.future),
      ref.read(featuredPartsProvider.future),
    ]);
  }

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final l10n = AppLocalizations.of(context);
    final categories = ref.watch(categoriesProvider);
    final featured = ref.watch(featuredPartsProvider);

    return Scaffold(
      appBar: AppBar(
        title: Text(l10n.homeTitle),
        actions: const [CartAction(), SizedBox(width: 4)],
      ),
      body: RefreshIndicator(
        onRefresh: () => _refresh(ref),
        child: ListView(
          padding: const EdgeInsets.fromLTRB(16, 12, 16, 24),
          children: [
            const _QuickActions(),
            const SizedBox(height: 24),
            _SectionHeader(
              title: l10n.homeCategories,
            ),
            const SizedBox(height: 12),
            _CategoriesSection(value: categories),
            const SizedBox(height: 24),
            _SectionHeader(
              title: l10n.homeFeatured,
              onSeeAll: () => context.goNamed(AppRoute.catalog.name),
              seeAllLabel: l10n.commonSeeAll,
            ),
            const SizedBox(height: 12),
            _FeaturedSection(value: featured),
          ],
        ),
      ),
    );
  }
}

class _QuickActions extends StatelessWidget {
  const _QuickActions();

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context);
    return Row(
      children: [
        Expanded(
          child: _ActionCard(
            icon: Icons.qr_code_scanner_rounded,
            label: l10n.homeSearchByVin,
            onTap: () => context.goNamed(AppRoute.vinSearch.name),
          ),
        ),
        const SizedBox(width: 12),
        Expanded(
          child: _ActionCard(
            icon: Icons.grid_view_rounded,
            label: l10n.homeBrowseCatalog,
            onTap: () => context.goNamed(AppRoute.catalog.name),
          ),
        ),
      ],
    );
  }
}

class _ActionCard extends StatelessWidget {
  const _ActionCard({
    required this.icon,
    required this.label,
    required this.onTap,
  });

  final IconData icon;
  final String label;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    final scheme = Theme.of(context).colorScheme;
    return Card(
      color: scheme.primaryContainer,
      child: InkWell(
        onTap: onTap,
        child: Padding(
          padding: const EdgeInsets.symmetric(vertical: 20, horizontal: 12),
          child: Column(
            children: [
              Icon(icon, size: 32, color: scheme.onPrimaryContainer),
              const SizedBox(height: 10),
              Text(
                label,
                textAlign: TextAlign.center,
                style: Theme.of(context).textTheme.titleSmall?.copyWith(
                      color: scheme.onPrimaryContainer,
                      fontWeight: FontWeight.w700,
                    ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}

class _SectionHeader extends StatelessWidget {
  const _SectionHeader({
    required this.title,
    this.onSeeAll,
    this.seeAllLabel,
  });

  final String title;
  final VoidCallback? onSeeAll;
  final String? seeAllLabel;

  @override
  Widget build(BuildContext context) {
    return Row(
      mainAxisAlignment: MainAxisAlignment.spaceBetween,
      children: [
        Text(
          title,
          style: Theme.of(context).textTheme.titleMedium?.copyWith(
                fontWeight: FontWeight.w700,
              ),
        ),
        if (onSeeAll != null && seeAllLabel != null)
          TextButton(onPressed: onSeeAll, child: Text(seeAllLabel!)),
      ],
    );
  }
}

class _CategoriesSection extends StatelessWidget {
  const _CategoriesSection({required this.value});

  final AsyncValue<List<Category>> value;

  @override
  Widget build(BuildContext context) {
    return value.when(
      loading: () => const SizedBox(
        height: 110,
        child: LoadingView(),
      ),
      error: (error, _) => SizedBox(
        height: 110,
        child: ErrorView(error: error),
      ),
      data: (categories) {
        if (categories.isEmpty) {
          return const SizedBox.shrink();
        }
        return SizedBox(
          height: 104,
          child: ListView.separated(
            scrollDirection: Axis.horizontal,
            itemCount: categories.length,
            separatorBuilder: (_, __) => const SizedBox(width: 12),
            itemBuilder: (context, i) => _CategoryChip(category: categories[i]),
          ),
        );
      },
    );
  }
}

class _CategoryChip extends StatelessWidget {
  const _CategoryChip({required this.category});

  final Category category;

  @override
  Widget build(BuildContext context) {
    final scheme = Theme.of(context).colorScheme;
    return SizedBox(
      width: 96,
      child: Card(
        child: InkWell(
          onTap: () => context.goNamed(
            AppRoute.catalog.name,
            queryParameters: {'category_id': category.id.toString()},
          ),
          child: Padding(
            padding: const EdgeInsets.symmetric(vertical: 12, horizontal: 8),
            child: Column(
              mainAxisAlignment: MainAxisAlignment.center,
              children: [
                CircleAvatar(
                  radius: 22,
                  backgroundColor: scheme.primaryContainer,
                  child: Icon(
                    _iconFor(category),
                    color: scheme.onPrimaryContainer,
                  ),
                ),
                const SizedBox(height: 8),
                Text(
                  category.name,
                  maxLines: 2,
                  textAlign: TextAlign.center,
                  overflow: TextOverflow.ellipsis,
                  style: Theme.of(context).textTheme.labelSmall,
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }

  IconData _iconFor(Category category) {
    final slug = category.slug.toLowerCase();
    if (slug.contains('engine')) return Icons.settings_rounded;
    if (slug.contains('brake')) return Icons.disc_full_rounded;
    if (slug.contains('electr')) return Icons.electrical_services_rounded;
    if (slug.contains('body')) return Icons.directions_car_rounded;
    if (slug.contains('light')) return Icons.lightbulb_outline_rounded;
    if (slug.contains('tire') || slug.contains('wheel')) {
      return Icons.trip_origin_rounded;
    }
    if (slug.contains('suspension')) return Icons.height_rounded;
    if (slug.contains('interior')) return Icons.event_seat_rounded;
    return Icons.build_circle_outlined;
  }
}

class _FeaturedSection extends StatelessWidget {
  const _FeaturedSection({required this.value});

  final AsyncValue<List<Part>> value;

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context);
    return value.when(
      loading: () => const SizedBox(height: 240, child: LoadingView()),
      error: (error, _) => SizedBox(
        height: 240,
        child: ErrorView(error: error),
      ),
      data: (parts) {
        if (parts.isEmpty) {
          return EmptyView(
            icon: Icons.inventory_2_outlined,
            title: l10n.catalogNoResults,
          );
        }
        return SizedBox(
          height: 250,
          child: ListView.separated(
            scrollDirection: Axis.horizontal,
            itemCount: parts.length,
            separatorBuilder: (_, __) => const SizedBox(width: 12),
            itemBuilder: (context, i) => SizedBox(
              width: 168,
              child: PartGridCard(part: parts[i]),
            ),
          ),
        );
      },
    );
  }
}
