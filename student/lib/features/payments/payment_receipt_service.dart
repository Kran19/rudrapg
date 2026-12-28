import 'dart:typed_data';
import 'package:pdf/pdf.dart';
import 'package:pdf/widgets.dart' as pw;
import 'package:printing/printing.dart';

class PaymentReceiptService {
  static Future<void> openOrDownloadReceipt({
    required Map<String, dynamic> payment,
    Map<String, dynamic>? studentProfile,
  }) async {
    final pdfBytes = await _buildReceiptPdf(
      payment: payment,
      studentProfile: studentProfile,
    );

    final receiptId = payment['id']?.toString() ??
        payment['tx_reference']?.toString() ??
        DateTime.now().millisecondsSinceEpoch.toString();

    await Printing.layoutPdf(
      onLayout: (_) async => pdfBytes,
      name: 'RudraPG_Receipt_$receiptId.pdf',
    );
  }

  static Future<Uint8List> _buildReceiptPdf({
    required Map<String, dynamic> payment,
    Map<String, dynamic>? studentProfile,
  }) async {
    final doc = pw.Document();

    final amount =
        (double.tryParse(payment['amount']?.toString() ?? '0') ?? 0).toInt();
    final receiptNo = payment['id']?.toString() ?? 'N/A';
    final paymentType = (payment['payment_type'] ?? 'PAYMENT').toString();
    final paymentMode = (payment['payment_mode'] ?? 'UPI').toString();
    final txRef = (payment['tx_reference'] ?? 'N/A').toString();
    final paymentDate = (payment['payment_date'] ?? 'N/A').toString();
    final status = (payment['status'] ?? 'PENDING').toString().toUpperCase();

    final studentName =
        (studentProfile?['full_name'] ?? 'Resident').toString();
    final regCode = (studentProfile?['reg_code'] ?? '').toString();
    final branchName = (studentProfile?['branch']?['name'] ??
            studentProfile?['branch_name'] ??
            'Rudra Group PG')
        .toString();
    final roomNo = (studentProfile?['room']?['room_number'] ??
            studentProfile?['room_number'] ??
            '')
        .toString();
    final bedNo = (studentProfile?['bed']?['bed_number'] ??
            studentProfile?['bed_number'] ??
            '')
        .toString();

    final isVerified = status == 'VERIFIED' || status == 'APPROVED' || status == 'PAID';
    final statusColor = isVerified ? PdfColors.green700 : PdfColors.orange700;

    doc.addPage(
      pw.Page(
        pageFormat: PdfPageFormat.a4,
        margin: const pw.EdgeInsets.all(32),
        build: (context) {
          return pw.Column(
            crossAxisAlignment: pw.CrossAxisAlignment.start,
            children: [
              // Header
              pw.Container(
                width: double.infinity,
                padding: const pw.EdgeInsets.all(20),
                decoration: pw.BoxDecoration(
                  color: PdfColors.indigo900,
                  borderRadius: pw.BorderRadius.circular(8),
                ),
                child: pw.Row(
                  mainAxisAlignment: pw.MainAxisAlignment.spaceBetween,
                  crossAxisAlignment: pw.CrossAxisAlignment.start,
                  children: [
                    pw.Column(
                      crossAxisAlignment: pw.CrossAxisAlignment.start,
                      children: [
                        pw.Text(
                          'RUDRA GROUP PG',
                          style: pw.TextStyle(
                            color: PdfColors.white,
                            fontSize: 20,
                            fontWeight: pw.FontWeight.bold,
                          ),
                        ),
                        pw.SizedBox(height: 4),
                        pw.Text(
                          branchName,
                          style: const pw.TextStyle(
                            color: PdfColors.indigo100,
                            fontSize: 12,
                          ),
                        ),
                      ],
                    ),
                    pw.Column(
                      crossAxisAlignment: pw.CrossAxisAlignment.end,
                      children: [
                        pw.Text(
                          'PAYMENT RECEIPT',
                          style: pw.TextStyle(
                            color: PdfColors.white,
                            fontSize: 14,
                            fontWeight: pw.FontWeight.bold,
                          ),
                        ),
                        pw.SizedBox(height: 4),
                        pw.Text(
                          'Receipt #$receiptNo',
                          style: const pw.TextStyle(
                            color: PdfColors.indigo100,
                            fontSize: 11,
                          ),
                        ),
                      ],
                    ),
                  ],
                ),
              ),
              pw.SizedBox(height: 20),

              // Status & Date row
              pw.Row(
                mainAxisAlignment: pw.MainAxisAlignment.spaceBetween,
                children: [
                  pw.Text(
                    'Date: $paymentDate',
                    style: const pw.TextStyle(fontSize: 11, color: PdfColors.grey700),
                  ),
                  pw.Container(
                    padding: const pw.EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                    decoration: pw.BoxDecoration(
                      border: pw.Border.all(color: statusColor),
                      borderRadius: pw.BorderRadius.circular(12),
                    ),
                    child: pw.Text(
                      status,
                      style: pw.TextStyle(
                        color: statusColor,
                        fontSize: 10,
                        fontWeight: pw.FontWeight.bold,
                      ),
                    ),
                  ),
                ],
              ),
              pw.SizedBox(height: 20),

              // Resident Info
              pw.Text(
                'RESIDENT DETAILS',
                style: pw.TextStyle(
                  fontSize: 11,
                  fontWeight: pw.FontWeight.bold,
                  color: PdfColors.grey700,
                ),
              ),
              pw.SizedBox(height: 8),
              pw.Container(
                width: double.infinity,
                padding: const pw.EdgeInsets.all(14),
                decoration: pw.BoxDecoration(
                  color: PdfColors.grey100,
                  borderRadius: pw.BorderRadius.circular(6),
                ),
                child: pw.Column(
                  crossAxisAlignment: pw.CrossAxisAlignment.start,
                  children: [
                    _infoRow('Name', studentName),
                    if (regCode.isNotEmpty) _infoRow('Registration ID', regCode),
                    if (roomNo.isNotEmpty || bedNo.isNotEmpty)
                      _infoRow(
                        'Room / Bed',
                        [
                          if (roomNo.isNotEmpty) 'Room $roomNo',
                          if (bedNo.isNotEmpty) 'Bed $bedNo',
                        ].join(' • '),
                      ),
                  ],
                ),
              ),
              pw.SizedBox(height: 24),

              // Payment Breakdown Table
              pw.Text(
                'PAYMENT DETAILS',
                style: pw.TextStyle(
                  fontSize: 11,
                  fontWeight: pw.FontWeight.bold,
                  color: PdfColors.grey700,
                ),
              ),
              pw.SizedBox(height: 8),
              pw.Table(
                border: pw.TableBorder.all(color: PdfColors.grey300),
                children: [
                  pw.TableRow(
                    decoration: const pw.BoxDecoration(color: PdfColors.grey200),
                    children: [
                      _tableCell('Description', isHeader: true),
                      _tableCell('Details', isHeader: true),
                    ],
                  ),
                  pw.TableRow(
                    children: [
                      _tableCell('Payment Type'),
                      _tableCell(paymentType),
                    ],
                  ),
                  pw.TableRow(
                    children: [
                      _tableCell('Payment Mode'),
                      _tableCell(paymentMode),
                    ],
                  ),
                  pw.TableRow(
                    children: [
                      _tableCell('UTR / Reference'),
                      _tableCell(txRef),
                    ],
                  ),
                  pw.TableRow(
                    decoration: const pw.BoxDecoration(color: PdfColors.indigo50),
                    children: [
                      _tableCell('Amount Paid', isHeader: true),
                      _tableCell('Rs. $amount', isHeader: true),
                    ],
                  ),
                ],
              ),
              pw.Spacer(),
              pw.Divider(color: PdfColors.grey300),
              pw.SizedBox(height: 8),
              pw.Text(
                'This is a system-generated payment receipt from Rudra Group PG.',
                style: const pw.TextStyle(fontSize: 10, color: PdfColors.grey600),
              ),
            ],
          );
        },
      ),
    );

    return doc.save();
  }

  static pw.Widget _infoRow(String label, String value) {
    return pw.Padding(
      padding: const pw.EdgeInsets.only(bottom: 4),
      child: pw.Row(
        children: [
          pw.SizedBox(
            width: 120,
            child: pw.Text(
              '$label:',
              style: pw.TextStyle(fontSize: 11, fontWeight: pw.FontWeight.bold),
            ),
          ),
          pw.Expanded(
            child: pw.Text(value, style: const pw.TextStyle(fontSize: 11)),
          ),
        ],
      ),
    );
  }

  static pw.Widget _tableCell(String text, {bool isHeader = false}) {
    return pw.Padding(
      padding: const pw.EdgeInsets.all(10),
      child: pw.Text(
        text,
        style: pw.TextStyle(
          fontSize: 11,
          fontWeight: isHeader ? pw.FontWeight.bold : pw.FontWeight.normal,
        ),
      ),
    );
  }
}
