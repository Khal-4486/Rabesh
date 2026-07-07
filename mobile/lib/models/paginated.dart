import 'json.dart';

/// A page of results from a Laravel-paginated list endpoint.
///
/// The API returns Laravel's `LengthAwarePaginator` shape. When wrapped in a
/// resource collection the items sit under `data` and pagination lives under
/// `meta`; when returned raw, `data` and the pagination keys are siblings.
/// [Paginated.fromJson] handles both.
class Paginated<T> {
  const Paginated({
    required this.items,
    required this.currentPage,
    required this.lastPage,
    required this.perPage,
    required this.total,
  });

  final List<T> items;
  final int currentPage;
  final int lastPage;
  final int perPage;
  final int total;

  bool get hasMore => currentPage < lastPage;
  bool get isEmpty => items.isEmpty;
  bool get isNotEmpty => items.isNotEmpty;
  int get nextPage => currentPage + 1;

  /// Builds a page from the value the [ApiClient] already unwrapped from the
  /// top-level `{ data: ... }` envelope.
  ///
  /// [payload] may be:
  ///  * a `List` (already the items) — pagination inferred as a single page, or
  ///  * a `Map` carrying `data` plus either flat pagination keys or a `meta`
  ///    object.
  static Paginated<T> fromJson<T>(
    dynamic payload,
    T Function(dynamic json) itemFromJson,
  ) {
    if (payload is List) {
      final items = payload.map(itemFromJson).toList(growable: false);
      return Paginated<T>(
        items: items,
        currentPage: 1,
        lastPage: 1,
        perPage: items.length,
        total: items.length,
      );
    }

    final map = asMap(payload);
    final items = asList<T>(map['data'], itemFromJson);
    final meta = asMapOrNull(map['meta']) ?? map;

    final total = asIntOrNull(meta['total']) ?? items.length;
    final perPage = asIntOrNull(meta['per_page']) ??
        (items.isEmpty ? 1 : items.length);

    return Paginated<T>(
      items: items,
      currentPage: asIntOrNull(meta['current_page']) ?? 1,
      lastPage: asIntOrNull(meta['last_page']) ?? 1,
      perPage: perPage,
      total: total,
    );
  }

  /// A page with a growing item list appended (for infinite scroll). Keeps the
  /// pagination cursor of [next].
  Paginated<T> appended(Paginated<T> next) {
    return Paginated<T>(
      items: [...items, ...next.items],
      currentPage: next.currentPage,
      lastPage: next.lastPage,
      perPage: next.perPage,
      total: next.total,
    );
  }

  static Paginated<T> empty<T>() => Paginated<T>(
        items: const [],
        currentPage: 1,
        lastPage: 1,
        perPage: 0,
        total: 0,
      );
}
