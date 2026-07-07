import 'json.dart';

/// Mirrors the `categories` table. `GET /categories` returns a tree, so a
/// category may carry nested [children].
class Category {
  const Category({
    required this.id,
    required this.name,
    required this.slug,
    this.parentId,
    this.icon,
    this.children = const [],
  });

  final int id;
  final String name;
  final String slug;
  final int? parentId;
  final String? icon;
  final List<Category> children;

  bool get hasChildren => children.isNotEmpty;

  factory Category.fromJson(dynamic json) {
    final map = asMap(json);
    return Category(
      id: asInt(map['id']),
      name: asString(map['name']),
      slug: asString(map['slug']),
      parentId: asIntOrNull(map['parent_id']),
      icon: asStringOrNull(map['icon']),
      children: asList<Category>(map['children'], Category.fromJson),
    );
  }
}
