import 'dart:developer' as developer;

import 'package:dio/dio.dart';

import 'env.dart';
import 'storage.dart';

/// A typed error surfaced from every service call.
///
/// The Laravel API wraps 4xx bodies as `{ "message": ..., "errors": {...} }`
/// (API_CONTRACT.md). [ApiException] normalizes dio failures — HTTP status,
/// network, timeout, cancellation — into one shape the UI can switch on.
class ApiException implements Exception {
  ApiException({
    required this.type,
    required this.message,
    this.statusCode,
    this.errors,
  });

  final ApiExceptionType type;

  /// Human-readable message (the API `message`, or a fallback).
  final String message;

  /// HTTP status code when the failure came from a response.
  final int? statusCode;

  /// Field-level validation errors from a 422 response: `field -> [messages]`.
  final Map<String, List<String>>? errors;

  bool get isUnauthorized => statusCode == 401;
  bool get isForbidden => statusCode == 403;
  bool get isNotFound => statusCode == 404;
  bool get isValidation => statusCode == 422;
  bool get isNetwork => type == ApiExceptionType.network;

  /// First validation message for [field], if any.
  String? firstErrorFor(String field) {
    final list = errors?[field];
    return (list == null || list.isEmpty) ? null : list.first;
  }

  @override
  String toString() => 'ApiException($type, status=$statusCode): $message';
}

enum ApiExceptionType {
  /// A non-2xx HTTP response with a body.
  response,

  /// Connect / send / receive timeout.
  timeout,

  /// No connectivity or the host was unreachable.
  network,

  /// The request was cancelled (e.g. widget disposed).
  cancelled,

  /// Anything not covered above.
  unknown,
}

/// Wraps a configured [Dio] with the Rabesh conventions: base URL, JSON headers,
/// a bearer interceptor sourced from [Storage], and error mapping to
/// [ApiException]. A single instance is shared via a Riverpod provider.
class ApiClient {
  ApiClient(this._storage) : dio = _buildDio() {
    dio.interceptors.add(_authInterceptor());
    if (Env.enableHttpLogging) {
      dio.interceptors.add(_loggingInterceptor());
    }
  }

  final Storage _storage;
  final Dio dio;

  /// Invoked when the API reports 401; lets the auth layer force a logout.
  void Function()? onUnauthorized;

  static Dio _buildDio() {
    return Dio(
      BaseOptions(
        baseUrl: Env.apiBaseUrl,
        connectTimeout: const Duration(milliseconds: Env.connectTimeoutMs),
        receiveTimeout: const Duration(milliseconds: Env.receiveTimeoutMs),
        responseType: ResponseType.json,
        headers: const {
          'Accept': 'application/json',
          'Content-Type': 'application/json',
        },
      ),
    );
  }

  Interceptor _authInterceptor() {
    return InterceptorsWrapper(
      onRequest: (options, handler) {
        final token = _storage.token;
        if (token != null && token.isNotEmpty) {
          options.headers['Authorization'] = 'Bearer $token';
        }
        // Honor the persisted locale so the API can localize messages.
        final locale = _storage.locale;
        if (locale != null && locale.isNotEmpty) {
          options.headers['Accept-Language'] = locale;
        }
        handler.next(options);
      },
      onError: (error, handler) {
        if (error.response?.statusCode == 401) {
          onUnauthorized?.call();
        }
        handler.next(error);
      },
    );
  }

  Interceptor _loggingInterceptor() {
    return LogInterceptor(
      request: true,
      requestHeader: false,
      requestBody: true,
      responseHeader: false,
      responseBody: true,
      error: true,
      logPrint: (obj) => developer.log(obj.toString(), name: 'http'),
    );
  }

  // --- Verb helpers: each returns the *unwrapped* JSON (the value of `data`) --

  /// GET returning the decoded `data` payload (object or list).
  Future<dynamic> get(
    String path, {
    Map<String, dynamic>? query,
    CancelToken? cancelToken,
  }) async {
    return _send(() => dio.get<dynamic>(
          path,
          queryParameters: _pruneNulls(query),
          cancelToken: cancelToken,
        ));
  }

  Future<dynamic> post(
    String path, {
    Object? body,
    Map<String, dynamic>? query,
    CancelToken? cancelToken,
  }) async {
    return _send(() => dio.post<dynamic>(
          path,
          data: body,
          queryParameters: _pruneNulls(query),
          cancelToken: cancelToken,
        ));
  }

  Future<dynamic> put(
    String path, {
    Object? body,
    CancelToken? cancelToken,
  }) async {
    return _send(() => dio.put<dynamic>(
          path,
          data: body,
          cancelToken: cancelToken,
        ));
  }

  Future<dynamic> patch(
    String path, {
    Object? body,
    CancelToken? cancelToken,
  }) async {
    return _send(() => dio.patch<dynamic>(
          path,
          data: body,
          cancelToken: cancelToken,
        ));
  }

  Future<dynamic> delete(
    String path, {
    Object? body,
    CancelToken? cancelToken,
  }) async {
    return _send(() => dio.delete<dynamic>(
          path,
          data: body,
          cancelToken: cancelToken,
        ));
  }

  /// Multipart upload (part/return/message/avatar images). [fields] carries
  /// scalar values, [files] maps a form field name to a [MultipartFile].
  Future<dynamic> upload(
    String path, {
    Map<String, dynamic> fields = const {},
    Map<String, MultipartFile> files = const {},
    String method = 'POST',
    CancelToken? cancelToken,
  }) async {
    final form = FormData();
    _pruneNulls(fields)?.forEach((key, value) {
      form.fields.add(MapEntry(key, value.toString()));
    });
    files.forEach((key, file) {
      form.files.add(MapEntry(key, file));
    });
    return _send(() => dio.request<dynamic>(
          path,
          data: form,
          options: Options(method: method),
          cancelToken: cancelToken,
        ));
  }

  /// Runs [request], unwraps the `{ data: ... }` envelope, and maps failures.
  Future<dynamic> _send(Future<Response<dynamic>> Function() request) async {
    try {
      final response = await request();
      return _unwrap(response.data);
    } on DioException catch (e) {
      throw _mapDioException(e);
    }
  }

  /// Returns the value of the `data` key when the response uses the standard
  /// envelope, otherwise the raw body (e.g. an empty 204).
  static dynamic _unwrap(dynamic body) {
    if (body is Map<String, dynamic> && body.containsKey('data')) {
      return body['data'];
    }
    return body;
  }

  static Map<String, dynamic>? _pruneNulls(Map<String, dynamic>? map) {
    if (map == null) return null;
    final pruned = <String, dynamic>{};
    map.forEach((key, value) {
      if (value != null) pruned[key] = value;
    });
    return pruned.isEmpty ? null : pruned;
  }

  ApiException _mapDioException(DioException e) {
    switch (e.type) {
      case DioExceptionType.connectionTimeout:
      case DioExceptionType.sendTimeout:
      case DioExceptionType.receiveTimeout:
        return ApiException(
          type: ApiExceptionType.timeout,
          message: 'The request timed out. Please try again.',
        );
      case DioExceptionType.cancel:
        return ApiException(
          type: ApiExceptionType.cancelled,
          message: 'Request cancelled.',
        );
      case DioExceptionType.connectionError:
        return ApiException(
          type: ApiExceptionType.network,
          message: 'No connection. Check your internet and try again.',
        );
      case DioExceptionType.badCertificate:
        return ApiException(
          type: ApiExceptionType.network,
          message: 'Could not establish a secure connection.',
        );
      case DioExceptionType.badResponse:
        return _mapBadResponse(e.response);
      default:
        // Covers `unknown` and any future dio exception types.
        return ApiException(
          type: ApiExceptionType.network,
          message: e.message ?? 'Something went wrong. Please try again.',
        );
    }
  }

  ApiException _mapBadResponse(Response<dynamic>? response) {
    final status = response?.statusCode;
    final body = response?.data;

    var message = 'Something went wrong. Please try again.';
    Map<String, List<String>>? errors;

    if (body is Map<String, dynamic>) {
      final rawMessage = body['message'];
      if (rawMessage is String && rawMessage.isNotEmpty) {
        message = rawMessage;
      }
      final rawErrors = body['errors'];
      if (rawErrors is Map) {
        errors = <String, List<String>>{};
        rawErrors.forEach((key, value) {
          if (value is List) {
            errors![key.toString()] =
                value.map((m) => m.toString()).toList(growable: false);
          } else if (value != null) {
            errors![key.toString()] = [value.toString()];
          }
        });
      }
    } else if (body is String && body.isNotEmpty) {
      message = body;
    }

    if (message == 'Something went wrong. Please try again.') {
      message = switch (status) {
        401 => 'Your session has expired. Please sign in again.',
        403 => 'You do not have permission to do that.',
        404 => 'The requested resource was not found.',
        422 => 'Please correct the highlighted fields.',
        _ => message,
      };
    }

    return ApiException(
      type: ApiExceptionType.response,
      message: message,
      statusCode: status,
      errors: errors,
    );
  }
}
