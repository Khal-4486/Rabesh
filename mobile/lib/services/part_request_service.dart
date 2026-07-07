import 'package:dio/dio.dart';

import '../core/api_client.dart';
import '../models/order.dart';
import '../models/paginated.dart';
import '../models/part_request.dart';

/// Reverse-auction (part requests + bids) for customers
/// (API_CONTRACT.md → Customer part requests, UC-07 / FR-7.*).
class PartRequestService {
  PartRequestService(this._api);

  final ApiClient _api;

  /// `GET /part-requests` — the customer's requests (paginated).
  Future<Paginated<PartRequest>> myRequests({
    int page = 1,
    int perPage = 15,
  }) async {
    final data = await _api.get('/part-requests', query: {
      'page': page,
      'per_page': perPage,
    });
    return Paginated.fromJson<PartRequest>(data, PartRequest.fromJson);
  }

  /// `GET /part-requests/{id}` — a request with the bids received (FR-7.3).
  Future<PartRequest> request(int id) async {
    final data = await _api.get('/part-requests/$id');
    return PartRequest.fromJson(data);
  }

  /// `POST /part-requests` — post a new request (FR-7.1). [photo] is an optional
  /// local file path uploaded as multipart.
  Future<PartRequest> create({
    required String partName,
    int? vehicleId,
    String? vin,
    int? categoryId,
    String? description,
    String? photo,
  }) async {
    final fields = <String, dynamic>{
      'part_name': partName,
      'vehicle_id': vehicleId,
      'vin': vin,
      'category_id': categoryId,
      'description': description,
    };

    if (photo == null) {
      final data = await _api.post('/part-requests', body: fields);
      return PartRequest.fromJson(data);
    }

    final data = await _api.upload(
      '/part-requests',
      fields: fields,
      files: {'photo': await MultipartFile.fromFile(photo)},
    );
    return PartRequest.fromJson(data);
  }

  /// `POST /part-requests/{id}/bids/{bid}/accept` — accept a bid, which creates
  /// an order server-side (FR-7.4). Returns the created order.
  Future<Order> acceptBid({
    required int requestId,
    required int bidId,
  }) async {
    final data = await _api.post(
      '/part-requests/$requestId/bids/$bidId/accept',
    );
    return Order.fromJson(data);
  }
}
