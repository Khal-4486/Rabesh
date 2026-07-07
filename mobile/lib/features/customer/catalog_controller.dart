import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../models/part.dart';
import '../../providers.dart';
import '../../services/catalog_service.dart';

/// Immutable state for the catalog list: the active [filters], the loaded
/// [parts], the paging cursor, and transient loading/error flags for the first
/// page vs. subsequent pages (infinite scroll).
class CatalogState {
  const CatalogState({
    this.filters = const PartFilters(),
    this.parts = const [],
    this.page = 1,
    this.lastPage = 1,
    this.isLoading = false,
    this.isLoadingMore = false,
    this.error,
  });

  final PartFilters filters;
  final List<Part> parts;
  final int page;
  final int lastPage;
  final bool isLoading;
  final bool isLoadingMore;
  final Object? error;

  bool get hasMore => page < lastPage;
  bool get isEmpty => parts.isEmpty && !isLoading && error == null;

  /// True when any narrowing filter (beyond a plain sort) is active — drives the
  /// "clear filters" affordance and the filtered-empty message.
  bool get hasActiveFilters {
    final f = filters;
    return f.makeId != null ||
        f.modelId != null ||
        f.categoryId != null ||
        f.condition != null ||
        (f.brand != null && f.brand!.isNotEmpty) ||
        f.minPrice != null ||
        f.maxPrice != null ||
        (f.city != null && f.city!.isNotEmpty) ||
        (f.query != null && f.query!.trim().isNotEmpty);
  }

  CatalogState copyWith({
    PartFilters? filters,
    List<Part>? parts,
    int? page,
    int? lastPage,
    bool? isLoading,
    bool? isLoadingMore,
    Object? error,
    bool clearError = false,
  }) {
    return CatalogState(
      filters: filters ?? this.filters,
      parts: parts ?? this.parts,
      page: page ?? this.page,
      lastPage: lastPage ?? this.lastPage,
      isLoading: isLoading ?? this.isLoading,
      isLoadingMore: isLoadingMore ?? this.isLoadingMore,
      error: clearError ? null : (error ?? this.error),
    );
  }
}

/// Drives catalog browsing: applies filters/search/sort, loads the first page,
/// and appends subsequent pages for infinite scroll. Auto-disposes with the
/// screen so leaving the catalog resets its state.
class CatalogController extends StateNotifier<CatalogState> {
  CatalogController(this._catalog, PartFilters initial)
      : super(CatalogState(filters: initial)) {
    load();
  }

  final CatalogService _catalog;

  /// Loads the first page with the current filters, replacing existing results.
  Future<void> load() async {
    state = state.copyWith(isLoading: true, clearError: true);
    try {
      final result = await _catalog.browse(filters: state.filters, page: 1);
      state = state.copyWith(
        parts: result.items,
        page: result.currentPage,
        lastPage: result.lastPage,
        isLoading: false,
      );
    } catch (error) {
      state = state.copyWith(isLoading: false, error: error);
    }
  }

  /// Loads the next page and appends it. No-op while already loading or at end.
  Future<void> loadMore() async {
    if (state.isLoading || state.isLoadingMore || !state.hasMore) return;
    state = state.copyWith(isLoadingMore: true);
    try {
      final next = await _catalog.browse(
        filters: state.filters,
        page: state.page + 1,
      );
      state = state.copyWith(
        parts: [...state.parts, ...next.items],
        page: next.currentPage,
        lastPage: next.lastPage,
        isLoadingMore: false,
      );
    } catch (_) {
      // Keep the loaded results; surface a lightweight failure by stopping the
      // spinner. The next scroll or refresh retries.
      state = state.copyWith(isLoadingMore: false);
    }
  }

  /// Replaces the entire filter set and reloads.
  Future<void> applyFilters(PartFilters filters) async {
    state = state.copyWith(filters: filters);
    await load();
  }

  /// Updates only the free-text query and reloads.
  Future<void> search(String query) async {
    state = state.copyWith(filters: state.filters.copyWith(query: query));
    await load();
  }

  /// Updates only the sort key and reloads.
  Future<void> setSort(String sort) async {
    state = state.copyWith(filters: state.filters.copyWith(sort: sort));
    await load();
  }

  /// Clears every filter (keeps the current sort) and reloads.
  Future<void> clearFilters() async {
    state = state.copyWith(filters: PartFilters(sort: state.filters.sort));
    await load();
  }

  Future<void> refresh() => load();
}

/// Family provider keyed by an initial [PartFilters] (e.g. a category deep link).
/// The screen reads it once with its startup filters.
final catalogControllerProvider = StateNotifierProvider.autoDispose
    .family<CatalogController, CatalogState, PartFilters>((ref, initial) {
  return CatalogController(ref.watch(catalogServiceProvider), initial);
});
