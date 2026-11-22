import 'dart:async';
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:url_launcher/url_launcher.dart';
import '../../core/constants/app_colors.dart';
import '../../core/constants/app_spacing.dart';
import '../../core/constants/app_typography.dart';
import '../../core/widgets/custom_button.dart';
import '../../core/widgets/custom_card.dart';
import '../../core/widgets/custom_text_field.dart';
import '../../data/dummy/dummy_data.dart';
import '../home/data/student_repository.dart';

class SupportScreen extends ConsumerStatefulWidget {
  const SupportScreen({super.key});

  @override
  ConsumerState<SupportScreen> createState() => _SupportScreenState();
}

class _SupportScreenState extends ConsumerState<SupportScreen> {
  final _descController = TextEditingController();
  final _subjectController = TextEditingController();
  String _category = 'PLUMBING';
  bool _isSubmitting = false;
  Timer? _realtimeTimer;

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) {
      ref.invalidate(complaintHistoryProvider);
    });
    // Real-time polling every 12 seconds without user refresh or re-login
    _realtimeTimer = Timer.periodic(const Duration(seconds: 12), (_) {
      if (mounted) {
        ref.invalidate(complaintHistoryProvider);
      }
    });
  }

  @override
  void dispose() {
    _realtimeTimer?.cancel();
    _descController.dispose();
    _subjectController.dispose();
    super.dispose();
  }

  Future<void> _submitComplaint() async {
    final desc = _descController.text.trim();
    final sub = _subjectController.text.trim();
    if (desc.isEmpty || sub.isEmpty) {
      ScaffoldMessenger.of(context).showSnackBar(const SnackBar(content: Text('Please enter subject and description.')));
      return;
    }

    setState(() {
      _isSubmitting = true;
    });

    try {
      await ref.read(studentRepositoryProvider).createComplaint({
        'category': _category,
        'subject': sub,
        'description': desc,
      });

      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(const SnackBar(content: Text('Support ticket raised!')));
        _descController.clear();
        _subjectController.clear();
        ref.invalidate(complaintHistoryProvider);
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
    final faqs = DummyData.faqs;
    final historyAsync = ref.watch(complaintHistoryProvider);
    final profileAsync = ref.watch(studentProfileProvider);

    return Scaffold(
      backgroundColor: AppColors.background,
      appBar: AppBar(
        title: const Text('Resident Support & Help Desk'),
        elevation: 0,
        backgroundColor: Colors.white,
        foregroundColor: AppColors.primary,
        actions: [
          IconButton(
            icon: const Icon(Icons.refresh_rounded),
            tooltip: 'Refresh Tickets',
            onPressed: () => ref.invalidate(complaintHistoryProvider),
          ),
        ],
      ),
      body: SafeArea(
        child: RefreshIndicator(
          onRefresh: () async {
            ref.invalidate(complaintHistoryProvider);
            await ref.read(complaintHistoryProvider.future);
          },
          child: SingleChildScrollView(
            physics: const AlwaysScrollableScrollPhysics(),
            padding: AppSpacing.responsivePagePadding(context),
            child: Center(
              child: ConstrainedBox(
                constraints: const BoxConstraints(maxWidth: AppSpacing.maxContentWidth),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                  // Contact Branch Manager Actions
                  Text('Direct Manager Contact', style: AppTypography.titleLarge),
                  const SizedBox(height: AppSpacing.md),
                  Row(
                    children: [
                      Expanded(
                        child: CustomCard(
                          padding: AppSpacing.responsiveCardPadding(context),
                          onTap: () async {
                            final phone = profileAsync.value?.branchManagerPhone ?? '';
                            final digits = phone.replaceAll(RegExp(r'[^0-9+]'), '');
                            if (digits.isEmpty) {
                              ScaffoldMessenger.of(context).showSnackBar(
                                const SnackBar(content: Text('Branch manager phone number is unavailable.')),
                              );
                              return;
                            }
                            final uri = Uri(scheme: 'tel', path: digits);
                            if (await canLaunchUrl(uri)) {
                              await launchUrl(uri);
                            } else if (context.mounted) {
                              ScaffoldMessenger.of(context).showSnackBar(
                                SnackBar(content: Text('Call branch manager at $digits')),
                              );
                            }
                          },
                          backgroundColor: AppColors.success.withValues(alpha: 0.08),
                          border: Border.all(color: AppColors.success.withValues(alpha: 0.3)),
                          child: Column(
                            children: [
                              Container(
                                padding: const EdgeInsets.all(12),
                                decoration: BoxDecoration(
                                  color: AppColors.success.withValues(alpha: 0.2),
                                  shape: BoxShape.circle,
                                ),
                                child: const Icon(Icons.phone_rounded, color: AppColors.success, size: 24),
                              ),
                              const SizedBox(height: AppSpacing.md),
                              Text('Call Manager', style: AppTypography.titleSmall, maxLines: 1, overflow: TextOverflow.ellipsis),
                              const SizedBox(height: 2),
                              Text('Dial Support', style: AppTypography.caption, maxLines: 1, overflow: TextOverflow.ellipsis),
                            ],
                          ),
                        ),
                      ),
                      const SizedBox(width: AppSpacing.md),
                      Expanded(
                        child: CustomCard(
                          padding: AppSpacing.responsiveCardPadding(context),
                          onTap: () async {
                            final rawPhone = profileAsync.value?.branchManagerPhone ?? '';
                            final digitsOnly = rawPhone.replaceAll(RegExp(r'\D'), '');
                            if (digitsOnly.isEmpty) {
                              ScaffoldMessenger.of(context).showSnackBar(
                                const SnackBar(content: Text('Branch WhatsApp number is unavailable.')),
                              );
                              return;
                            }
                            final waPhone = digitsOnly.length == 10 ? '91$digitsOnly' : digitsOnly;
                            final uri = Uri.parse('https://wa.me/$waPhone?text=${Uri.encodeComponent('Hello, I need assistance regarding my Rudra PG stay.')}');
                            if (await canLaunchUrl(uri)) {
                              await launchUrl(uri, mode: LaunchMode.externalApplication);
                            } else if (context.mounted) {
                              ScaffoldMessenger.of(context).showSnackBar(
                                SnackBar(content: Text('Contact branch manager on WhatsApp: +$waPhone')),
                              );
                            }
                          },
                          backgroundColor: AppColors.secondary.withValues(alpha: 0.08),
                          border: Border.all(color: AppColors.secondary.withValues(alpha: 0.3)),
                          child: Column(
                            children: [
                              Container(
                                padding: const EdgeInsets.all(12),
                                decoration: BoxDecoration(
                                  color: AppColors.secondary.withValues(alpha: 0.2),
                                  shape: BoxShape.circle,
                                ),
                                child: const Icon(Icons.chat_rounded, color: AppColors.secondary, size: 24),
                              ),
                              const SizedBox(height: AppSpacing.md),
                              Text('WhatsApp Support', style: AppTypography.titleSmall, maxLines: 1, overflow: TextOverflow.ellipsis),
                              const SizedBox(height: 2),
                              Text('Quick Chat', style: AppTypography.caption, maxLines: 1, overflow: TextOverflow.ellipsis),
                            ],
                          ),
                        ),
                      ),
                    ],
                  ),
                  const SizedBox(height: AppSpacing.xxl),

                  // Raise Maintenance Complaint Ticket
                  Text('Raise Maintenance Request', style: AppTypography.titleLarge),
                  const SizedBox(height: AppSpacing.md),
                  CustomCard(
                    padding: AppSpacing.responsiveCardPadding(context),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text('Select Category', style: AppTypography.caption.copyWith(color: AppColors.textSecondary)),
                        const SizedBox(height: 6),
                        DropdownButtonFormField<String>(
                          initialValue: 'PLUMBING',
                          decoration: InputDecoration(
                            contentPadding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
                            border: OutlineInputBorder(borderRadius: BorderRadius.circular(12)),
                          ),
                          items: const [
                            DropdownMenuItem(value: 'PLUMBING', child: Text('Plumbing & Geyser')),
                            DropdownMenuItem(value: 'ELECTRICAL', child: Text('Electrical & Lights')),
                            DropdownMenuItem(value: 'WIFI', child: Text('Wi-Fi & Internet')),
                            DropdownMenuItem(value: 'CLEANING', child: Text('Room Housekeeping')),
                          ],
                          onChanged: (val) {
                            setState(() {
                              _category = val ?? 'PLUMBING';
                            });
                          },
                        ),
                        const SizedBox(height: AppSpacing.md),
                        CustomTextField(
                          label: 'Subject',
                          hint: 'Short summary of issue',
                          controller: _subjectController,
                        ),
                        const SizedBox(height: AppSpacing.md),
                        CustomTextField(
                          label: 'Complaint Description',
                          hint: 'Describe issue in detail...',
                          maxLines: 3,
                          controller: _descController,
                        ),
                        const SizedBox(height: AppSpacing.lg),
                        CustomButton(
                          text: 'Submit Ticket to Manager',
                          icon: Icons.assignment_turned_in_rounded,
                          isLoading: _isSubmitting,
                          onPressed: _submitComplaint,
                        ),
                      ],
                    ),
                  ),
                  const SizedBox(height: AppSpacing.xxl),

                  // Complaint History
                  Text('My Tickets', style: AppTypography.titleLarge),
                  const SizedBox(height: AppSpacing.md),
                  historyAsync.when(
                    skipLoadingOnRefresh: true,
                    data: (history) {
                      if (history.isEmpty) {
                        return const Text('No tickets raised.');
                      }
                      return ListView.separated(
                        shrinkWrap: true,
                        physics: const NeverScrollableScrollPhysics(),
                        itemCount: history.length,
                        separatorBuilder: (context, index) => const SizedBox(height: AppSpacing.md),
                        itemBuilder: (context, index) {
                          final item = history[index];
                          final String rawStatus = (item['status_label'] ?? item['status'] ?? 'PENDING').toString().toUpperCase().trim();
                          final bool isResolved = rawStatus == 'RESOLVED' || rawStatus == 'SOLVED' || rawStatus == 'APPROVED' || rawStatus == 'CONFIRMED' || rawStatus == 'CLOSED' || item['is_resolved'] == true;
                          final bool isInProgress = rawStatus == 'IN_PROGRESS' || rawStatus == 'INPROGRESS' || rawStatus == 'IN PROGRESS';
                          final bool isOpen = rawStatus == 'OPEN';
                          
                          Color statusBgColor;
                          Color statusTextColor;
                          String statusLabel;

                          if (isResolved) {
                            statusBgColor = AppColors.success.withValues(alpha: 0.1);
                            statusTextColor = AppColors.success;
                            statusLabel = 'APPROVED & SOLVED';
                          } else if (isInProgress) {
                            statusBgColor = AppColors.info.withValues(alpha: 0.1);
                            statusTextColor = AppColors.info;
                            statusLabel = 'IN PROGRESS';
                          } else if (isOpen) {
                            statusBgColor = const Color(0xFF0284C7).withValues(alpha: 0.1);
                            statusTextColor = const Color(0xFF0284C7);
                            statusLabel = 'OPEN';
                          } else {
                            statusBgColor = AppColors.warning.withValues(alpha: 0.1);
                            statusTextColor = AppColors.warning;
                            statusLabel = 'PENDING';
                          }

                          return CustomCard(
                            padding: AppSpacing.responsiveCardPadding(context),
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                Row(
                                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                                  children: [
                                    Expanded(
                                      child: Text(
                                        '${item['ticket_number']} • ${item['category']}',
                                        style: AppTypography.titleSmall,
                                        maxLines: 1,
                                        overflow: TextOverflow.ellipsis,
                                      ),
                                    ),
                                    const SizedBox(width: AppSpacing.sm),
                                    Container(
                                      padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 2),
                                      decoration: BoxDecoration(
                                        color: statusBgColor,
                                        borderRadius: BorderRadius.circular(12),
                                      ),
                                      child: Text(
                                        statusLabel,
                                        style: AppTypography.caption.copyWith(color: statusTextColor, fontWeight: FontWeight.bold),
                                      ),
                                    ),
                                  ],
                                ),
                                const SizedBox(height: 8),
                                Text(item['subject'] ?? '', style: AppTypography.bodySmall.copyWith(fontWeight: FontWeight.bold)),
                                const SizedBox(height: 4),
                                Text(item['description'] ?? '', style: AppTypography.bodySmall.copyWith(color: AppColors.textSecondary)),
                                if (item['resolution_remarks'] != null && (item['resolution_remarks'] as String).trim().isNotEmpty) ...[
                                  const SizedBox(height: 8),
                                  Container(
                                    width: double.infinity,
                                    padding: const EdgeInsets.all(10),
                                    decoration: BoxDecoration(
                                      color: isResolved 
                                          ? AppColors.success.withValues(alpha: 0.05)
                                          : AppColors.info.withValues(alpha: 0.05),
                                      borderRadius: BorderRadius.circular(8),
                                      border: Border.all(
                                        color: isResolved 
                                            ? AppColors.success.withValues(alpha: 0.15)
                                            : AppColors.info.withValues(alpha: 0.15),
                                      ),
                                    ),
                                    child: Column(
                                      crossAxisAlignment: CrossAxisAlignment.start,
                                      children: [
                                        Text(
                                          isResolved ? 'Resolution Result / Remarks:' : 'Admin Update:',
                                          style: AppTypography.caption.copyWith(
                                            color: isResolved ? AppColors.success : AppColors.info,
                                            fontWeight: FontWeight.bold,
                                          ),
                                        ),
                                        const SizedBox(height: 2),
                                        Text(
                                          item['resolution_remarks'] ?? '',
                                          style: AppTypography.bodySmall.copyWith(
                                            color: AppColors.textPrimary,
                                          ),
                                        ),
                                      ],
                                    ),
                                  ),
                                ],
                              ],
                            ),
                          );
                        },
                      );
                    },
                    loading: () => const Center(child: CircularProgressIndicator()),
                    error: (err, stack) => Text('Error loading tickets: $err'),
                  ),
                  const SizedBox(height: AppSpacing.xxl),

                  // Frequently Asked Questions
                  Text('Resident FAQs', style: AppTypography.titleLarge),
                  const SizedBox(height: AppSpacing.md),
                  ListView.separated(
                    shrinkWrap: true,
                    physics: const NeverScrollableScrollPhysics(),
                    itemCount: faqs.length,
                    separatorBuilder: (context, index) => const SizedBox(height: AppSpacing.md),
                    itemBuilder: (context, index) {
                      final faq = faqs[index];
                      return CustomCard(
                        padding: AppSpacing.responsiveCardPadding(context),
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Row(
                              children: [
                                const Icon(Icons.help_outline_rounded, size: 20, color: AppColors.secondary),
                                const SizedBox(width: 8),
                                Expanded(child: Text(faq['question']!, style: AppTypography.titleSmall)),
                              ],
                            ),
                            const SizedBox(height: 8),
                            Text(faq['answer']!, style: AppTypography.bodySmall.copyWith(color: AppColors.textSecondary, height: 1.5)),
                          ],
                        ),
                      );
                    },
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
