import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:package_info_plus/package_info_plus.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:url_launcher/url_launcher.dart';
import '../../core/constants/app_colors.dart';
import '../../core/constants/app_spacing.dart';
import '../../core/constants/app_typography.dart';
import '../../core/widgets/custom_card.dart';
import '../profile/widgets/change_password_dialog.dart';
import '../home/data/student_repository.dart';
import '../login/login_screen.dart';
import '../auth/presentation/auth_notifier.dart';
import '../support/support_screen.dart';

class SettingsScreen extends ConsumerWidget {
  const SettingsScreen({super.key});

  Future<void> _openExternalUrl(BuildContext context, String url) async {
    final uri = Uri.parse(url);
    if (await canLaunchUrl(uri)) {
      await launchUrl(uri, mode: LaunchMode.externalApplication);
    } else if (context.mounted) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text('Visit $url in your browser')),
      );
    }
  }

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    return Scaffold(
      backgroundColor: AppColors.background,
      appBar: AppBar(
        title: const Text('App Settings & Policies'),
        elevation: 0,
        backgroundColor: Colors.white,
        foregroundColor: AppColors.primary,
      ),
      body: SafeArea(
        child: SingleChildScrollView(
          padding: const EdgeInsets.all(AppSpacing.lg),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text('Legal & App Information', style: AppTypography.titleLarge),
              const SizedBox(height: AppSpacing.md),
              CustomCard(
                child: Column(
                  children: [
                    _buildSettingsTile(
                      icon: Icons.shield_outlined,
                      title: 'Privacy Policy',
                      subtitle: 'How Emperor Smart Solutions protects your data',
                      onTap: () {
                        _showPolicyDialog(
                          context,
                          'Privacy Policy',
                          'Rudra PG Privacy Policy (Operated by Emperor Smart Solutions)\n\n'
                          '1. Information We Collect:\n'
                          'We collect personal identification details (Full Name, Mobile Number, Email, Aadhaar, PAN / Election Card / Driving License) and KYC document images strictly for resident verification, statutory police tenant compliance, and hostel stay operations.\n\n'
                          '2. Camera Permission Usage:\n'
                          'Camera access is used only in the foreground when you scan a Branch Reception QR code, capture an electricity sub-meter photo, or photograph KYC/payment proof documents.\n\n'
                          '3. Data Storage & Security:\n'
                          'All traffic is encrypted via HTTPS/TLS. Passwords are hashed and KYC documents are stored in private, role-restricted storage.\n\n'
                          '4. Account Deletion & Contact:\n'
                          'Delete your account anytime inside Settings or at https://rudrapg.emperorsmartsolutions.com/delete-account, or email emperorsmartsolutions@gmail.com.',
                          webUrl: 'https://rudrapg.emperorsmartsolutions.com/privacy-policy',
                        );
                      },
                    ),
                    const Divider(height: 20),
                    _buildSettingsTile(
                      icon: Icons.description_outlined,
                      title: 'Terms & Conditions of Stay',
                      subtitle: 'PG stay rules, notice period & deposit policy',
                      onTap: () {
                        _showPolicyDialog(
                          context,
                          'Terms & Conditions of Stay',
                          'Rudra Group PG Terms of Stay\n\n'
                          '1. Rent & Dues:\nMonthly rent is due on or before the 5th of every month via UPI, bank transfer, or verified branch desk receipt.\n\n'
                          '2. Security Deposit:\nRefundable upon checkout following room inspection, electricity dues clearance, and notice period completion.\n\n'
                          '3. Notice Period:\nA mandatory 30-day prior notice must be given before vacating your PG room.\n\n'
                          '4. Code of Conduct:\nResidents must follow branch curfew, cleanliness, and applicable Indian law.',
                          webUrl: 'https://rudrapg.emperorsmartsolutions.com/terms',
                        );
                      },
                    ),
                    const Divider(height: 20),
                    FutureBuilder<PackageInfo>(
                      future: PackageInfo.fromPlatform(),
                      builder: (context, snapshot) {
                        final versionLabel = snapshot.hasData
                            ? 'v${snapshot.data!.version} (Build ${snapshot.data!.buildNumber}) • Emperor Smart Solutions'
                            : 'Rudra PG Resident Companion • Emperor Smart Solutions';
                        return _buildSettingsTile(
                          icon: Icons.info_outline_rounded,
                          title: 'About Rudra PG',
                          subtitle: versionLabel,
                          onTap: () {
                            ScaffoldMessenger.of(context).showSnackBar(
                              SnackBar(content: Text('Rudra PG $versionLabel')),
                            );
                          },
                        );
                      },
                    ),
                    const Divider(height: 20),
                    _buildSettingsTile(
                      icon: Icons.help_outline_rounded,
                      title: 'Help Desk & Support',
                      subtitle: 'Contact branch manager & raise maintenance tickets',
                      onTap: () {
                        Navigator.of(context).push(
                          MaterialPageRoute(builder: (context) => const SupportScreen()),
                        );
                      },
                    ),
                    const Divider(height: 20),
                    _buildSettingsTile(
                      icon: Icons.lock_reset_rounded,
                      title: 'Change Password',
                      subtitle: 'Update your resident account login password',
                      onTap: () => ChangePasswordDialog.show(context),
                    ),
                    const Divider(height: 20),
                    _buildSettingsTile(
                      icon: Icons.delete_forever_rounded,
                      title: 'Delete Resident Account',
                      subtitle: 'Request account removal & data deletion',
                      onTap: () => _confirmAccountDeletion(context, ref),
                    ),
                  ],
                ),
              ),
              const SizedBox(height: AppSpacing.xxl),

              // Logout Action Button
              CustomCard(
                onTap: () async {
                  await ref.read(authNotifierProvider.notifier).logout();
                  if (context.mounted) {
                    Navigator.of(context).pushAndRemoveUntil(
                      MaterialPageRoute(builder: (context) => const LoginScreen()),
                      (route) => false,
                    );
                  }
                },
                backgroundColor: AppColors.error.withValues(alpha: 0.05),
                border: Border.all(color: AppColors.error.withValues(alpha: 0.3)),
                child: Row(
                  mainAxisAlignment: MainAxisAlignment.center,
                  children: [
                    const Icon(Icons.logout_rounded, color: AppColors.error, size: 20),
                    const SizedBox(width: AppSpacing.sm),
                    Flexible(
                      child: Text(
                        'Sign Out',
                        style: AppTypography.titleSmall.copyWith(color: AppColors.error, fontWeight: FontWeight.bold),
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                      ),
                    ),
                  ],
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }

  void _showPolicyDialog(BuildContext context, String title, String content, {String? webUrl}) {
    showDialog(
      context: context,
      builder: (dialogCtx) => AlertDialog(
        title: Text(title, style: AppTypography.titleLarge),
        content: SingleChildScrollView(
          child: Text(content, style: AppTypography.bodyMedium),
        ),
        actions: [
          if (webUrl != null)
            TextButton(
              onPressed: () {
                Navigator.of(dialogCtx).pop();
                _openExternalUrl(context, webUrl);
              },
              child: const Text('Open Full Page'),
            ),
          TextButton(
            onPressed: () => Navigator.of(dialogCtx).pop(),
            child: const Text('Close'),
          ),
        ],
      ),
    );
  }

  void _confirmAccountDeletion(BuildContext context, WidgetRef ref) {
    showDialog(
      context: context,
      builder: (dialogCtx) => AlertDialog(
        title: const Row(
          children: [
            Icon(Icons.warning_amber_rounded, color: AppColors.error),
            SizedBox(width: 8),
            Expanded(
              child: Text('Delete Account?'),
            ),
          ],
        ),
        content: const Text(
          'Requesting account deletion will revoke your app access and initiate resident data removal within 7 business days. Active stay contracts, pending dues, and deposit settlements will be audited by branch administration.\n\nAre you sure you want to proceed?',
          style: TextStyle(fontSize: 14),
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.of(dialogCtx).pop(),
            child: const Text('Cancel'),
          ),
          ElevatedButton(
            style: ElevatedButton.styleFrom(backgroundColor: AppColors.error),
            onPressed: () async {
              Navigator.of(dialogCtx).pop();
              try {
                await ref.read(studentRepositoryProvider).deleteAccount();
                final prefs = await SharedPreferences.getInstance();
                await prefs.remove('auth_token');
                await prefs.remove('user_role');
                if (context.mounted) {
                  ScaffoldMessenger.of(context).showSnackBar(
                    const SnackBar(
                      content: Text('Account deletion processed. You have been signed out.'),
                      backgroundColor: AppColors.error,
                    ),
                  );
                  Navigator.of(context).pushAndRemoveUntil(
                    MaterialPageRoute(builder: (context) => const LoginScreen()),
                    (route) => false,
                  );
                }
              } catch (e) {
                if (context.mounted) {
                  ScaffoldMessenger.of(context).showSnackBar(
                    SnackBar(
                      content: Text('Could not complete deletion request: ${e.toString().replaceFirst('Exception: ', '')}'),
                      backgroundColor: AppColors.error,
                    ),
                  );
                }
              }
            },
            child: const Text('Delete Account', style: TextStyle(color: Colors.white)),
          ),
        ],
      ),
    );
  }

  Widget _buildSettingsTile({
    required IconData icon,
    required String title,
    required String subtitle,
    required VoidCallback onTap,
  }) {
    return InkWell(
      onTap: onTap,
      borderRadius: BorderRadius.circular(8),
      child: Padding(
        padding: const EdgeInsets.symmetric(vertical: 4),
        child: Row(
          children: [
            Container(
              padding: const EdgeInsets.all(10),
              decoration: BoxDecoration(
                color: AppColors.secondary.withValues(alpha: 0.12),
                shape: BoxShape.circle,
              ),
              child: Icon(icon, color: AppColors.secondary, size: 20),
            ),
            const SizedBox(width: AppSpacing.md),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(title, style: AppTypography.titleSmall),
                  const SizedBox(height: 2),
                  Text(subtitle, style: AppTypography.caption),
                ],
              ),
            ),
            const Icon(Icons.arrow_forward_ios_rounded, size: 14, color: AppColors.textSecondary),
          ],
        ),
      ),
    );
  }
}
