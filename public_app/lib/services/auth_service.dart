import 'package:flutter/foundation.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'api_client.dart';

class AuthService extends ChangeNotifier {
  static const _tokenKey = 'surya_customer_token';
  static const _userKey = 'surya_customer_user';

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

  Future<Map<String, dynamic>> requestOtp({required String phone}) async {
    final res = await _api.post('auth/otp/request', {'phone': phone});
    return res;
  }

  Future<void> verifyOtp({required String phone, required String code}) async {
    final res = await _api.post('auth/otp/verify', {'phone': phone, 'code': code});
    final data = res['data'];
    if (data is! Map<String, dynamic>) {
      throw Exception('Invalid OTP response');
    }
    final token = data['token'] as String?;
    final user = data['user'] as Map<String, dynamic>?;
    if (token == null || user == null) {
      throw Exception('Invalid OTP response');
    }
    _api.setToken(token);
    _user = user;
    final prefs = await SharedPreferences.getInstance();
    await prefs.setString(_tokenKey, token);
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
