import 'package:dio/dio.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter/foundation.dart';

// Provide the SharedPreferences instance
final sharedPreferencesProvider = Provider<SharedPreferences>((ref) {
  throw UnimplementedError();
});

const String _prodBaseUrl = 'https://rudrapg.emperorsmartsolutions.com/api/v1';
const String _localBaseUrl = 'http://127.0.0.1:8000/api/v1';
const String _emulatorBaseUrl = 'http://10.0.2.2:8000/api/v1';

// Provide the Dio API client
final apiClientProvider = Provider<Dio>((ref) {
  final prefs = ref.read(sharedPreferencesProvider);
  
  // Production-Ready URL Resolution:
  // Default to the production server so live data always loads seamlessly.
  String baseUrl = _prodBaseUrl;
  
  const bool useLocal = bool.fromEnvironment('USE_LOCAL_API', defaultValue: false);
  if (useLocal) {
    if (kIsWeb) {
      baseUrl = _localBaseUrl;
    } else if (defaultTargetPlatform == TargetPlatform.android) {
      // Android emulator maps 10.0.2.2 to host's localhost
      baseUrl = _emulatorBaseUrl;
    } else {
      baseUrl = _localBaseUrl;
    }
  }
  
  // 3. Allow build-time override via --dart-define=API_URL=...
  const envBaseUrl = String.fromEnvironment('API_URL');
  if (envBaseUrl.isNotEmpty) {
    baseUrl = envBaseUrl;
  }

  final dio = Dio(BaseOptions(
    baseUrl: baseUrl,
    connectTimeout: const Duration(seconds: 60),
    receiveTimeout: const Duration(seconds: 120),
    sendTimeout: const Duration(seconds: 120),
    headers: {
      'Accept': 'application/json',
    },
  ));

  // Add Auth Interceptor
  dio.interceptors.add(InterceptorsWrapper(
    onRequest: (options, handler) {
      if (options.data is FormData) {
        options.contentType = null;
        options.headers.remove('Content-Type');
        options.headers.remove('content-type');
      }
      final rawToken = prefs.getString('auth_token');
      if (rawToken != null && rawToken.trim().isNotEmpty) {
        var cleanToken = rawToken.trim();
        if ((cleanToken.startsWith('"') && cleanToken.endsWith('"')) ||
            (cleanToken.startsWith("'") && cleanToken.endsWith("'"))) {
          cleanToken = cleanToken.substring(1, cleanToken.length - 1).trim();
        }
        options.headers['Authorization'] = 'Bearer $cleanToken';
      }
      return handler.next(options);
    },
    onError: (DioException e, handler) async {
      // Handle 401 Unauthorized or 403 suspended/inactive session: clear stored token
      final statusCode = e.response?.statusCode;
      final respMsg = (e.response?.data is Map)
          ? (e.response!.data['message']?.toString().toLowerCase() ?? '')
          : '';
      final isRevokedOrSuspended = statusCode == 401 ||
          (statusCode == 403 &&
              (respMsg.contains('suspended') || respMsg.contains('inactive')));
      if (isRevokedOrSuspended) {
        final path = e.requestOptions.path;
        if (!path.contains('/auth/login') && !path.contains('/branch/')) {
          await prefs.remove('auth_token');
          await prefs.remove('user_role');
        }
      }
      return handler.next(e);
    }
  ));

  // Logging Interceptor strictly in debug builds (never log credentials/PII in release)
  if (kDebugMode) {
    dio.interceptors.add(LogInterceptor(
      requestBody: true,
      responseBody: true,
    ));
  }

  return dio;
});
