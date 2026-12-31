import 'dart:convert';

import 'package:http/http.dart' as http;

import '../config.dart';

/// An error returned by the store API, with a message that can be shown to the customer.
class ApiException implements Exception {
  ApiException(this.message, {this.status = 0, this.errors = const {}});

  final String message;
  final int status;
  final Map<String, List<String>> errors;

  bool get isUnauthorized => status == 401;

  @override
  String toString() => message;
}

/// One page of a list endpoint, with the totals the API sends in X-Total-* headers.
class Page<T> {
  Page(this.items, {required this.page, required this.totalPages, required this.total});

  final List<T> items;
  final int page;
  final int totalPages;
  final int total;

  bool get hasMore => page < totalPages;
}

/// Thin JSON client for the HarbourEdge store API.
class ApiClient {
  ApiClient({http.Client? client}) : _http = client ?? http.Client();

  final http.Client _http;

  /// Cart or customer token sent as `Authorization: Bearer ...`.
  String? token;

  /// `en` or `ar`; product and category names come back in this language.
  String locale = 'en';

  /// Anonymous id of this phone, so suggestions work before the customer signs in.
  String? visitorId;

  Uri _uri(String path, [Map<String, dynamic>? query]) {
    final params = <String, String>{};
    query?.forEach((key, value) {
      if (value != null && '$value'.isNotEmpty) params[key] = '$value';
    });
    return Uri.parse('${AppConfig.baseUrl}/api$path').replace(queryParameters: params.isEmpty ? null : params);
  }

  Map<String, String> _headers({bool auth = true}) => {
    'Accept': 'application/json',
    'Content-Type': 'application/json',
    'X-STOREFRONT-KEY': AppConfig.storefrontKey,
    'X-Locale': locale,
    if (visitorId != null) 'X-Visitor-Id': visitorId!,
    if (auth && token != null) 'Authorization': 'Bearer $token',
  };

  Future<dynamic> get(String path, {Map<String, dynamic>? query, bool auth = true}) async {
    final response = await _send(() => _http.get(_uri(path, query), headers: _headers(auth: auth)));
    return _decode(response);
  }

  Future<Page<T>> getPage<T>(String path, T Function(Map<String, dynamic>) parse, {Map<String, dynamic>? query}) async {
    final response = await _send(() => _http.get(_uri(path, query), headers: _headers()));
    final body = _decode(response);
    final list = (body is List ? body : (body is Map ? body['data'] ?? const [] : const [])) as List;
    int header(String name, int fallback) => int.tryParse(response.headers[name] ?? '') ?? fallback;
    return Page(
      list.whereType<Map<String, dynamic>>().map(parse).toList(),
      page: header('x-page', 1),
      totalPages: header('x-total-pages', 1),
      total: header('x-total-count', list.length),
    );
  }

  Future<dynamic> post(String path, [Map<String, dynamic>? body, bool auth = true]) async {
    final response = await _send(
      () => _http.post(
        _uri(path),
        headers: _headers(auth: auth),
        body: jsonEncode(body ?? const {}),
      ),
    );
    return _decode(response);
  }

  Future<dynamic> put(String path, [Map<String, dynamic>? body]) async {
    final response = await _send(() => _http.put(_uri(path), headers: _headers(), body: jsonEncode(body ?? const {})));
    return _decode(response);
  }

  Future<dynamic> delete(String path) async {
    final response = await _send(() => _http.delete(_uri(path), headers: _headers()));
    return _decode(response);
  }

  Future<http.Response> _send(Future<http.Response> Function() request) async {
    try {
      return await request().timeout(const Duration(seconds: 30));
    } catch (_) {
      throw ApiException('network', status: 0);
    }
  }

  dynamic _decode(http.Response response) {
    dynamic body;
    try {
      body = response.body.isEmpty ? null : jsonDecode(utf8.decode(response.bodyBytes));
    } catch (_) {
      body = null;
    }

    if (response.statusCode >= 200 && response.statusCode < 300) return body;

    var message = 'error';
    final errors = <String, List<String>>{};
    if (body is Map) {
      message = (body['message'] ?? body['detail'] ?? body['hydra:description'] ?? body['title'] ?? message).toString();
      final raw = body['errors'];
      if (raw is Map) {
        raw.forEach((key, value) => errors['$key'] = value is List ? value.map((e) => '$e').toList() : ['$value']);
      }
    }
    throw ApiException(message, status: response.statusCode, errors: errors);
  }
}
