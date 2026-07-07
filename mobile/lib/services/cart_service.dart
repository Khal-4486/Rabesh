import '../core/api_client.dart';
import '../models/cart_item.dart';
import '../models/paginated.dart';
import '../models/part.dart';

/// Cart + favorites for customers (API_CONTRACT.md, UC-06 / FR-6.1 and
/// the favorites endpoints).
class CartService {
  CartService(this._api);

  final ApiClient _api;

  // --- Cart ---------------------------------------------------------------

  /// `GET /cart` — the current cart.
  Future<Cart> cart() async {
    final data = await _api.get('/cart');
    return Cart.fromJson(data);
  }

  /// `POST /cart` — add a part (or increase quantity). Returns the updated cart.
  Future<Cart> addItem({required int partId, int quantity = 1}) async {
    final data = await _api.post('/cart', body: {
      'part_id': partId,
      'quantity': quantity,
    });
    return _asCart(data);
  }

  /// `PATCH /cart/{item}` — set a line's quantity.
  Future<Cart> updateItem({required int itemId, required int quantity}) async {
    final data = await _api.patch('/cart/$itemId', body: {'quantity': quantity});
    return _asCart(data);
  }

  /// `DELETE /cart/{item}` — remove a line.
  Future<Cart> removeItem(int itemId) async {
    final data = await _api.delete('/cart/$itemId');
    return _asCart(data);
  }

  // --- Favorites ----------------------------------------------------------

  /// `GET /favorites` — saved parts (paginated).
  Future<Paginated<Part>> favorites({int page = 1, int perPage = 15}) async {
    final data = await _api.get('/favorites', query: {
      'page': page,
      'per_page': perPage,
    });
    return Paginated.fromJson<Part>(data, Part.fromJson);
  }

  /// `POST /parts/{id}/favorite` — save.
  Future<void> addFavorite(int partId) async {
    await _api.post('/parts/$partId/favorite');
  }

  /// `DELETE /parts/{id}/favorite` — unsave.
  Future<void> removeFavorite(int partId) async {
    await _api.delete('/parts/$partId/favorite');
  }

  /// Convenience toggle honoring the current [isFavorite] state.
  Future<void> toggleFavorite(int partId, {required bool isFavorite}) {
    return isFavorite ? removeFavorite(partId) : addFavorite(partId);
  }

  /// The add/update/remove endpoints may echo the item or the full cart.
  /// Re-fetch when the response is not itself a cart shape.
  Future<Cart> _asCart(dynamic data) async {
    if (data is List ||
        (data is Map && (data.containsKey('items') || data.containsKey('subtotal')))) {
      return Cart.fromJson(data);
    }
    return cart();
  }
}
