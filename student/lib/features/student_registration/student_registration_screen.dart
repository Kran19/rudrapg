import 'dart:io';
import 'package:dio/dio.dart';
import 'package:http_parser/http_parser.dart';
import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:image_picker/image_picker.dart';
import 'package:permission_handler/permission_handler.dart';
import '../../core/constants/app_colors.dart';
import '../../core/constants/app_spacing.dart';
import '../../core/constants/app_typography.dart';
import '../../core/widgets/custom_button.dart';
import '../../core/widgets/custom_card.dart';
import '../../core/widgets/custom_text_field.dart';
import '../../core/widgets/section_header.dart';
import '../registration_submitted/registration_submitted_screen.dart';
import '../home/data/student_repository.dart';
import 'package:flutter/foundation.dart';

class StudentRegistrationScreen extends ConsumerStatefulWidget {
  final Map<String, dynamic>? verifiedBranch;
  const StudentRegistrationScreen({super.key, this.verifiedBranch});

  @override
  ConsumerState<StudentRegistrationScreen> createState() =>
      _StudentRegistrationScreenState();
}

class _StudentRegistrationScreenState
    extends ConsumerState<StudentRegistrationScreen> {
  final _fullNameController = TextEditingController();
  final _phoneController = TextEditingController();
  final _emailController = TextEditingController();
  final _passwordController = TextEditingController();
  final _confirmPasswordController = TextEditingController();
  final _aadhaarController = TextEditingController();
  final _panController = TextEditingController();
  final _parentNameController = TextEditingController();
  final _parentPhoneController = TextEditingController();
  final _addressController = TextEditingController();
  final _meterReadingController = TextEditingController();
  final _joiningDateController = TextEditingController();
  DateTime _joiningDate = DateTime.now();

  bool _obscurePassword = true;
  bool _obscureConfirmPassword = true;

  XFile? _profilePhoto;
  Uint8List? _profilePhotoBytes;

  XFile? _aadhaarFront;
  Uint8List? _aadhaarFrontBytes;

  XFile? _aadhaarBack;
  Uint8List? _aadhaarBackBytes;

  XFile? _panCard;
  Uint8List? _panCardBytes;
  String _selectedSecondaryIdType = 'PAN_CARD';

  String get _secondaryIdLabel {
    switch (_selectedSecondaryIdType) {
      case 'ELECTION_CARD':
        return 'Election Card (Voter ID)';
      case 'DRIVING_LICENSE':
        return 'Driving License (DL)';
      default:
        return 'PAN Card';
    }
  }

  String get _secondaryIdFieldLabel {
    switch (_selectedSecondaryIdType) {
      case 'ELECTION_CARD':
        return 'Election Card (Voter ID) Number (Optional)';
      case 'DRIVING_LICENSE':
        return 'Driving License (DL) Number (Optional)';
      default:
        return 'PAN Card Number (Optional)';
    }
  }

  String get _secondaryIdHint {
    switch (_selectedSecondaryIdType) {
      case 'ELECTION_CARD':
        return 'Voter ID / EPIC No. (e.g. ABC1234567)';
      case 'DRIVING_LICENSE':
        return 'DL Number (e.g. GJ01 20201234567 or GJ01/2020/12345)';
      default:
        return 'PAN / Voter ID / DL Number (Optional)';
    }
  }

  IconData get _secondaryIdIcon {
    switch (_selectedSecondaryIdType) {
      case 'ELECTION_CARD':
        return Icons.how_to_vote_rounded;
      case 'DRIVING_LICENSE':
        return Icons.directions_car_rounded;
      default:
        return Icons.credit_card_rounded;
    }
  }

  XFile? _meterPhoto;
  Uint8List? _meterPhotoBytes;

  bool _isLoading = false;

  @override
  void initState() {
    super.initState();
    _joiningDateController.text =
        "${_joiningDate.day.toString().padLeft(2, '0')}/${_joiningDate.month.toString().padLeft(2, '0')}/${_joiningDate.year}";
  }

  @override
  void dispose() {
    _fullNameController.dispose();
    _phoneController.dispose();
    _emailController.dispose();
    _passwordController.dispose();
    _confirmPasswordController.dispose();
    _aadhaarController.dispose();
    _panController.dispose();
    _parentNameController.dispose();
    _parentPhoneController.dispose();
    _addressController.dispose();
    _meterReadingController.dispose();
    _joiningDateController.dispose();
    super.dispose();
  }

  void _showError(String message) {
    if (mounted) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          backgroundColor: AppColors.error,
          content: Row(
            children: [
              const Icon(
                Icons.warning_amber_rounded,
                color: Colors.white,
                size: 20,
              ),
              const SizedBox(width: 8),
              Expanded(
                child: Text(
                  message,
                  style: const TextStyle(fontWeight: FontWeight.bold),
                ),
              ),
            ],
          ),
        ),
      );
    }
  }

  void _showZoomableImageViewer(
    BuildContext context,
    String title,
    XFile file,
    Uint8List? bytes,
  ) {
    showDialog(
      context: context,
      builder: (ctx) => Dialog(
        backgroundColor: Colors.transparent,
        insetPadding: const EdgeInsets.all(12),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            Container(
              padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 10),
              decoration: const BoxDecoration(
                color: AppColors.primary,
                borderRadius: BorderRadius.vertical(top: Radius.circular(16)),
              ),
              child: Row(
                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                children: [
                  Expanded(
                    child: Text(
                      title,
                      style: AppTypography.titleSmall.copyWith(
                        color: Colors.white,
                      ),
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                    ),
                  ),
                  IconButton(
                    icon: const Icon(Icons.close_rounded, color: Colors.white),
                    onPressed: () => Navigator.of(ctx).pop(),
                  ),
                ],
              ),
            ),
            Container(
              constraints: const BoxConstraints(maxHeight: 450),
              color: Colors.black,
              child: InteractiveViewer(
                minScale: 0.5,
                maxScale: 4.0,
                child: bytes != null
                    ? Image.memory(bytes, fit: BoxFit.contain)
                    : (kIsWeb
                        ? Image.network(file.path, fit: BoxFit.contain)
                        : Image.file(File(file.path), fit: BoxFit.contain)),
              ),
            ),
          ],
        ),
      ),
    );
  }

  Future<void> _pickImage(
    ImageSource source,
    void Function(XFile?, Uint8List?) onPicked,
  ) async {
    // On Android request runtime camera permission; on iOS image_picker prompts natively via Info.plist
    if (!kIsWeb && defaultTargetPlatform == TargetPlatform.android) {
      if (source == ImageSource.camera) {
        final status = await Permission.camera.request();
        if (!status.isGranted) {
          _showError('Permission required to access camera');
          return;
        }
      }
    }

    try {
      final ImagePicker picker = ImagePicker();
      final XFile? image = await picker.pickImage(
        source: source,
        imageQuality: 70,
        maxWidth: 1200,
        maxHeight: 1200,
      );
      if (image != null) {
        // Read raw bytes immediately into memory to prevent blob revocation in Web
        final Uint8List bytes = await image.readAsBytes();
        if (bytes.length > 10 * 1024 * 1024) {
          _showError(
            'Image size exceeds 10MB limit. Please select a smaller photo.',
          );
          return;
        }
        setState(() {
          onPicked(image, bytes);
        });
      }
    } catch (e) {
      _showError('Error reading selected image: $e');
    }
  }

  void _showPickerModal(
    String title,
    XFile? currentFile,
    Uint8List? currentBytes,
    void Function(XFile?, Uint8List?) onPicked,
  ) {
    showModalBottomSheet(
      context: context,
      builder: (BuildContext context) {
        return SafeArea(
          child: Wrap(
            children: <Widget>[
              if (currentFile != null || currentBytes != null)
                ListTile(
                  leading: const Icon(
                    Icons.zoom_in_rounded,
                    color: AppColors.primary,
                  ),
                  title: const Text('View Full Screen (Zoom)'),
                  onTap: () {
                    Navigator.of(context).pop();
                    if (currentFile != null) {
                      _showZoomableImageViewer(
                        context,
                        title,
                        currentFile,
                        currentBytes,
                      );
                    }
                  },
                ),
              ListTile(
                leading: const Icon(Icons.photo_library),
                title: const Text('Choose from Photo Library'),
                onTap: () {
                  _pickImage(ImageSource.gallery, onPicked);
                  Navigator.of(context).pop();
                },
              ),
              ListTile(
                leading: const Icon(Icons.photo_camera),
                title: const Text('Take Photo with Camera'),
                onTap: () {
                  _pickImage(ImageSource.camera, onPicked);
                  Navigator.of(context).pop();
                },
              ),
            ],
          ),
        );
      },
    );
  }

  Future<void> _submitRegistration() async {
    final phoneDigits = _phoneController.text.trim();
    final parentPhoneDigits = _parentPhoneController.text.trim();
    final aadhaarDigits = _aadhaarController.text.replaceAll(RegExp(r'\D'), '');
    final secondaryIdCode = _panController.text.trim().toUpperCase();

    if (_fullNameController.text.trim().length < 3) {
      _showError('Please enter your full legal name (min 3 characters).');
      return;
    }
    if (phoneDigits.length != 10 ||
        !RegExp(r'^\d{10}$').hasMatch(phoneDigits)) {
      _showError('Please enter a valid 10-digit student mobile number.');
      return;
    }
    if (!_emailController.text.contains('@') ||
        !_emailController.text.contains('.')) {
      _showError('Please enter a valid email address.');
      return;
    }
    final password = _passwordController.text;
    final confirmPassword = _confirmPasswordController.text;
    if (password.length < 6) {
      _showError('Please enter a password with at least 6 characters.');
      return;
    }
    if (password != confirmPassword) {
      _showError('Password and Confirm Password do not match.');
      return;
    }
    if (aadhaarDigits.isNotEmpty && aadhaarDigits.length != 12) {
      _showError('If provided, Aadhaar card number must be 12 digits.');
      return;
    }
    if (secondaryIdCode.isNotEmpty &&
        !RegExp(r'^[A-Z0-9/\-\s]{4,40}$').hasMatch(secondaryIdCode)) {
      _showError(
        'Please enter a valid $_secondaryIdLabel number (letters, digits, /, -, or spaces).',
      );
      return;
    }
    if (_parentNameController.text.trim().length < 3) {
      _showError('Please enter parent or guardian name.');
      return;
    }
    if (parentPhoneDigits.length != 10 ||
        !RegExp(r'^\d{10}$').hasMatch(parentPhoneDigits)) {
      _showError(
        'Please enter a valid 10-digit parent/guardian mobile number.',
      );
      return;
    }
    if (_addressController.text.trim().length < 10) {
      _showError(
        'Please enter complete permanent address (min 10 characters).',
      );
      return;
    }

    if (_profilePhotoBytes == null) {
      _showError('Please upload your Student Profile Passport Photo.');
      return;
    }
    final hasAnyGovernmentId = aadhaarDigits.isNotEmpty ||
        secondaryIdCode.isNotEmpty ||
        _aadhaarFrontBytes != null ||
        _aadhaarBackBytes != null ||
        _panCardBytes != null;
    if (!hasAnyGovernmentId) {
      _showError(
        'Please provide at least one Government ID proof (Aadhaar Card, PAN Card, Election Card, or Driving License).',
      );
      return;
    }

    setState(() => _isLoading = true);

    try {
      final branchCode =
          widget.verifiedBranch?['code']?.toString().trim() ?? '';
      if (branchCode.isEmpty) {
        _showError('Branch QR information is missing. Please go back and scan your branch QR code again.');
        return;
      }
      final formData = FormData.fromMap({
        'branch_code': branchCode,
        'full_name': _fullNameController.text.trim(),
        'phone': phoneDigits,
        'email': _emailController.text.trim(),
        'password': password,
        'aadhaar_number': aadhaarDigits,
        'secondary_id_type': (secondaryIdCode.isNotEmpty || _panCardBytes != null)
            ? _selectedSecondaryIdType
            : '',
        'pan_number': secondaryIdCode,
        'parent_name': _parentNameController.text.trim(),
        'parent_phone': parentPhoneDigits,
        'joining_date': "${_joiningDate.year}-${_joiningDate.month.toString().padLeft(2, '0')}-${_joiningDate.day.toString().padLeft(2, '0')}",
        'current_address': _addressController.text.trim(),
        'starting_meter_reading': _meterReadingController.text.trim(),
      });

      if (_profilePhotoBytes != null) {
        formData.files.add(
          MapEntry(
            'profile_photo',
            MultipartFile.fromBytes(
              _profilePhotoBytes!,
              filename: 'profile_photo.jpg',
              contentType: MediaType('image', 'jpeg'),
            ),
          ),
        );
      }
      if (_aadhaarFrontBytes != null) {
        formData.files.add(
          MapEntry(
            'aadhaar_front',
            MultipartFile.fromBytes(
              _aadhaarFrontBytes!,
              filename: 'aadhaar_front.jpg',
              contentType: MediaType('image', 'jpeg'),
            ),
          ),
        );
      }
      if (_aadhaarBackBytes != null) {
        formData.files.add(
          MapEntry(
            'aadhaar_back',
            MultipartFile.fromBytes(
              _aadhaarBackBytes!,
              filename: 'aadhaar_back.jpg',
              contentType: MediaType('image', 'jpeg'),
            ),
          ),
        );
      }
      if (_panCardBytes != null) {
        formData.files.add(
          MapEntry(
            'pan_card',
            MultipartFile.fromBytes(
              _panCardBytes!,
              filename: '${_selectedSecondaryIdType.toLowerCase()}.jpg',
              contentType: MediaType('image', 'jpeg'),
            ),
          ),
        );
      }
      if (_meterPhotoBytes != null) {
        formData.files.add(
          MapEntry(
            'meter_photo',
            MultipartFile.fromBytes(
              _meterPhotoBytes!,
              filename: 'meter_photo.jpg',
              contentType: MediaType('image', 'jpeg'),
            ),
          ),
        );
      }

      final repo = ref.read(studentRepositoryProvider);
      final appReference = await repo.register(formData);

      if (mounted) {
        Navigator.of(context).pushReplacement(
          MaterialPageRoute(
            builder: (context) => RegistrationSubmittedScreen(
              appReference: appReference,
              branchName: widget.verifiedBranch?['name']?.toString(),
              branchCode: branchCode,
            ),
          ),
        );
      }
    } catch (e) {
      String errorMsg = e.toString();
      if (e is DioException) {
        if (e.response?.statusCode == 413) {
          errorMsg =
              'Uploaded files are too large. Please choose compressed or smaller photos.';
        } else if (e.response?.data != null) {
          final data = e.response!.data;
          if (data is Map && data['errors'] != null) {
            final errors = data['errors'] as Map<String, dynamic>;
            errorMsg = errors.values.first[0].toString();
          } else if (data is Map && data['message'] != null) {
            errorMsg = data['message'].toString();
          } else {
            errorMsg = e.message ?? 'Server response error';
          }
        } else {
          errorMsg = e.message ?? 'Connection error';
        }
      }
      _showError('Registration Failed: $errorMsg');
    } finally {
      if (mounted) setState(() => _isLoading = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final bName =
        widget.verifiedBranch?['name']?.toString().trim().isNotEmpty == true
            ? widget.verifiedBranch!['name'].toString().trim()
            : 'Selected Branch';
    final bCode =
        widget.verifiedBranch?['code']?.toString().trim().isNotEmpty == true
            ? widget.verifiedBranch!['code'].toString().trim()
            : 'N/A';
    final bAddress =
        widget.verifiedBranch?['address']?.toString().trim() ?? '';

    return Scaffold(
      backgroundColor: AppColors.background,
      appBar: AppBar(
        title: const Text('Resident Registration'),
        elevation: 0,
        backgroundColor: Colors.white,
        foregroundColor: AppColors.primary,
      ),
      body: SafeArea(
        child: Center(
          child: ConstrainedBox(
            constraints: const BoxConstraints(maxWidth: AppSpacing.maxContentWidth),
            child: SingleChildScrollView(
              padding: AppSpacing.responsivePagePadding(context),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  CustomCard(
                    backgroundColor: AppColors.primary,
                    padding: AppSpacing.responsiveCardPadding(context),
                child: Row(
                  children: [
                    Container(
                      padding: const EdgeInsets.all(10),
                      decoration: BoxDecoration(
                        color: AppColors.accent.withValues(alpha: 0.2),
                        shape: BoxShape.circle,
                      ),
                      child: const Icon(
                        Icons.qr_code_2_rounded,
                        color: AppColors.accent,
                        size: 24,
                      ),
                    ),
                    const SizedBox(width: AppSpacing.md),
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Container(
                            padding: const EdgeInsets.symmetric(
                              horizontal: 8,
                              vertical: 2,
                            ),
                            decoration: BoxDecoration(
                              color: AppColors.accent.withValues(alpha: 0.2),
                              borderRadius: BorderRadius.circular(12),
                            ),
                            child: Text(
                              'VERIFIED BRANCH QR LOCKED',
                              style: AppTypography.caption.copyWith(
                                color: AppColors.accent,
                                fontWeight: FontWeight.bold,
                              ),
                            ),
                          ),
                          const SizedBox(height: 4),
                          Text(
                            '$bName ($bCode)',
                            style: AppTypography.titleMedium.copyWith(
                              color: Colors.white,
                            ),
                          ),
                          Text(
                            bAddress,
                            style: AppTypography.bodySmall.copyWith(
                              color: Colors.white70,
                            ),
                          ),
                        ],
                      ),
                    ),
                  ],
                ),
              ),
              const SizedBox(height: AppSpacing.xxl),

              Text('Personal Details', style: AppTypography.titleLarge),
              const SizedBox(height: AppSpacing.md),
              CustomTextField(
                label: 'Full Name',
                hint: 'Enter your legal name',
                prefixIcon: Icons.person_outline_rounded,
                controller: _fullNameController,
              ),
              const SizedBox(height: AppSpacing.md),
              CustomTextField(
                label: 'Mobile Number',
                hint: 'Enter 10-digit mobile number',
                prefixIcon: Icons.phone_android_rounded,
                keyboardType: TextInputType.phone,
                controller: _phoneController,
                inputFormatters: [
                  FilteringTextInputFormatter.digitsOnly,
                  LengthLimitingTextInputFormatter(10),
                ],
              ),
              const SizedBox(height: AppSpacing.md),
              CustomTextField(
                label: 'Email Address',
                hint: 'name@domain.com',
                prefixIcon: Icons.email_outlined,
                keyboardType: TextInputType.emailAddress,
                controller: _emailController,
              ),
              const SizedBox(height: AppSpacing.md),
              CustomTextField(
                label: 'Create Account Password',
                hint: 'Minimum 6 characters',
                prefixIcon: Icons.lock_outline_rounded,
                obscureText: _obscurePassword,
                controller: _passwordController,
                suffixIcon: IconButton(
                  icon: Icon(
                    _obscurePassword ? Icons.visibility_off_outlined : Icons.visibility_outlined,
                    color: AppColors.textSecondary,
                    size: 20,
                  ),
                  onPressed: () {
                    setState(() {
                      _obscurePassword = !_obscurePassword;
                    });
                  },
                ),
              ),
              const SizedBox(height: AppSpacing.md),
              CustomTextField(
                label: 'Confirm Password',
                hint: 'Re-enter your password',
                prefixIcon: Icons.lock_reset_rounded,
                obscureText: _obscureConfirmPassword,
                controller: _confirmPasswordController,
                suffixIcon: IconButton(
                  icon: Icon(
                    _obscureConfirmPassword ? Icons.visibility_off_outlined : Icons.visibility_outlined,
                    color: AppColors.textSecondary,
                    size: 20,
                  ),
                  onPressed: () {
                    setState(() {
                      _obscureConfirmPassword = !_obscureConfirmPassword;
                    });
                  },
                ),
              ),
              const SizedBox(height: AppSpacing.md),
              CustomTextField(
                label: 'Joining Date',
                hint: 'Select joining / admission date',
                prefixIcon: Icons.calendar_month_rounded,
                controller: _joiningDateController,
                readOnly: true,
                onTap: () async {
                  final picked = await showDatePicker(
                    context: context,
                    initialDate: _joiningDate,
                    firstDate: DateTime(2020),
                    lastDate: DateTime(2035),
                  );
                  if (picked != null) {
                    setState(() {
                      _joiningDate = picked;
                      _joiningDateController.text =
                          "${picked.day.toString().padLeft(2, '0')}/${picked.month.toString().padLeft(2, '0')}/${picked.year}";
                    });
                  }
                },
              ),
              const SizedBox(height: AppSpacing.xxl),

              Text('KYC Identification', style: AppTypography.titleLarge),
              const SizedBox(height: 4),
              Text(
                'Provide any one or more valid Government ID proofs (Aadhaar, PAN Card, Election Card, or Driving License). All individual ID fields are optional.',
                style: AppTypography.bodySmall.copyWith(color: AppColors.textSecondary),
              ),
              const SizedBox(height: AppSpacing.md),
              CustomTextField(
                label: 'Aadhaar Card Number (Optional)',
                hint: '12-digit Aadhaar Number (Optional)',
                prefixIcon: Icons.badge_outlined,
                keyboardType: TextInputType.number,
                controller: _aadhaarController,
                inputFormatters: [
                  FilteringTextInputFormatter.digitsOnly,
                  LengthLimitingTextInputFormatter(12),
                ],
              ),
              const SizedBox(height: AppSpacing.md),
              _buildSecondaryIdTypeSelector(),
              const SizedBox(height: AppSpacing.md),
              CustomTextField(
                label: _secondaryIdFieldLabel,
                hint: _secondaryIdHint,
                prefixIcon: _secondaryIdIcon,
                controller: _panController,
                textCapitalization: TextCapitalization.characters,
              ),
              const SizedBox(height: AppSpacing.xxl),

              Text(
                'Parent / Guardian Contact',
                style: AppTypography.titleLarge,
              ),
              const SizedBox(height: AppSpacing.md),
              CustomTextField(
                label: 'Parent / Guardian Name',
                hint: 'Father or Guardian Full Name',
                prefixIcon: Icons.family_restroom_rounded,
                controller: _parentNameController,
              ),
              const SizedBox(height: AppSpacing.md),
              CustomTextField(
                label: 'Parent / Guardian Phone',
                hint: 'Enter 10-digit mobile number',
                prefixIcon: Icons.phone_callback_rounded,
                keyboardType: TextInputType.phone,
                controller: _parentPhoneController,
                inputFormatters: [
                  FilteringTextInputFormatter.digitsOnly,
                  LengthLimitingTextInputFormatter(10),
                ],
              ),
              const SizedBox(height: AppSpacing.md),
              CustomTextField(
                label: 'Permanent Address',
                hint: 'House No, Street, City, Pincode',
                prefixIcon: Icons.location_on_outlined,
                maxLines: 2,
                controller: _addressController,
              ),
              const SizedBox(height: AppSpacing.xxl),

              Text('Document Attachments', style: AppTypography.titleLarge),
              const SizedBox(height: AppSpacing.md),
              _buildUploadCard(
                title: 'Student Profile Passport Photo',
                file: _profilePhoto,
                bytes: _profilePhotoBytes,
                icon: Icons.account_box_rounded,
                onTap: () => _showPickerModal(
                  'Profile Photo',
                  _profilePhoto,
                  _profilePhotoBytes,
                  (img, bytes) {
                    _profilePhoto = img;
                    _profilePhotoBytes = bytes;
                  },
                ),
              ),
              const SizedBox(height: AppSpacing.md),
              _buildUploadCard(
                title: 'Aadhaar Card (Front) — Optional',
                file: _aadhaarFront,
                bytes: _aadhaarFrontBytes,
                icon: Icons.file_present_rounded,
                onTap: () => _showPickerModal(
                  'Aadhaar Front',
                  _aadhaarFront,
                  _aadhaarFrontBytes,
                  (img, bytes) {
                    _aadhaarFront = img;
                    _aadhaarFrontBytes = bytes;
                  },
                ),
              ),
              const SizedBox(height: AppSpacing.md),
              _buildUploadCard(
                title: 'Aadhaar Card (Back) — Optional',
                file: _aadhaarBack,
                bytes: _aadhaarBackBytes,
                icon: Icons.file_present_rounded,
                onTap: () => _showPickerModal(
                  'Aadhaar Back',
                  _aadhaarBack,
                  _aadhaarBackBytes,
                  (img, bytes) {
                    _aadhaarBack = img;
                    _aadhaarBackBytes = bytes;
                  },
                ),
              ),
              const SizedBox(height: AppSpacing.md),
              _buildUploadCard(
                title: '$_secondaryIdLabel Photo — Optional',
                file: _panCard,
                bytes: _panCardBytes,
                icon: _secondaryIdIcon,
                onTap: () => _showPickerModal(
                  _secondaryIdLabel,
                  _panCard,
                  _panCardBytes,
                  (img, bytes) {
                    _panCard = img;
                    _panCardBytes = bytes;
                  },
                ),
              ),
              const SizedBox(height: AppSpacing.xxl),

              // Move-in Electricity Sub-Meter Section
              const SectionHeader(
                title: 'Move-in Electricity Sub-Meter',
              ),
              const SizedBox(height: 4),
              Text(
                'Upload your move-in sub-meter reading & photo to calculate monthly consumption bills accurately.',
                style: AppTypography.bodySmall.copyWith(color: AppColors.textSecondary),
              ),
              const SizedBox(height: AppSpacing.md),

              CustomTextField(
                label: 'Starting Sub-Meter Reading (kWh)',
                hint: 'Enter starting meter reading (e.g. 1024.50)',
                prefixIcon: Icons.electric_meter_rounded,
                keyboardType: const TextInputType.numberWithOptions(decimal: true),
                controller: _meterReadingController,
              ),
              const SizedBox(height: AppSpacing.md),

              _buildUploadCard(
                title: 'Starting Sub-Meter Photo',
                file: _meterPhoto,
                bytes: _meterPhotoBytes,
                icon: Icons.camera_alt_outlined,
                onTap: () => _showPickerModal(
                  'Starting Meter Photo',
                  _meterPhoto,
                  _meterPhotoBytes,
                  (img, bytes) {
                    _meterPhoto = img;
                    _meterPhotoBytes = bytes;
                  },
                ),
              ),
              const SizedBox(height: AppSpacing.xxxl),

              if (_isLoading)
                const Center(
                  child: CircularProgressIndicator(color: AppColors.primary),
                )
              else
                CustomButton(
                  text: 'Submit Resident Registration',
                  icon: Icons.arrow_forward_rounded,
                  onPressed: _submitRegistration,
                ),
              const SizedBox(height: AppSpacing.xl),
            ],
          ),
        ),
      ),
    ),
  ),
);
}

  Widget _buildSecondaryIdTypeSelector() {
    const options = [
      ('PAN_CARD', 'PAN Card', Icons.credit_card_rounded),
      ('ELECTION_CARD', 'Election Card', Icons.how_to_vote_rounded),
      ('DRIVING_LICENSE', 'Driving License', Icons.directions_car_rounded),
    ];

    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(
          'Other ID Proof (Optional — Select PAN, Election Card, or DL)',
          style: AppTypography.titleSmall.copyWith(color: AppColors.textPrimary),
        ),
        const SizedBox(height: 8),
        Wrap(
          spacing: 8,
          runSpacing: 8,
          children: options.map((opt) {
            final value = opt.$1;
            final label = opt.$2;
            final icon = opt.$3;
            final isSelected = _selectedSecondaryIdType == value;
            return ChoiceChip(
              avatar: Icon(
                icon,
                size: 16,
                color: isSelected ? Colors.white : AppColors.primary,
              ),
              label: Text(
                label,
                style: TextStyle(
                  fontSize: 12,
                  fontWeight: FontWeight.w600,
                  color: isSelected ? Colors.white : AppColors.textPrimary,
                ),
              ),
              selected: isSelected,
              selectedColor: AppColors.primary,
              backgroundColor: Colors.white,
              checkmarkColor: Colors.white,
              showCheckmark: false,
              side: BorderSide(
                color: isSelected ? AppColors.primary : AppColors.divider,
              ),
              shape: RoundedRectangleBorder(
                borderRadius: BorderRadius.circular(10),
              ),
              onSelected: (_) {
                setState(() {
                  _selectedSecondaryIdType = value;
                });
              },
            );
          }).toList(),
        ),
      ],
    );
  }

  Widget _buildUploadCard({
    required String title,
    required XFile? file,
    required Uint8List? bytes,
    required IconData icon,
    required VoidCallback onTap,
  }) {
    final isUploaded = file != null || bytes != null;
    return CustomCard(
      onTap: onTap,
      backgroundColor: isUploaded
          ? AppColors.success.withValues(alpha: 0.05)
          : Colors.white,
      border: Border.all(
        color: isUploaded
            ? AppColors.success.withValues(alpha: 0.4)
            : AppColors.divider,
      ),
      child: Row(
        children: [
          Container(
            padding: const EdgeInsets.all(10),
            decoration: BoxDecoration(
              color: (isUploaded ? AppColors.success : AppColors.secondary)
                  .withValues(alpha: 0.12),
              shape: BoxShape.circle,
            ),
            child: Icon(
              isUploaded ? Icons.check_circle_rounded : icon,
              color: isUploaded ? AppColors.success : AppColors.secondary,
              size: 22,
            ),
          ),
          const SizedBox(width: AppSpacing.md),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  title,
                  style: AppTypography.titleSmall,
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                ),
                const SizedBox(height: 2),
                Text(
                  isUploaded
                      ? 'Attached: ${file?.name ?? 'Document'} (Tap to Zoom)'
                      : 'Tap to select document file',
                  style: AppTypography.bodySmall.copyWith(
                    color: isUploaded
                        ? AppColors.success
                        : AppColors.textSecondary,
                    fontWeight: isUploaded
                        ? FontWeight.w600
                        : FontWeight.normal,
                  ),
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                ),
              ],
            ),
          ),
          if (isUploaded && file != null)
            IconButton(
              icon: const Icon(Icons.zoom_in_rounded, color: AppColors.primary),
              onPressed: () => _showZoomableImageViewer(context, title, file, bytes),
            )
          else
            const Icon(
              Icons.cloud_upload_outlined,
              color: AppColors.textSecondary,
              size: 20,
            ),
        ],
      ),
    );
  }
}
