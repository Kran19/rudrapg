import 'package:dio/dio.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import '../../../core/network/api_client.dart';
import 'package:shared_preferences/shared_preferences.dart';

final authRepositoryProvider = Provider<AuthRepository>((ref) {
  return AuthRepository(
    ref.read(apiClientProvider),
    ref.read(sharedPreferencesProvider),
  );
});

class AuthRepository {
  final Dio _dio;
  final SharedPreferences _prefs;

  AuthRepository(this._dio, this._prefs);

  Future<void> login(String phone, String password) async {
    try {
      final response = await _dio.post('/auth/login', data: {
        'phone': phone,
        'password': password,
      });

      if (response.statusCode == 200) {
        final dynamic data = response.data;
        if (data is Map && data['data'] is Map && data['data']['token'] != null) {
          await _prefs.setString('auth_token', data['data']['token'].toString());
          // Could also save user data to prefs if needed
        }
      }
    } on DioException catch (e) {
      final dynamic errData = e.response?.data;
      if (e.response?.statusCode == 422) {
        final msg = (errData is Map && errData['message'] != null)
            ? errData['message'].toString()
            : 'Validation Error';
        throw Exception(msg);
      } else if (e.response?.statusCode == 401) {
        throw Exception('Invalid credentials');
      }
      throw Exception('Failed to connect to server');
    }
  }

  Future<void> logout() async {
    try {
      await _dio.post('/auth/logout');
    } catch (e) {
      // Ignore errors on logout, just clear local state
    } finally {
      await _prefs.remove('auth_token');
    }
  }

  Future<String> requestPasswordReset(String phone, {String? notes}) async {
    try {
      final response = await _dio.post('/auth/forgot-password-request', data: {
        'phone': phone,
        if (notes != null && notes.isNotEmpty) 'notes': notes,
      });

      final dynamic resData = response.data;
      if (response.statusCode == 200 || response.statusCode == 201) {
        return (resData is Map && resData['message'] != null)
            ? resData['message'].toString()
            : 'Password reset request submitted successfully.';
      }
      final errMsg = (resData is Map && resData['message'] != null)
          ? resData['message'].toString()
          : 'Failed to submit password reset request.';
      throw Exception(errMsg);
    } on DioException catch (e) {
      final dynamic errData = e.response?.data;
      if (errData is Map && errData['message'] != null) {
        throw Exception(errData['message'].toString());
      }
      throw Exception('Failed to connect to server. Please try again.');
    }
  }
}
