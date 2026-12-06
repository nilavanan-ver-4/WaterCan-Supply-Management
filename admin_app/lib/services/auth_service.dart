import 'dart:convert';
import 'package:flutter/foundation.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'api_client.dart';

class AuthService extends ChangeNotifier {
  static const _tokenKey = 'surya_admin_token';
  static const _userKey = 'surya_admin_user';

  final ApiClient _api = ApiClient.instance;
  bool _isLoaded = false;
  Map<String, dynamic>? _user;

  bool get isLoaded => _isLoaded;
  bool get isLoggedIn => _user != null;
  Map<String, dynamic>? get user => _user;

  Future<void> loadFromStorage() async {
    final prefs = await SharedPreferences.getInstance();
    final token = prefs.getString(_tokenKey);
    if (token != null) {
      _api.setToken(token);
      try {
        final res = await _api.get('auth/me');
        _user = res['data'] as Map<String, dynamic>?;
      } catch (_) {
        await logout();
      }
    }
    _isLoaded = true;
    notifyListeners();
  }

  Future<void> loginWithEmail({required String email, required String password}) async {
    final res = await _api.post('auth/admin/login', {'email': email, 'password': password});
    final data = res['data'];
    if (data is! Map<String, dynamic>) {
      throw Exception('Invalid login response');
    }
    final token = data['token'] as String?;
    final user = data['user'] as Map<String, dynamic>?;
    if (token == null || user == null) {
      throw Exception('Invalid login response');
    }
    final role = user['role_as'] ?? 0;
    if (role != 1 && role != 2) {
      throw Exception('This account is not an admin or staff account.');
    }
    _api.setToken(token);
    _user = user;
    final prefs = await SharedPreferences.getInstance();
    await prefs.setString(_tokenKey, token);
    await prefs.setString(_userKey, jsonEncode(user));
    notifyListeners();
  }

  Future<void> logout() async {
    try {
      await _api.post('auth/logout', {});
    } catch (_) {}
    _api.setToken(null);
    _user = null;
    final prefs = await SharedPreferences.getInstance();
    await prefs.remove(_tokenKey);
    await prefs.remove(_userKey);
    notifyListeners();
  }
}
