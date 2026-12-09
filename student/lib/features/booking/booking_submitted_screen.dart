import 'package:flutter/material.dart';
import '../registration_submitted/registration_submitted_screen.dart';

class BookingSubmittedScreen extends StatelessWidget {
  final String appReference;
  final String? branchName;
  final String? branchCode;

  const BookingSubmittedScreen({
    super.key,
    this.appReference = 'REG-2026-0001',
    this.branchName,
    this.branchCode,
  });

  @override
  Widget build(BuildContext context) {
    return RegistrationSubmittedScreen(
      appReference: appReference,
      branchName: branchName,
      branchCode: branchCode,
    );
  }
}
