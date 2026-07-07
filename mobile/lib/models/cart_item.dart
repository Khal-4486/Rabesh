import 'json.dart';
import 'part.dart';

/// A line in the customer's cart (`cart_items`, UC-06 / FR-6.1).
class CartItem {
  const CartItem({
    required this.id,
    required this.partId,
    required this.quantity,
    this.part,
  });

  final int id;
  final int partId;
  final int quantity;

  /// The referenced part, eager-loaded by the cart resource for display.
  final Part? part;

  double get unitPrice => part?.price ?? 0;
  double get lineTotal => unitPrice * quantity;
  String get title => part?.title ?? 'Item #$partId';

  factory CartItem.fromJson(dynamic json) {
    final map = asMap(json);
    return CartItem(
      id: asInt(map['id']),
      partId: asInt(map['part_id']),
      quantity: asInt(map['quantity'], 1),
      part: map['part'] == null ? null : Part.fromJson(map['part']),
    );
  }
}

/// The full cart with a computed subtotal, returned by `GET /cart`.
class Cart {
  const Cart({
    required this.items,
    required this.subtotal,
    this.currency = 'LYD',
  });

  final List<CartItem> items;
  final double subtotal;
  final String currency;

  bool get isEmpty => items.isEmpty;
  int get itemCount => items.fold(0, (sum, i) => sum + i.quantity);

  factory Cart.fromJson(dynamic json) {
    // The cart endpoint may return a bare list of items or an object with a
    // computed subtotal. Support both shapes.
    if (json is List) {
      final items = json.map(CartItem.fromJson).toList(growable: false);
      return Cart(items: items, subtotal: _sum(items));
    }
    final map = asMap(json);
    final items = asList<CartItem>(map['items'], CartItem.fromJson);
    return Cart(
      items: items,
      subtotal: asDoubleOrNull(map['subtotal']) ?? _sum(items),
      currency: asString(map['currency'], 'LYD'),
    );
  }

  static double _sum(List<CartItem> items) =>
      items.fold(0.0, (total, item) => total + item.lineTotal);
}
