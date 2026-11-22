import 'dart:async';
import 'package:dio/dio.dart';
import 'package:http_parser/http_parser.dart';
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:image_picker/image_picker.dart';
import 'package:permission_handler/permission_handler.dart';
import '../../core/constants/app_colors.dart';
import '../../core/constants/app_spacing.dart';
import '../../core/constants/app_typography.dart';
import '../../core/widgets/custom_button.dart';
import '../../core/widgets/custom_card.dart';
import '../../core/widgets/custom_text_field.dart';
import '../home/data/student_repository.dart';
import 'package:flutter/foundation.dart';

class ElectricityScreen extends ConsumerStatefulWidget {
  const ElectricityScreen({super.key});

  @override
  ConsumerState<ElectricityScreen> createState() => _ElectricityScreenState();
}

class _ElectricityScreenState extends ConsumerState<ElectricityScreen> {
  final _readingController = TextEditingController();
  XFile? _meterPhoto;
  Uint8List? _meterPhotoBytes;
  bool _isSubmitting = false;
  Timer? _realtimeTimer;

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) {
      ref.invalidate(electricityHistoryProvider);
    });
    // Real-time polling every 12 seconds without user refresh or re-login
    _realtimeTimer = Timer.periodic(const Duration(seconds: 12), (_) {
      if (mounted) {
        ref.invalidate(electricityHistoryProvider);
      }
    });
  }

  @override
  void dispose() {
    _realtimeTimer?.cancel();
    _readingController.dispose();
    super.dispose();
  }

  Future<void> _pickImage() async {
    // On Android request runtime camera permission; on iOS image_picker prompts natively via Info.plist
    if (!kIsWeb && defaultTargetPlatform == TargetPlatform.android) {
      final status = await Permission.camera.request();
      if (!status.isGranted) {
        if (mounted) {
          ScaffoldMessenger.of(context).showSnackBar(
            const SnackBar(content: Text('Permission required to access camera')),
          );
        }
        return;
      }
    }

    if (!mounted) return;
    final ImageSource? source = await showModalBottomSheet<ImageSource>(
      context: context,
      builder: (ctx) => SafeArea(
        child: Wrap(
          children: [
            ListTile(
              leading: const Icon(Icons.photo_camera),
              title: const Text('Take Meter Photo with Camera'),
              onTap: () => Navigator.of(ctx).pop(ImageSource.camera),
            ),
            ListTile(
              leading: const Icon(Icons.photo_library),
              title: const Text('Choose from Photo Library'),
              onTap: () => Navigator.of(ctx).pop(ImageSource.gallery),
            ),
          ],
        ),
      ),
    );
    if (source == null) return;

    final picker = ImagePicker();
    final image = await picker.pickImage(
      source: source,
      imageQuality: 70,
      maxWidth: 1200,
      maxHeight: 1200,
    );
    if (image != null) {
      final bytes = await image.readAsBytes();
      setState(() {
        _meterPhoto = image;
        _meterPhotoBytes = bytes;
      });
    }
  }

  Future<void> _submitReading() async {
    final reading = _readingController.text.trim();
    if (reading.isEmpty) {
      ScaffoldMessenger.of(context).showSnackBar(const SnackBar(content: Text('Please enter current reading.')));
      return;
    }
    if (_meterPhotoBytes == null) {
      ScaffoldMessenger.of(context).showSnackBar(const SnackBar(content: Text('Please capture or upload month-end meter photo.')));
      return;
    }

    setState(() {
      _isSubmitting = true;
    });

    try {
      final Map<String, dynamic> map = {
        'current_reading': reading,
      };
      if (_meterPhotoBytes != null) {
        map['meter_photo_path'] = MultipartFile.fromBytes(
          _meterPhotoBytes!,
          filename: 'meter_photo.jpg',
          contentType: MediaType('image', 'jpeg'),
        );
      }
      final formData = FormData.fromMap(map);

      await ref.read(studentRepositoryProvider).submitElectricityReading(formData);

      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(content: Text('Reading submitted successfully! Sub Admin will audit.')),
        );
        _readingController.clear();
        setState(() {
          _meterPhoto = null;
        });
        ref.invalidate(electricityHistoryProvider);
      }
    } catch (e) {
      if (mounted) {
        String msg = e.toString().replaceFirst('Exception: ', '');
        ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(msg)));
      }
    } finally {
      if (mounted) {
        setState(() {
          _isSubmitting = false;
        });
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    final historyAsync = ref.watch(electricityHistoryProvider);
    final profileAsync = ref.watch(studentProfileProvider);
    final isPhotoAttached = _meterPhoto != null;

    return Scaffold(
      backgroundColor: AppColors.background,
      appBar: AppBar(
        title: const Text('Electricity Sub-Meter Readings'),
        elevation: 0,
        backgroundColor: Colors.white,
        foregroundColor: AppColors.primary,
        actions: [
          IconButton(
            icon: const Icon(Icons.refresh_rounded),
            tooltip: 'Refresh Readings',
            onPressed: () => ref.invalidate(electricityHistoryProvider),
          ),
        ],
      ),
      body: SafeArea(
        child: Center(
          child: ConstrainedBox(
            constraints: const BoxConstraints(maxWidth: AppSpacing.maxContentWidth),
            child: RefreshIndicator(
              onRefresh: () async {
                ref.invalidate(electricityHistoryProvider);
                await ref.read(electricityHistoryProvider.future);
              },
              child: SingleChildScrollView(
                physics: const AlwaysScrollableScrollPhysics(),
                padding: AppSpacing.responsivePagePadding(context),
                child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  // Current Reading Summary Card
                  profileAsync.when(
                    data: (profile) {
                      return CustomCard(
                        backgroundColor: AppColors.primary,
                        padding: AppSpacing.responsiveCardPadding(context),
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Row(
                              mainAxisAlignment: MainAxisAlignment.spaceBetween,
                              children: [
                                Expanded(
                                  child: Text(
                                    'SUB-METER OVERVIEW',
                                    style: AppTypography.caption.copyWith(color: Colors.white70, letterSpacing: 1.0),
                                    maxLines: 1,
                                    overflow: TextOverflow.ellipsis,
                                  ),
                                ),
                                historyAsync.maybeWhen(
                                  data: (history) {
                                    if (history.isEmpty) return const SizedBox();
                                    final latest = history.first;
                                    final rawStatus = (latest['status_label'] ?? latest['status'] ?? '').toString().toUpperCase();
                                    final bool isApproved = rawStatus.contains('APPROVED') || rawStatus.contains('CONFIRMED') || latest['is_approved'] == true;
                                    return Container(
                                      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                                      decoration: BoxDecoration(
                                        color: isApproved ? const Color(0xFF10B981) : const Color(0xFFF59E0B),
                                        borderRadius: BorderRadius.circular(12),
                                      ),
                                      child: Text(
                                        isApproved ? '✓ APPROVED & CONFIRMED' : 'AUDIT PENDING',
                                        style: const TextStyle(color: Colors.white, fontSize: 11, fontWeight: FontWeight.bold),
                                      ),
                                    );
                                  },
                                  orElse: () => const SizedBox(),
                                ),
                              ],
                            ),
                            const SizedBox(height: AppSpacing.md),
                            Text(
                              'Room ${profile.roomNumber}',
                              style: AppTypography.displayMedium.copyWith(color: Colors.white),
                              maxLines: 1,
                              overflow: TextOverflow.ellipsis,
                            ),
                            const SizedBox(height: 4),
                            Text(
                              'Branch: ${profile.branchName}',
                              style: AppTypography.bodySmall.copyWith(color: Colors.white70),
                              maxLines: 1,
                              overflow: TextOverflow.ellipsis,
                            ),
                          ],
                        ),
                      );
                    },
                    loading: () => const Center(child: CircularProgressIndicator()),
                    error: (err, stack) => const SizedBox(),
                  ),
                  const SizedBox(height: AppSpacing.xxl),

                  // Upload New Reading Card
                  Text('Submit Monthly Reading', style: AppTypography.titleLarge),
                  const SizedBox(height: AppSpacing.md),
                  CustomCard(
                    padding: AppSpacing.responsiveCardPadding(context),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        historyAsync.maybeWhen(
                          data: (history) {
                            double baseline = 0;
                            if (history.isNotEmpty) {
                              baseline = double.tryParse(history.first['current_reading']?.toString() ?? '0') ?? 0;
                            }
                            return Container(
                              margin: const EdgeInsets.only(bottom: AppSpacing.md),
                              padding: const EdgeInsets.symmetric(horizontal: AppSpacing.md, vertical: 10),
                              decoration: BoxDecoration(
                                color: AppColors.secondary.withValues(alpha: 0.08),
                                borderRadius: BorderRadius.circular(12),
                                border: Border.all(color: AppColors.secondary.withValues(alpha: 0.2)),
                              ),
                              child: Row(
                                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                                children: [
                                  Text('Previous / Baseline Reading:', style: AppTypography.caption.copyWith(fontWeight: FontWeight.bold)),
                                  Text('${baseline.toStringAsFixed(1)} kWh', style: AppTypography.titleSmall.copyWith(color: AppColors.secondary, fontWeight: FontWeight.bold)),
                                ],
                              ),
                            );
                          },
                          orElse: () => const SizedBox(),
                        ),
                        CustomTextField(
                          label: 'Current Sub-Meter Reading (kWh)',
                          hint: 'Enter meter reading',
                          prefixIcon: Icons.electric_meter_rounded,
                          keyboardType: TextInputType.number,
                          controller: _readingController,
                        ),
                        const SizedBox(height: AppSpacing.md),

                        CustomCard(
                          onTap: _pickImage,
                          backgroundColor: isPhotoAttached ? AppColors.success.withValues(alpha: 0.05) : Colors.white,
                          border: Border.all(color: isPhotoAttached ? AppColors.success : AppColors.divider),
                          child: Row(
                            children: [
                              Icon(
                                isPhotoAttached ? Icons.check_circle_rounded : Icons.camera_alt_outlined,
                                color: isPhotoAttached ? AppColors.success : AppColors.secondary,
                              ),
                              const SizedBox(width: AppSpacing.md),
                              Expanded(
                                child: Column(
                                  crossAxisAlignment: CrossAxisAlignment.start,
                                  children: [
                                    Text('Physical Meter Photo Snapshot', style: AppTypography.titleSmall),
                                    const SizedBox(height: 2),
                                    Text(
                                      isPhotoAttached ? 'Attached: ${_meterPhoto!.name}' : 'Tap to capture meter photo',
                                      style: AppTypography.bodySmall.copyWith(
                                        color: isPhotoAttached ? AppColors.success : AppColors.textSecondary,
                                      ),
                                      maxLines: 1,
                                      overflow: TextOverflow.ellipsis,
                                    ),
                                  ],
                                ),
                              ),
                            ],
                          ),
                        ),
                        const SizedBox(height: AppSpacing.lg),

                        CustomButton(
                          text: 'Submit Reading for Audit',
                          icon: Icons.send_rounded,
                          isLoading: _isSubmitting,
                          onPressed: _submitReading,
                        ),
                      ],
                    ),
                  ),
                  const SizedBox(height: AppSpacing.xxl),

                  // Reading History Logs
                  Text('Meter Reading History', style: AppTypography.titleLarge),
                  const SizedBox(height: AppSpacing.md),
                  historyAsync.when(
                    data: (history) {
                      if (history.isEmpty) {
                        return const Text('No history found.');
                      }
                      return ListView.separated(
                        shrinkWrap: true,
                        physics: const NeverScrollableScrollPhysics(),
                        itemCount: history.length,
                        separatorBuilder: (context, index) => const SizedBox(height: AppSpacing.md),
                        itemBuilder: (context, index) {
                          final item = history[index];
                          final amount = (double.tryParse(item['total_amount']?.toString() ?? '0') ?? 0).toInt();
                          final String rawStatus = (item['status_label'] ?? item['status'] ?? 'PENDING').toString().toUpperCase().trim();
                          final bool isApproved = rawStatus.contains('APPROVED') || rawStatus.contains('CONFIRMED') || rawStatus == 'PAID' || item['is_approved'] == true;
                          final bool isRejected = rawStatus.contains('REJECT');

                          final Color badgeBg = isApproved
                              ? AppColors.success.withValues(alpha: 0.1)
                              : (isRejected ? AppColors.error.withValues(alpha: 0.1) : AppColors.warning.withValues(alpha: 0.1));
                          final Color badgeText = isApproved
                              ? AppColors.success
                              : (isRejected ? AppColors.error : AppColors.warning);
                          final String label = isApproved ? 'APPROVED & CONFIRMED' : (isRejected ? 'REJECTED' : 'PENDING AUDIT');

                          return CustomCard(
                            child: Row(
                              mainAxisAlignment: MainAxisAlignment.spaceBetween,
                              children: [
                                Expanded(
                                  child: Column(
                                    crossAxisAlignment: CrossAxisAlignment.start,
                                    children: [
                                      Text(
                                        item['reading_month'] ?? 'Month',
                                        style: AppTypography.titleSmall,
                                        maxLines: 1,
                                        overflow: TextOverflow.ellipsis,
                                      ),
                                      const SizedBox(height: 2),
                                      Text(
                                        'Reading: ${item['current_reading']} kWh (${item['units_consumed']} Units)',
                                        style: AppTypography.bodySmall,
                                        maxLines: 1,
                                        overflow: TextOverflow.ellipsis,
                                      ),
                                    ],
                                  ),
                                ),
                                const SizedBox(width: AppSpacing.md),
                                Column(
                                  crossAxisAlignment: CrossAxisAlignment.end,
                                  children: [
                                    Text(
                                      '₹$amount',
                                      style: AppTypography.titleSmall.copyWith(color: isApproved ? AppColors.success : AppColors.textPrimary),
                                      maxLines: 1,
                                      overflow: TextOverflow.ellipsis,
                                    ),
                                    const SizedBox(height: 4),
                                    Container(
                                      padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 2),
                                      decoration: BoxDecoration(
                                        color: badgeBg,
                                        borderRadius: BorderRadius.circular(12),
                                      ),
                                      child: Text(
                                        label,
                                        style: AppTypography.caption.copyWith(color: badgeText, fontWeight: FontWeight.bold),
                                        maxLines: 1,
                                        overflow: TextOverflow.ellipsis,
                                      ),
                                    ),
                                  ],
                                ),
                              ],
                            ),
                          );
                        },
                      );
                    },
                    loading: () => const Center(child: CircularProgressIndicator()),
                    error: (err, stack) => Text('Error loading history: $err'),
                  ),
                ],
              ),
            ),
          ),
        ),
      ),
    ),
  );
}
}
