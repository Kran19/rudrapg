<?php

use App\Http\Controllers\Auth\WebAuthController;
use App\Http\Controllers\SubAdminController;
use App\Http\Controllers\SuperAdminController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

// Default Root Redirect
Route::get('/', [WebAuthController::class, 'showLoginForm'])->name('root');
Route::redirect('/admin', '/login');
Route::redirect('/admin/login', '/login');
Route::redirect('/adminlaravel', '/login');
Route::redirect('/super-admin', '/login');
Route::redirect('/sub-admin', '/login');

// Authentication Web Routes
Route::get('/login', [WebAuthController::class, 'showLoginForm'])->name('login');
Route::post('/login', [WebAuthController::class, 'login'])->middleware('throttle:web-login')->name('login.post');
Route::post('/logout', [WebAuthController::class, 'logout'])->name('logout');

// Uncached Direct Mobile APK Download Route
Route::get('/download-app', [WebAuthController::class, 'downloadApp'])->name('download_app');

// Authenticated Account & Security Routes (Both Super Admin and Sub Admin)
Route::middleware(['auth', 'role:SUPER_ADMIN,SUB_ADMIN'])->group(function () {
    Route::post('/account/change-password', [WebAuthController::class, 'changePassword'])->middleware('throttle:10,1')->name('account.change_password');
});

// Public Legal Routes (App Store & Google Play Store Compliance)
Route::view('/privacy-policy', 'privacy_policy')->name('privacy_policy');
Route::view('/terms', 'terms')->name('terms');
Route::view('/delete-account', 'delete_account')->name('delete_account');
Route::post('/delete-account', [WebAuthController::class, 'submitDeleteAccountRequest'])
    ->middleware('throttle:5,10')
    ->name('delete_account.submit');

// Super Admin Protected Routes
Route::middleware(['auth', 'role:SUPER_ADMIN'])->prefix('super-admin')->name('super_admin.')->group(function () {
    Route::get('/dashboard', [SuperAdminController::class, 'dashboard'])->name('dashboard');
    Route::get('/sidebar-counts', [SuperAdminController::class, 'getSidebarCounts'])->name('sidebar_counts');
    
    Route::get('/branches', [SuperAdminController::class, 'branches'])->name('branches');
    Route::post('/branches', [SuperAdminController::class, 'storeBranch'])->name('branches.store');
    Route::post('/branches/{id}/update', [SuperAdminController::class, 'updateBranch'])->name('branches.update');
    Route::post('/branches/{id}/toggle-status', [SuperAdminController::class, 'toggleBranchStatus'])->name('branches.toggle_status');
    Route::delete('/branches/{id}', [SuperAdminController::class, 'destroyBranch'])->name('branches.destroy');
    
    Route::get('/sub-admins', [SuperAdminController::class, 'subAdmins'])->name('sub_admins');
    Route::post('/sub-admins', [SuperAdminController::class, 'storeSubAdmin'])->name('sub_admins.store');
    Route::post('/sub-admins/{id}/update', [SuperAdminController::class, 'updateSubAdmin'])->name('sub_admins.update');
    Route::post('/sub-admins/{id}/toggle-status', [SuperAdminController::class, 'toggleSubAdminStatus'])->name('sub_admins.toggle_status');
    Route::delete('/sub-admins/{id}', [SuperAdminController::class, 'destroySubAdmin'])->name('sub_admins.destroy');
    
    Route::get('/rooms-master', [SuperAdminController::class, 'roomsMaster'])->name('rooms_master');
    Route::post('/rooms-master', [SuperAdminController::class, 'storeRoom'])->name('rooms_master.store');
    Route::post('/rooms-master/{id}/update', [SuperAdminController::class, 'updateRoom'])->name('rooms_master.update');
    Route::delete('/rooms-master/{id}', [SuperAdminController::class, 'destroyRoom'])->name('rooms_master.destroy');
    Route::post('/rooms-master/bulk-delete', [SuperAdminController::class, 'bulkDestroyRooms'])->name('rooms_master.bulk_destroy');
    
    Route::get('/students', [SuperAdminController::class, 'students'])->name('students');
    Route::post('/students/store', [SuperAdminController::class, 'storeStudent'])->name('students.store');
    Route::post('/students/{id}/update', [SuperAdminController::class, 'updateStudent'])->name('students.update');
    Route::delete('/students/{id}', [SuperAdminController::class, 'destroyStudent'])->name('students.destroy');
    Route::post('/students/{id}/vacate', [SuperAdminController::class, 'vacateStudent'])->name('students.vacate');
    Route::get('/left-residents', [SuperAdminController::class, 'leftResidents'])->name('left_residents');
    Route::post('/left-residents/{id}/update', [SuperAdminController::class, 'updateLeftResident'])->name('left_residents.update');
    Route::post('/left-residents/{id}/settlement', [SuperAdminController::class, 'updateExitSettlement'])->name('left_residents.settlement');
    Route::post('/left-residents/{id}/reinstate', [SuperAdminController::class, 'reinstateStudent'])->name('left_residents.reinstate');
    
    Route::get('/finance', [SuperAdminController::class, 'finance'])->name('finance');
    Route::post('/finance/{id}/update', [SuperAdminController::class, 'updateTransaction'])->name('finance.update');
    Route::post('/finance/{id}/toggle-status', [SuperAdminController::class, 'toggleTransactionStatus'])->name('finance.toggle_status');
    Route::delete('/finance/{id}', [SuperAdminController::class, 'destroyTransaction'])->name('finance.destroy');
    
    Route::get('/settings', [SuperAdminController::class, 'settings'])->name('settings');
    Route::get('/sessions', [SuperAdminController::class, 'sessions'])->name('sessions');
    Route::get('/sessions/data', [SuperAdminController::class, 'sessionsData'])->name('sessions.data');
    Route::post('/sessions/kill', [SuperAdminController::class, 'killSession'])->name('sessions.kill');
    Route::post('/sessions/users/{id}/logout-all', [SuperAdminController::class, 'logoutUserSessions'])->name('sessions.logout_user');
    Route::get('/password-requests', [SuperAdminController::class, 'passwordRequests'])->name('password_requests');
    Route::post('/password-requests/{id}/reset', [SuperAdminController::class, 'resetPasswordRequest'])->name('password_requests.reset');
    Route::post('/students/{id}/reset-password', [SuperAdminController::class, 'directResetPassword'])->name('students.reset_password');
    Route::get('/terms-conditions', [SuperAdminController::class, 'termsConditions'])->name('terms_conditions');
    Route::post('/terms-conditions/update', [SuperAdminController::class, 'updateTermsConditions'])->name('terms_conditions.update');
    Route::get('/daily-summary', [SuperAdminController::class, 'dailySummary'])->name('daily_summary');
    Route::get('/inquiries', [SuperAdminController::class, 'inquiries'])->name('inquiries');
    Route::post('/inquiries/store', [SuperAdminController::class, 'storeInquiry'])->name('inquiries.store');
    Route::post('/inquiries/{id}/follow-up', [SuperAdminController::class, 'storeInquiryFollowUp'])->name('inquiries.follow_up');
    Route::get('/ac-bills', [SuperAdminController::class, 'acBills'])->name('ac_bills');
    Route::post('/ac-bills/store', [SuperAdminController::class, 'storeAcBill'])->name('ac_bills.store');
    Route::post('/ac-bills/{id}/pay', [SuperAdminController::class, 'payAcBill'])->name('ac_bills.pay');
    Route::post('/change-password', [WebAuthController::class, 'changePassword'])->middleware('throttle:10,1')->name('change_password');
});

// Sub Admin Protected Routes (Accessible by Sub Admin and Super Admin)
Route::middleware(['auth', 'role:SUPER_ADMIN,SUB_ADMIN'])->prefix('sub-admin')->name('sub_admin.')->group(function () {
    Route::get('/dashboard', [SubAdminController::class, 'dashboard'])->name('dashboard');
    Route::get('/sidebar-counts', [SubAdminController::class, 'getSidebarCounts'])->name('sidebar_counts');
    
    Route::get('/verifications', [SubAdminController::class, 'verifications'])->name('verifications');
    Route::post('/verifications/{id}/approve-kyc', [SubAdminController::class, 'approveKycOnly'])->name('verifications.approve_kyc');
    Route::post('/verifications/{id}/assign-bed', [SubAdminController::class, 'assignBedOnly'])->name('verifications.assign_bed');
    Route::post('/verifications/{id}/update-amounts', [SubAdminController::class, 'updateVerificationAmounts'])->name('verifications.update_amounts');
    Route::post('/verifications/{id}/approve', [SubAdminController::class, 'approveVerification'])->name('verifications.approve');
    Route::post('/verifications/{id}/reject', [SubAdminController::class, 'rejectVerification'])->name('verifications.reject');
    Route::post('/verifications/{id}/restore', [SubAdminController::class, 'restoreVerificationStudent'])->name('verifications.restore');
    
    Route::get('/bed-map', [SubAdminController::class, 'bedMap'])->name('bed_map');
    Route::post('/rooms/{id}/update', [SubAdminController::class, 'updateRoom'])->name('rooms.update');
    
    Route::get('/rent-ledger', [SubAdminController::class, 'rentLedger'])->name('rent_ledger');
    Route::post('/rent-ledger/cash-payment', [SubAdminController::class, 'recordCashPayment'])->name('rent_ledger.cash_payment');
    Route::post('/rent-ledger/{id}/verify', [SubAdminController::class, 'verifyPayment'])->name('rent_ledger.verify');
    Route::post('/rent-ledger/{id}/reject', [SubAdminController::class, 'rejectPayment'])->name('rent_ledger.reject');
    Route::post('/rent-ledger/{id}/update', [SubAdminController::class, 'updatePayment'])->name('rent_ledger.update');
    Route::delete('/rent-ledger/{id}', [SubAdminController::class, 'destroyPayment'])->name('rent_ledger.destroy');
    
    Route::get('/electricity-audit', [SubAdminController::class, 'electricityAudit'])->name('electricity_audit');
    Route::post('/electricity-audit/record-reading', [SubAdminController::class, 'recordMonthlyReading'])->name('electricity_audit.record_reading');
    Route::post('/electricity-audit/{id}/approve', [SubAdminController::class, 'approveElectricityReading'])->name('electricity_audit.approve');
    Route::post('/electricity-audit/{id}/reject', [SubAdminController::class, 'rejectElectricityReading'])->name('electricity_audit.reject');
    Route::post('/electricity-audit/{id}/update', [SubAdminController::class, 'updateElectricityReading'])->name('electricity_audit.update');
    Route::get('/room-electricity-info/{roomId}', [SubAdminController::class, 'getRoomElectricityInfo'])->name('room_electricity_info');
    Route::post('/electricity-split/calculate', [SubAdminController::class, 'calculateElectricitySplit'])->name('electricity_split.calculate');
    Route::post('/electricity-split/push-dues', [SubAdminController::class, 'pushElectricitySplitDues'])->name('electricity_split.push_dues');
    
    Route::get('/complaints', [SubAdminController::class, 'complaints'])->name('complaints');
    Route::post('/complaints/broadcast-notice', [SubAdminController::class, 'broadcastNotice'])->name('complaints.broadcast_notice');
    Route::post('/complaints/{id}/update', [SubAdminController::class, 'updateComplaint'])->name('complaints.update');
    Route::delete('/complaints/{id}', [SubAdminController::class, 'destroyComplaint'])->name('complaints.destroy');
    Route::get('/complaints-data', [SubAdminController::class, 'getComplaintsData'])->name('complaints_data');
    Route::get('/documents/{id}/view', [SubAdminController::class, 'viewDocument'])->name('documents.view');
    Route::get('/payment-proofs/{id}/view', [SubAdminController::class, 'viewPaymentProof'])->name('payment_proofs.view');
    Route::get('/meter-photos/{id}/view', [SubAdminController::class, 'viewMeterPhoto'])->name('meter_photos.view');
    Route::get('/password-requests', [SubAdminController::class, 'passwordRequests'])->name('password_requests');
    Route::post('/password-requests/{id}/reset', [SubAdminController::class, 'resetPasswordRequest'])->name('password_requests.reset');
    Route::get('/students', [SubAdminController::class, 'students'])->name('students');
    Route::post('/students/store', [SubAdminController::class, 'storeStudent'])->name('students.store');
    Route::post('/students/{id}/update', [SubAdminController::class, 'updateStudent'])->name('students.update');
    Route::post('/students/{id}/vacate', [SubAdminController::class, 'vacateStudent'])->name('students.vacate');
    Route::get('/left-residents', [SubAdminController::class, 'leftResidents'])->name('left_residents');
    Route::post('/left-residents/{id}/update', [SubAdminController::class, 'updateLeftResident'])->name('left_residents.update');
    Route::post('/left-residents/{id}/settlement', [SubAdminController::class, 'updateExitSettlement'])->name('left_residents.settlement');
    Route::post('/left-residents/{id}/reinstate', [SubAdminController::class, 'reinstateStudent'])->name('left_residents.reinstate');
    Route::post('/students/{id}/reset-password', [SubAdminController::class, 'directResetPassword'])->name('students.reset_password');
    Route::get('/terms-conditions', [SubAdminController::class, 'termsConditions'])->name('terms_conditions');
    Route::post('/terms-conditions/update', [SubAdminController::class, 'updateTermsConditions'])->name('terms_conditions.update');
    Route::get('/daily-summary', [SubAdminController::class, 'dailySummary'])->name('daily_summary');
    Route::get('/inquiries', [SubAdminController::class, 'inquiries'])->name('inquiries');
    Route::post('/inquiries/store', [SubAdminController::class, 'storeInquiry'])->name('inquiries.store');
    Route::post('/inquiries/{id}/follow-up', [SubAdminController::class, 'storeInquiryFollowUp'])->name('inquiries.follow_up');
    Route::get('/ac-bills', [SubAdminController::class, 'acBills'])->name('ac_bills');
    Route::post('/ac-bills/store', [SubAdminController::class, 'storeAcBill'])->name('ac_bills.store');
    Route::post('/ac-bills/{id}/pay', [SubAdminController::class, 'payAcBill'])->name('ac_bills.pay');
    Route::post('/change-password', [WebAuthController::class, 'changePassword'])->middleware('throttle:10,1')->name('change_password');
});
