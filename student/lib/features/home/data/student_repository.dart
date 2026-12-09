import 'package:dio/dio.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import '../../../core/network/api_client.dart';
import '../../../data/models/resident_model.dart';

final studentRepositoryProvider = Provider<StudentRepository>((ref) {
  return StudentRepository(ref.read(apiClientProvider));
});

final studentProfileProvider = FutureProvider.autoDispose<ResidentModel>((ref) async {
  final repository = ref.read(studentRepositoryProvider);
  return repository.getProfile();
});

final electricityHistoryProvider = FutureProvider.autoDispose<List<dynamic>>((ref) async {
  final repository = ref.read(studentRepositoryProvider);
  return repository.getElectricityReadings();
});

final paymentHistoryProvider = FutureProvider.autoDispose<List<dynamic>>((ref) async {
  final repository = ref.read(studentRepositoryProvider);
  return repository.getPayments();
});

final complaintHistoryProvider = FutureProvider.autoDispose<List<dynamic>>((ref) async {
  final repository = ref.read(studentRepositoryProvider);
  return repository.getComplaints();
});

final noticeHistoryProvider = FutureProvider.autoDispose<List<dynamic>>((ref) async {
  final repository = ref.read(studentRepositoryProvider);
  return repository.getNotices();
});

class StudentRepository {
  final Dio _dio;

  StudentRepository(this._dio);

  Future<ResidentModel> getProfile() async {
    try {
      final response = await _dio.get('/student/profile');
      if (response.statusCode == 200) {
        final data = response.data;
        final studentData = data['student'] ?? data['data'] ?? data;
        
        final monthlyRent = double.tryParse((studentData['bed']?['monthly_rent'] ?? studentData['monthly_rent'])?.toString() ?? '0') ?? 0;
        final amountLeft = double.tryParse((studentData['amount_left'] ?? studentData['rent_balance_due'])?.toString() ?? '0') ?? 0;
        final totalRentDue = double.tryParse(studentData['total_rent_due']?.toString() ?? '') ?? monthlyRent;
        final amountPaid = double.tryParse(studentData['amount_paid']?.toString() ?? '') ?? (monthlyRent > amountLeft ? (monthlyRent - amountLeft) : 0);
        final rentStatusDisplay = studentData['rent_status_display']?.toString() ?? '';

        final branchMap = studentData['branch'] is Map ? (studentData['branch'] as Map) : null;
        final rawManagerName = studentData['branch_manager_name'] ?? branchMap?['manager_name'] ?? studentData['manager_name'];
        final rawManagerPhone = studentData['branch_manager_phone'] ?? branchMap?['manager_phone'] ?? studentData['manager_phone'] ?? branchMap?['phone'];

        final branchManagerName = (rawManagerName != null && rawManagerName.toString().trim().isNotEmpty)
            ? rawManagerName.toString().trim()
            : 'Branch Manager';
        final branchManagerPhone = (rawManagerPhone != null && rawManagerPhone.toString().trim().isNotEmpty)
            ? rawManagerPhone.toString().trim()
            : '';

        return ResidentModel(
          id: studentData['id']?.toString() ?? '',
          fullName: studentData['full_name'] ?? studentData['name'] ?? '',
          phone: studentData['phone'] ?? '',
          email: studentData['email'] ?? '',
          aadhaarNumber: studentData['aadhaar_number'] ?? '',
          panNumber: studentData['pan_number'] ?? '',
          secondaryIdType: studentData['secondary_id_type']?.toString() ?? '',
          secondaryIdLabel: studentData['secondary_id_label']?.toString() ?? 'PAN / Election Card / DL',
          parentName: studentData['parent_name'] ?? '',
          parentPhone: studentData['parent_phone'] ?? '',
          emergencyContact: studentData['emergency_contact'] ?? studentData['parent_phone'] ?? '',
          currentAddress: studentData['current_address'] ?? '',
          branchId: studentData['branch']?['id']?.toString() ?? '',
          branchName: studentData['branch']?['name'] ?? 'N/A',
          floorNumber: int.tryParse(studentData['room']?['floor_number']?.toString() ?? '1') ?? 1,
          roomNumber: studentData['room']?['room_number'] ?? studentData['bed']?['room']?['room_number'] ?? 'N/A',
          bedCode: studentData['bed']?['bed_code'] ?? 'N/A',
          sharingType: studentData['room']?['sharing_type'] ?? 'N/A',
          monthlyRent: monthlyRent,
          securityDeposit: double.tryParse((studentData['bed']?['security_deposit'] ?? studentData['deposit_amount'])?.toString() ?? '0') ?? 0,
          amountLeft: amountLeft,
          totalRentDue: totalRentDue,
          amountPaid: amountPaid,
          joiningDate: studentData['joining_date'] ?? 'N/A',
          rentStatus: studentData['rent_status'] ?? 'N/A',
          rentStatusDisplay: rentStatusDisplay,
          depositStatus: studentData['deposit_status'] ?? 'N/A',
          kycStatus: studentData['kyc_status'] ?? 'N/A',
          status: studentData['status'] ?? 'PENDING_APPROVAL',
          branchManagerName: branchManagerName,
          branchManagerPhone: branchManagerPhone,
          emergencyContactName: studentData['parent_name'] ?? '',
          emergencyContactPhone: studentData['emergency_contact'] ?? studentData['parent_phone'] ?? '',
        );
      }
      throw Exception('Failed to load profile');
    } catch (e) {
      throw Exception('Error fetching profile: $e');
    }
  }

  Future<void> updateProfile(Map<String, dynamic> data) async {
    try {
      final response = await _dio.post('/student/profile/update', data: data);
      if (response.statusCode != 200) {
        throw Exception(response.data['message'] ?? 'Failed to update profile');
      }
    } catch (e) {
      if (e is DioException && e.response?.data != null && e.response!.data is Map) {
        final msg = e.response!.data['message'] ?? e.response!.data['error'];
        if (msg != null) throw Exception(msg.toString());
      }
      throw Exception('Error updating profile: $e');
    }
  }

  Future<List<dynamic>> getElectricityReadings() async {
    try {
      final response = await _dio.get('/student/electricity-readings');
      return response.data['data'] ?? [];
    } catch (e) {
      throw Exception('Error fetching electricity readings: $e');
    }
  }

  Future<void> submitElectricityReading(FormData formData) async {
    try {
      await _dio.post(
        '/student/electricity-reading',
        data: formData,
      );
    } catch (e) {
      if (e is DioException && e.response?.data != null && e.response!.data is Map) {
        final msg = e.response!.data['message'] ?? e.response!.data['error'];
        if (msg != null) throw Exception(msg.toString());
      }
      throw Exception('Error submitting reading: $e');
    }
  }

  Future<List<dynamic>> getPayments() async {
    try {
      final response = await _dio.get('/student/payments');
      return response.data['data'] ?? [];
    } catch (e) {
      throw Exception('Error fetching payments: $e');
    }
  }

  Future<void> submitPaymentProof(FormData formData) async {
    try {
      await _dio.post(
        '/student/payment-proof',
        data: formData,
        options: Options(contentType: null, headers: {'Accept': 'application/json'}),
      );
    } catch (e) {
      throw Exception('Error submitting payment proof: $e');
    }
  }

  Future<List<dynamic>> getComplaints() async {
    try {
      final response = await _dio.get('/student/complaints');
      return response.data['data'] ?? [];
    } catch (e) {
      throw Exception('Error fetching complaints: $e');
    }
  }

  Future<void> createComplaint(Map<String, dynamic> data) async {
    try {
      await _dio.post('/student/complaint', data: data);
    } catch (e) {
      throw Exception('Error creating complaint: $e');
    }
  }

  Future<List<dynamic>> getNotices() async {
    try {
      final response = await _dio.get('/student/notices');
      return response.data['data'] ?? [];
    } catch (e) {
      throw Exception('Error fetching notices: $e');
    }
  }

  Future<String> register(FormData formData) async {
    try {
      final response = await _dio.post(
        '/student/register',
        data: formData,
        options: Options(contentType: null, headers: {'Accept': 'application/json'}),
      );
      if (response.statusCode != 201) {
        throw Exception('Failed to register');
      }
      return response.data['data']['app_reference'] ?? 'REG-UNKNOWN';
    } catch (e) {
      if (e is DioException) {
        rethrow;
      }
      throw Exception('Error registering student: $e');
    }
  }

  Future<void> deleteAccount() async {
    try {
      await _dio.delete('/student/account');
    } catch (e) {
      if (e is DioException) {
        rethrow;
      }
      throw Exception('Error deleting account: $e');
    }
  }

  Future<void> changePassword({
    required String currentPassword,
    required String newPassword,
    required String confirmPassword,
  }) async {
    try {
      final response = await _dio.post('/student/change-password', data: {
        'current_password': currentPassword,
        'new_password': newPassword,
        'confirm_password': confirmPassword,
      });
      if (response.statusCode != 200) {
        final dynamic resData = response.data;
        final msg = (resData is Map && resData['message'] != null)
            ? resData['message'].toString()
            : 'Failed to update password';
        throw Exception(msg);
      }
    } catch (e) {
      if (e is DioException) {
        final dynamic errData = e.response?.data;
        dynamic message;
        if (errData is Map) {
          message = errData['message'];
          if (message == null && errData['errors'] is Map) {
            final errors = errData['errors'] as Map;
            final cp = errors['current_password'];
            final pw = errors['password'];
            if (cp is List && cp.isNotEmpty) {
              message = cp[0];
            } else if (pw is List && pw.isNotEmpty) {
              message = pw[0];
            }
          }
        }
        throw Exception(message?.toString() ?? e.message ?? 'Failed to update password');
      }
      rethrow;
    }
  }
}
