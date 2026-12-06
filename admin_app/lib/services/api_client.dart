import 'dart:convert';
import 'package:flutter_dotenv/flutter_dotenv.dart';
import 'package:http/http.dart' as http;

class ApiException implements Exception {
  final int statusCode;
  final String message;
  final Map<String, dynamic>? data;
  ApiException(this.statusCode, this.message, [this.data]);
  @override
  String toString() => message;
}

class ApiClient {
  ApiClient._internal();
  static final ApiClient instance = ApiClient._internal();

  String? _token;
  final String _baseUrl = dotenv.env['API_BASE_URL'] ?? 'http://10.0.2.2:8000/api/v1';

  void setToken(String? token) {
    _token = token;
  }

  String? get token => _token;

  Map<String, String> _headers({bool json = true}) {
    final h = <String, String>{'Accept': 'application/json'};
    if (json) h['Content-Type'] = 'application/json';
    if (_token != null) h['Authorization'] = 'Bearer $_token';
    return h;
  }

  String _url(String path) {
    if (path.startsWith('http')) return path;
    return '$_baseUrl/$path'.replaceAll(RegExp(r'([^:])\/\/'), r'$1/');
  }

  Future<Map<String, dynamic>> _decode(http.Response response) async {
    if (response.statusCode >= 200 && response.statusCode < 300) {
      if (response.body.isEmpty) return {'data': null};
      final body = jsonDecode(response.body) as Map<String, dynamic>;
      return body;
    }
    final body = jsonDecode(response.body) as Map<String, dynamic>;
    throw ApiException(response.statusCode, body['message'] ?? 'Request failed', body);
  }

  Future<Map<String, dynamic>> get(String path, {Map<String, String?>? query}) async {
    var uri = Uri.parse(_url(path));
    if (query != null) {
      uri = uri.replace(queryParameters: query.map((k, v) => MapEntry(k, v?.toString() ?? '')));
    }
    final response = await http.get(uri, headers: _headers(json: false));
    return _decode(response);
  }

  Future<Map<String, dynamic>> post(String path, dynamic body) async {
    final response = await http.post(
      Uri.parse(_url(path)),
      headers: _headers(),
      body: body is String ? body : jsonEncode(body),
    );
    return _decode(response);
  }

  Future<Map<String, dynamic>> put(String path, dynamic body) async {
    final response = await http.put(
      Uri.parse(_url(path)),
      headers: _headers(),
      body: body is String ? body : jsonEncode(body),
    );
    return _decode(response);
  }

  Future<Map<String, dynamic>> delete(String path) async {
    final response = await http.delete(Uri.parse(_url(path)), headers: _headers(json: false));
    return _decode(response);
  }
}
