import 'dart:async';

import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../core/constants.dart';
import '../../l10n/app_localizations.dart';
import '../../services/catalog_service.dart';
import '../../shared/widgets/widgets.dart';
import 'catalog_controller.dart';
import 'widgets/cart_action.dart';
import 'widgets/catalog_filter_sheet.dart';
import 'widgets/part_card.dart';

/// The catalog: search + filters + sort + paginated grid (UC-04 / FR-4.*).
///
/// Startup filters are read once from the route's query parameters (e.g. a
/// category deep link from Home: `?category_id=3`). The heavy lifting lives in
/// [CatalogController]; this widget renders the state and wires the controls.
class CatalogScreen extends ConsumerStatefulWidget {
  const CatalogScreen({super.key});

  @override
  ConsumerState<CatalogScreen> createState() => _CatalogScreenState();
}

class _CatalogScreenState extends ConsumerState<CatalogScreen> {
  final _searchController = TextEditingController();
  final _scrollController = ScrollController();
  Timer? _debounce;

  /// The filter identity that keys the controller family. Set once from the
  /// route query so the same controller instance is reused across rebuilds.
  late final PartFilters _initialFilters;

  @override
  void initState() {
    super.initState();
    _initialFilters = _filtersFromRoute();
    _searchController.text = _initialFilters.query ?? '';
    _scrollController.addListener(_onScroll);
  }

  PartFilters _filtersFromRoute() {
    final params = GoRouterState.of(context).uri.queryParameters;
    return PartFilters(
      categoryId: int.tryParse(params['category_id'] ?? ''),
      makeId: int.tryParse(params['make_id'] ?? ''),
      modelId: int.tryParse(params['model_id'] ?? ''),
      condition: params['condition'],
      query: params['q'],
      sort: params['sort'] ?? PartSort.newest,
    );
  }

  @override
  void dispose() {
    _debounce?.cancel();
    _searchController.dispose();
    _scrollController.removeListener(_onScroll);
    _scrollController.dispose();
    super.dispose();
  }

  void _onScroll() {
    if (_scrollController.position.pixels >=
        _scrollController.position.maxScrollExtent - 400) {
      ref.read(catalogControllerProvider(_initialFilters).notifier).loadMore();
    }
  }

  void _onSearchChanged(String value) {
    _debounce?.cancel();
    _debounce = Timer(const Duration(milliseconds: 450), () {
      ref
          .read(catalogControllerProvider(_initialFilters).notifier)
          .search(value.trim());
    });
  }

  Future<void> _openFilters() async {
    final controller =
        ref.read(catalogControllerProvider(_initialFilters).notifier);
    final current = ref.read(catalogControllerProvider(_initialFilters)).filters;
    final result = await CatalogFilterSheet.show(context, current);
    if (result != null) {
      await controller.applyFilters(result);
    }
  }

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context);
    final state = ref.watch(catalogControllerProvider(_initialFilters));
    final controller =
        ref.read(catalogControllerProvider(_initialFilters).notifier);

    return Scaffold(
      appBar: AppBar(
        title: Text(l10n.catalogTitle),
        actions: const [CartAction(), SizedBox(width: 4)],
      ),
      body: Column(
        children: [
          Padding(
            padding: const EdgeInsets.fromLTRB(16, 8, 16, 8),
            child: Row(
              children: [
                Expanded(
                  child: TextField(
                    controller: _searchController,
                    textInputAction: TextInputAction.search,
                    onChanged: _onSearchChanged,
                    onSubmitted: (v) => controller.search(v.trim()),
                    decoration: InputDecoration(
                      hintText: l10n.commonSearch,
                      prefixIcon: const Icon(Icons.search_rounded),
                      isDense: true,
                      suffixIcon: _searchController.text.isEmpty
                          ? null
                          : IconButton(
                              icon: const Icon(Icons.close_rounded),
                              onPressed: () {
                                _searchController.clear();
                                controller.search('');
                                setState(() {});
                              },
                            ),
                    ),
                  ),
                ),
                const SizedBox(width: 8),
                _FilterButton(
                  active: state.hasActiveFilters,
                  onPressed: _openFilters,
                ),
                _SortButton(
                  value: state.filters.sort ?? PartSort.newest,
                  onSelected: controller.setSort,
                ),
              ],
            ),
          ),
          Expanded(
            child: _CatalogBody(
              state: state,
              scrollController: _scrollController,
              onRetry: controller.refresh,
              onRefresh: controller.refresh,
              onClearFilters: controller.clearFilters,
            ),
          ),
        ],
      ),
    );
  }
}

class _CatalogBody extends StatelessWidget {
  const _CatalogBody({
    required this.state,
    required this.scrollController,
    required this.onRetry,
    required this.onRefresh,
    required this.onClearFilters,
  });

  final CatalogState state;
  final ScrollController scrollController;
  final VoidCallback onRetry;
  final Future<void> Function() onRefresh;
  final VoidCallback onClearFilters;

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context);

    if (state.isLoading && state.parts.isEmpty) {
      return const LoadingView();
    }
    if (state.error != null && state.parts.isEmpty) {
      return ErrorView(error: state.error, onRetry: onRetry);
    }
    if (state.isEmpty) {
      return EmptyView(
        icon: Icons.inventory_2_outlined,
        title: l10n.catalogNoResults,
        actionLabel: state.hasActiveFilters ? l10n.catalogClearFilters : null,
        onAction: state.hasActiveFilters ? onClearFilters : null,
      );
    }

    return RefreshIndicator(
      onRefresh: onRefresh,
      child: GridView.builder(
        controller: scrollController,
        padding: const EdgeInsets.fromLTRB(16, 4, 16, 24),
        physics: const AlwaysScrollableScrollPhysics(),
        gridDelegate: const SliverGridDelegateWithMaxCrossAxisExtent(
          maxCrossAxisExtent: 220,
          mainAxisExtent: 250,
          crossAxisSpacing: 12,
          mainAxisSpacing: 12,
        ),
        itemCount: state.parts.length + (state.isLoadingMore ? 1 : 0),
        itemBuilder: (context, i) {
          if (i >= state.parts.length) {
            return const Center(
              child: Padding(
                padding: EdgeInsets.all(16),
                child: CircularProgressIndicator(),
              ),
            );
          }
          return PartGridCard(part: state.parts[i]);
        },
      ),
    );
  }
}

class _FilterButton extends StatelessWidget {
  const _FilterButton({required this.active, required this.onPressed});

  final bool active;
  final VoidCallback onPressed;

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context);
    final scheme = Theme.of(context).colorScheme;
    return IconButton(
      tooltip: l10n.catalogFilters,
      onPressed: onPressed,
      icon: Badge(
        isLabelVisible: active,
        smallSize: 8,
        child: Icon(
          Icons.tune_rounded,
          color: active ? scheme.primary : null,
        ),
      ),
    );
  }
}

class _SortButton extends StatelessWidget {
  const _SortButton({required this.value, required this.onSelected});

  final String value;
  final ValueChanged<String> onSelected;

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context);
    return PopupMenuButton<String>(
      tooltip: l10n.catalogSort,
      icon: const Icon(Icons.sort_rounded),
      initialValue: value,
      onSelected: onSelected,
      itemBuilder: (context) => [
        _item(PartSort.newest, l10n.catalogSortNewest),
        _item(PartSort.priceAsc, l10n.catalogSortPriceAsc),
        _item(PartSort.priceDesc, l10n.catalogSortPriceDesc),
        _item(PartSort.rating, l10n.catalogSortRating),
      ],
    );
  }

  PopupMenuItem<String> _item(String key, String label) {
    return PopupMenuItem<String>(
      value: key,
      child: Row(
        children: [
          if (value == key)
            const Icon(Icons.check_rounded, size: 18)
          else
            const SizedBox(width: 18),
          const SizedBox(width: 8),
          Text(label),
        ],
      ),
    );
  }
}
