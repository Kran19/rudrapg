import 'dart:async';
import 'dart:typed_data';
import 'package:dio/dio.dart';
import 'package:http_parser/http_parser.dart';
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:image_picker/image_picker.dart';
import '../../core/constants/app_colors.dart';
import '../../core/constants/app_spacing.dart';
import '../../core/constants/app_typography.dart';
import '../../core/widgets/custom_button.dart';
import '../../core/widgets/custom_card.dart';
import '../../core/widgets/custom_text_field.dart';
import '../home/data/student_repository.dart';
import 'payment_receipt_service.dart';

class PaymentsScreen extends ConsumerStatefulWidget {
  const PaymentsScreen({super.key});

  @override
  ConsumerState<PaymentsScreen> createState() => _PaymentsScreenState();
}

class _PaymentsScreenState extends ConsumerState<PaymentsScreen> {
  final _utrController = TextEditingController();
  final _amountController = TextEditingController();
  XFile? _proofImage;
  Uint8List? _proofImageBytes;
  bool _isSubmitting = false;
  Timer? _realtimeTimer;

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) {
      ref.invalidate(studentProfileProvider);
      ref.invalidate(paymentHistoryProvider);
    });
    // Real-time polling every 12 seconds without user refresh or re-login
    _realtimeTimer = Timer.periodic(const Duration(seconds: 12), (_) {
      if (mounted) {
        ref.invalidate(studentProfileProvider);
        ref.invalidate(paymentHistoryProvider);
      }
    });
  }

  @override
  void dispose() {
    _realtimeTimer?.cancel();
    _utrController.dispose();
    _amountController.dispose();
    super.dispose();
  }

  Future<void> _pickImage(StateSetter setModalState) async {
    final picker = ImagePicker();
    final image = await picker.pickImage(
      source: ImageSource.gallery,
      imageQuality: 70,
      maxWidth: 1200,
      maxHeight: 1200,
    );
    if (image != null) {
      final bytes = await image.readAsBytes();
      setModalState(() {
        _proofImage = image;
        _proofImageBytes = bytes;
      });
    }
  }

  Future<void> _submitProof() async {
    final utr = _utrController.text.trim();
    if (utr.isEmpty) {
      ScaffoldMessenger.of(context).showSnackBar(const SnackBar(content: Text('Please enter UTR number.')));
      return;
    }
    if (_proofImageBytes == null) {
      ScaffoldMessenger.of(context).showSnackBar(const SnackBar(content: Text('Please select a payment screenshot.')));
      return;
    }

    setState(() {
      _isSubmitting = true;
    });

    try {
      final amountVal = double.tryParse(_amountController.text.trim());
      final mapData = <String, dynamic>{
        'utr_number': utr,
        'screenshot_path': MultipartFile.fromBytes(_proofImageBytes!, filename: 'payment_proof.jpg', contentType: MediaType('image', 'jpeg')),
      };
      if (amountVal != null && amountVal > 0) {
        mapData['amount'] = amountVal;
      }
      final formData = FormData.fromMap(mapData);

      await ref.read(studentRepositoryProvider).submitPaymentProof(formData);

      if (mounted) {
        Navigator.pop(context); // close modal
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(
            backgroundColor: AppColors.success,
            content: Text('Payment proof submitted successfully! Branch manager will audit and verify your receipt.'),
          ),
        );
        _utrController.clear();
        _amountController.clear();
        setState(() {
          _proofImage = null;
        });
        ref.invalidate(paymentHistoryProvider);
        ref.invalidate(studentProfileProvider);
      }
    } catch (e) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(e.toString())));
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
    final profileAsync = ref.watch(studentProfileProvider);
    final historyAsync = ref.watch(paymentHistoryProvider);

    return Scaffold(
      backgroundColor: AppColors.background,
      appBar: AppBar(
        title: const Text('Payments & Dues Ledger'),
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
                  // Pending Dues Summary Header Card
                  profileAsync.when(
                    data: (resident) {
                      final bool isRoomSet = resident.isRoomAssigned;
                      final bool isDepositPaid = resident.depositStatus.toUpperCase() == 'PAID' || resident.depositStatus.toUpperCase() == 'VERIFIED';
                      final bool isRentPaid = resident.rentStatus.toUpperCase() == 'PAID' || (resident.isPaid && resident.amountLeft <= 0);
                      final bool isPartial = resident.isPartiallyPaid && resident.amountLeft > 0;
                      final bool isSubmitted = resident.isPaymentSubmitted;

                      final double pendingRent = isRentPaid ? 0.0 : (resident.amountLeft > 0 ? resident.amountLeft : resident.monthlyRent);
                      final double pendingDeposit = isDepositPaid ? 0.0 : resident.securityDeposit;
                      final double totalDue = isRoomSet ? (pendingRent + pendingDeposit) : 0.0;
                      final bool isPaid = isRoomSet && totalDue <= 0 && isRentPaid && (isDepositPaid || resident.securityDeposit == 0);

                      final String badgeText = !isRoomSet
                          ? 'AWAITING BED ALLOCATION'
                          : (isPaid
                              ? '✓ ALL DUES CLEARED'
                              : (isPartial
                                  ? 'PARTIALLY PAID: ₹${resident.amountLeft.toInt()} LEFT'
                                  : (isSubmitted
                                      ? 'UNDER AUDIT ⏳'
                                      : '! DUES PENDING')));

                      final Color badgeColor = !isRoomSet
                          ? Colors.white70
                          : (isPaid
                              ? AppColors.success
                              : (isPartial
                                  ? AppColors.warning
                                  : (isSubmitted
                                      ? AppColors.accent
                                      : AppColors.warning)));

                      final String subtitleText = !isRoomSet
                          ? 'Your room & bed have not been assigned yet. Dues will be calculated once sub-admin allocates your bed.'
                          : (isPaid
                              ? 'All rent and security deposit dues are completely cleared.'
                              : (isPartial
                                  ? 'Deposit/Partial payment: ₹${resident.amountPaid.toInt()} paid. Remaining amount left: ₹${resident.amountLeft.toInt()}.'
                                  : (isSubmitted
                                      ? 'Your payment proof has been submitted and is currently being audited by the branch manager.'
                                      : (isDepositPaid
                                          ? 'Monthly Rent Due: ₹${pendingRent.toInt()} (Deposit Cleared).'
                                          : 'Initial admission payment: Rent ₹${pendingRent.toInt()} + Deposit ₹${pendingDeposit.toInt()}.'))));

                      return Column(
                        children: [
                          CustomCard(
                            backgroundColor: AppColors.primary,
                            padding: AppSpacing.responsiveCardPadding(context),
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                Row(
                                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                                  children: [
                                    Expanded(
                                      flex: 3,
                                      child: Text(
                                        'TOTAL OUTSTANDING DUES',
                                        style: AppTypography.caption.copyWith(color: Colors.white70, letterSpacing: 1.0),
                                        maxLines: 1,
                                        overflow: TextOverflow.ellipsis,
                                      ),
                                    ),
                                    const SizedBox(width: AppSpacing.sm),
                                    Flexible(
                                      flex: 2,
                                      child: Container(
                                        padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                                        decoration: BoxDecoration(
                                          color: badgeColor.withValues(alpha: 0.2),
                                          borderRadius: BorderRadius.circular(16),
                                        ),
                                        child: Text(
                                          badgeText,
                                          style: AppTypography.badge.copyWith(color: badgeColor),
                                          maxLines: 1,
                                          overflow: TextOverflow.ellipsis,
                                        ),
                                      ),
                                    ),
                                  ],
                                ),
                                const SizedBox(height: AppSpacing.sm),
                                Text(
                                  isPaid ? '₹0.00' : (isRoomSet ? '₹${totalDue.toInt()}' : '₹0.00'),
                                  style: AppTypography.displayLarge.copyWith(color: Colors.white),
                                  maxLines: 1,
                                  overflow: TextOverflow.ellipsis,
                                ),
                                const SizedBox(height: AppSpacing.md),
                                Text(
                                  subtitleText,
                                  style: AppTypography.bodySmall.copyWith(color: Colors.white70),
                                ),
                              ],
                            ),
                          ),
                          const SizedBox(height: AppSpacing.xxl),

                      // Breakout Categories Grid
                      Align(
                        alignment: Alignment.centerLeft,
                        child: Text('Dues Breakdown', style: AppTypography.titleLarge),
                      ),
                      const SizedBox(height: AppSpacing.md),
                      Row(
                        children: [
                          Expanded(
                            child: _buildBreakdownCard(
                              title: 'Monthly Rent',
                              amount: isRoomSet
                                  ? (isRentPaid
                                      ? '₹${resident.monthlyRent.toInt()} (Paid)'
                                      : (isPartial
                                          ? '₹${resident.amountLeft.toInt()} Left'
                                          : '₹${resident.monthlyRent.toInt()}'))
                                  : 'Pending',
                              status: isRentPaid
                                  ? 'Paid'
                                  : (isPartial
                                      ? 'Partially Paid'
                                      : (isSubmitted ? 'Verifying' : (isRoomSet ? 'Due' : 'Not Set'))),
                              color: isRentPaid
                                  ? AppColors.success
                                  : (isPartial
                                      ? AppColors.warning
                                      : (isSubmitted ? AppColors.accent : (isRoomSet ? AppColors.warning : Colors.grey))),
                              icon: Icons.home_rounded,
                            ),
                          ),
                          const SizedBox(width: AppSpacing.md),
                          Expanded(
                            child: _buildBreakdownCard(
                              title: 'Security Deposit',
                              amount: isRoomSet
                                  ? (isDepositPaid
                                      ? '₹${resident.securityDeposit.toInt()} (Paid)'
                                      : '₹${resident.securityDeposit.toInt()}')
                                  : 'Pending',
                              status: isDepositPaid
                                  ? 'Paid'
                                  : (isSubmitted ? 'Verifying' : (isRoomSet ? 'Due' : 'Not Set')),
                              color: isDepositPaid
                                  ? AppColors.success
                                  : (isSubmitted ? AppColors.accent : (isRoomSet ? AppColors.warning : Colors.grey)),
                              icon: Icons.security_rounded,
                            ),
                          ),
                        ],
                      ),
                      const SizedBox(height: AppSpacing.md),
                      Row(
                        children: [
                          Expanded(
                            child: _buildBreakdownCard(
                              title: 'Electricity Meter',
                              amount: 'As Consumed',
                              status: 'Meter Audit',
                              color: AppColors.secondary,
                              icon: Icons.bolt_rounded,
                            ),
                          ),
                          const SizedBox(width: AppSpacing.md),
                          Expanded(
                            child: _buildBreakdownCard(
                              title: 'Payable Today',
                              amount: isPaid ? '₹0.00' : (isRoomSet ? '₹${totalDue.toInt()}' : '₹0.00'),
                              status: isPaid ? 'Clear' : (isSubmitted ? 'Auditing' : (isRoomSet ? 'Payable' : 'Pending')),
                              color: isPaid ? AppColors.success : (isSubmitted ? AppColors.accent : (isRoomSet ? AppColors.warning : Colors.grey)),
                              icon: Icons.check_circle_rounded,
                            ),
                          ),
                        ],
                      ),
                    ],
                  );
                },
                loading: () => const Center(child: CircularProgressIndicator()),
                error: (err, stack) => const SizedBox(),
              ),
              const SizedBox(height: AppSpacing.xxl),

              // Branch UPI & Payment Proof Upload Card
              Text('Offline / P2P Payment Proof', style: AppTypography.titleLarge),
              const SizedBox(height: AppSpacing.md),
              CustomCard(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Row(
                      children: [
                        Container(
                          padding: const EdgeInsets.all(10),
                          decoration: BoxDecoration(
                            color: AppColors.secondary.withValues(alpha: 0.12),
                            shape: BoxShape.circle,
                          ),
                          child: const Icon(Icons.qr_code_rounded, color: AppColors.secondary, size: 24),
                        ),
                        const SizedBox(width: AppSpacing.md),
                        Expanded(
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Text('Branch UPI / Bank Transfer', style: AppTypography.titleSmall, maxLines: 1, overflow: TextOverflow.ellipsis),
                              const SizedBox(height: 2),
                              Text('Pay via Branch Reception UPI • GPay / PhonePe', style: AppTypography.bodySmall, maxLines: 1, overflow: TextOverflow.ellipsis),
                            ],
                          ),
                        ),
                      ],
                    ),
                    const SizedBox(height: AppSpacing.lg),
                    CustomButton(
                      text: 'Upload Payment Proof Screenshot',
                      icon: Icons.cloud_upload_outlined,
                      outlined: true,
                      onPressed: () => _showUploadProofModal(context),
                    ),
                  ],
                ),
              ),
              const SizedBox(height: AppSpacing.xxl),

              // Payment Timeline & History
              Text('Payment History', style: AppTypography.titleLarge),
              const SizedBox(height: AppSpacing.md),
              historyAsync.when(
                data: (history) {
                  if (history.isEmpty) {
                    return const Text('No payment history found.');
                  }
                  return ListView.separated(
                    shrinkWrap: true,
                    physics: const NeverScrollableScrollPhysics(),
                    itemCount: history.length,
                    separatorBuilder: (context, index) => const SizedBox(height: AppSpacing.md),
                    itemBuilder: (context, index) {
                      final item = history[index];
                      final amount = (double.tryParse(item['amount']?.toString() ?? '0') ?? 0).toInt();
                      return CustomCard(
                        child: Row(
                          children: [
                            Container(
                              padding: const EdgeInsets.all(12),
                              decoration: BoxDecoration(
                                color: AppColors.success.withValues(alpha: 0.12),
                                shape: BoxShape.circle,
                              ),
                              child: const Icon(Icons.receipt_long_rounded, color: AppColors.success, size: 20),
                            ),
                            const SizedBox(width: AppSpacing.md),
                            Expanded(
                              child: Column(
                                crossAxisAlignment: CrossAxisAlignment.start,
                                children: [
                                  Text(
                                    item['payment_type'] ?? 'PAYMENT',
                                    style: AppTypography.titleSmall,
                                    maxLines: 1,
                                    overflow: TextOverflow.ellipsis,
                                  ),
                                  const SizedBox(height: 2),
                                  Text(
                                    '${item['payment_mode']} • ${item['tx_reference']}',
                                    style: AppTypography.bodySmall,
                                    maxLines: 1,
                                    overflow: TextOverflow.ellipsis,
                                  ),
                                  Text(
                                    item['payment_date'] ?? '',
                                    style: AppTypography.caption,
                                    maxLines: 1,
                                    overflow: TextOverflow.ellipsis,
                                  ),
                                ],
                              ),
                            ),
                            const SizedBox(width: AppSpacing.sm),
                            Column(
                              crossAxisAlignment: CrossAxisAlignment.end,
                              children: [
                                Text(
                                  '₹$amount',
                                  style: AppTypography.titleSmall.copyWith(color: AppColors.success),
                                  maxLines: 1,
                                  overflow: TextOverflow.ellipsis,
                                ),
                                const SizedBox(height: 4),
                                Container(
                                  padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 2),
                                  decoration: BoxDecoration(
                                    color: AppColors.success.withValues(alpha: 0.1),
                                    borderRadius: BorderRadius.circular(12),
                                  ),
                                  child: Text(
                                    item['status'] ?? 'PENDING',
                                    style: AppTypography.caption.copyWith(color: AppColors.success, fontWeight: FontWeight.bold),
                                    maxLines: 1,
                                    overflow: TextOverflow.ellipsis,
                                  ),
                                ),
                                const SizedBox(height: 6),
                                InkWell(
                                  onTap: () {
                                    final profile = ref.read(studentProfileProvider).valueOrNull;
                                    PaymentReceiptService.openOrDownloadReceipt(
                                      payment: Map<String, dynamic>.from(item),
                                      studentProfile: profile is Map<String, dynamic> ? profile : null,
                                    );
                                  },
                                  borderRadius: BorderRadius.circular(8),
                                  child: Padding(
                                    padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 4),
                                    child: Row(
                                      mainAxisSize: MainAxisSize.min,
                                      children: [
                                        const Icon(Icons.download_rounded, size: 14, color: AppColors.primary),
                                        const SizedBox(width: 4),
                                        Text(
                                          'Receipt',
                                          style: AppTypography.caption.copyWith(
                                            color: AppColors.primary,
                                            fontWeight: FontWeight.w600,
                                          ),
                                        ),
                                      ],
                                    ),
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
                error: (err, stack) => Text('Error loading payments: $err'),
              ),
            ],
          ),
        ),
      ),
    ),
  ),
);
}

  Widget _buildBreakdownCard({
    required String title,
    required String amount,
    required String status,
    required Color color,
    required IconData icon,
  }) {
    return CustomCard(
      padding: const EdgeInsets.all(AppSpacing.md),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              Icon(icon, color: color, size: 20),
              const SizedBox(width: 4),
              Flexible(
                child: Container(
                  padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 2),
                  decoration: BoxDecoration(
                    color: color.withValues(alpha: 0.1),
                    borderRadius: BorderRadius.circular(12),
                  ),
                  child: Text(
                    status,
                    style: AppTypography.caption.copyWith(color: color, fontWeight: FontWeight.bold, fontSize: 10),
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                  ),
                ),
              ),
            ],
          ),
          const SizedBox(height: AppSpacing.md),
          Text(title, style: AppTypography.caption.copyWith(color: AppColors.textSecondary), maxLines: 1, overflow: TextOverflow.ellipsis),
          const SizedBox(height: 2),
          Text(amount, style: AppTypography.titleMedium.copyWith(fontWeight: FontWeight.bold), maxLines: 1, overflow: TextOverflow.ellipsis),
        ],
      ),
    );
  }

  void _showUploadProofModal(BuildContext context) {
    showModalBottomSheet(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.white,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(24)),
      ),
      builder: (context) {
        return StatefulBuilder(
          builder: (context, setModalState) {
            final isProofSelected = _proofImage != null;
            return Center(
              child: ConstrainedBox(
                constraints: const BoxConstraints(maxWidth: AppSpacing.maxContentWidth),
                child: Padding(
                  padding: EdgeInsets.only(
                    bottom: MediaQuery.of(context).viewInsets.bottom + 24,
                    top: 24,
                    left: 24,
                    right: 24,
                  ),
                  child: Column(
                    mainAxisSize: MainAxisSize.min,
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text('Upload Payment Proof', style: AppTypography.titleLarge),
                      const SizedBox(height: 4),
                      Text(
                        'Attach screenshot of your GPay/PhonePe transfer & enter UTR number.',
                        style: AppTypography.bodySmall,
                      ),
                      const SizedBox(height: AppSpacing.lg),

                      CustomTextField(
                        label: 'Paid Amount (₹)',
                        hint: 'Enter exact amount paid (e.g. 8500 or 17000)',
                        prefixIcon: Icons.currency_rupee_rounded,
                        keyboardType: TextInputType.number,
                        controller: _amountController,
                      ),
                      const SizedBox(height: AppSpacing.md),

                      CustomTextField(
                        label: 'UPI Transaction Ref / UTR Number',
                        hint: '12-digit UTR reference code',
                        prefixIcon: Icons.tag_rounded,
                        controller: _utrController,
                      ),
                      const SizedBox(height: AppSpacing.md),

                      CustomCard(
                        onTap: () {
                          _pickImage(setModalState);
                        },
                        backgroundColor: isProofSelected ? AppColors.success.withValues(alpha: 0.05) : Colors.white,
                        border: Border.all(color: isProofSelected ? AppColors.success : AppColors.divider),
                        child: Row(
                          children: [
                            Icon(
                              isProofSelected ? Icons.check_circle_rounded : Icons.add_photo_alternate_rounded,
                              color: isProofSelected ? AppColors.success : AppColors.secondary,
                            ),
                            const SizedBox(width: AppSpacing.md),
                            Expanded(
                              child: Text(
                                isProofSelected ? 'File Attached: ${_proofImage!.name}' : 'Select Screenshot Image File',
                                style: AppTypography.bodyMedium,
                                maxLines: 1,
                                overflow: TextOverflow.ellipsis,
                              ),
                            ),
                          ],
                        ),
                      ),
                      const SizedBox(height: AppSpacing.xxl),

                      CustomButton(
                        text: 'Submit Proof to Manager',
                        icon: Icons.send_rounded,
                        isLoading: _isSubmitting,
                        onPressed: _submitProof,
                      ),
                    ],
                  ),
                ),
              ),
            );
          },
        );
      },
    );
  }
}
