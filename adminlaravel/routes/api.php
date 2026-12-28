<?php

use App\Http\Controllers\Api\v1\AuthController;
use App\Http\Controllers\Api\v1\StudentApiController;
use App\Http\Controllers\Api\v1\SubAdminApiController;
use App\Http\Controllers\Api\v1\SuperAdminApiController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes - Rudra Group PG REST API (v1)
|--------------------------------------------------------------------------
*/

Route::prefix('v1')->group(function () {

    // Public Auth & Student QR Registration (Rate-Limited)
    Route::post('/auth/login', [AuthController::class, 'login'])->middleware('throttle:api-login');
    Route::post('/auth/forgot-password-request', [AuthController::class, 'requestPasswordReset'])->middleware('throttle:5,10');
    Route::post('/student/register', [StudentApiController::class, 'register'])->middleware('throttle:5,10');
    Route::post('/branch/verify-qr', [StudentApiController::class, 'verifyBranchQr'])->middleware('throttle:30,1');
    Route::get('/branch/verify-qr', [StudentApiController::class, 'verifyBranchQr'])->middleware('throttle:30,1');
    Route::get('/branches/active-list', [StudentApiController::class, 'activeBranchesList'])->middleware('throttle:30,1');
    Route::get('/terms-conditions', function () {
        \App\Models\TermsCondition::seedDefaultsIfEmpty();
        $rows = \App\Models\TermsCondition::whereIn('language', ['en', 'hi', 'gu'])->get()->keyBy('language');
        return response()->json([
            'status' => 'success',
            'data' => [
                'en' => ['title' => $rows['en']->title ?? 'Terms and Conditions', 'content' => $rows['en']->content ?? ''],
                'hi' => ['title' => $rows['hi']->title ?? 'पीजी के नियम एवं शर्तें', 'content' => $rows['hi']->content ?? ''],
                'gu' => ['title' => $rows['gu']->title ?? 'પીજીના નિયમો અને શરતો', 'content' => $rows['gu']->content ?? ''],
            ],
        ]);
    });

    // Public App Version Check
    Route::get('/app-version', function () {
        return response()->json([
            'version' => config('version.android_version', '1.0.4'),
            'download_url' => config('version.download_url', ''),
            'force_update' => config('version.force_update', false),
        ]);
    })->middleware('throttle:60,1');

    // Protected Routes (Sanctum Auth + Active Account Check)
    Route::middleware(['auth:sanctum', 'active'])->group(function () {

        // Session & Identity
        Route::get('/auth/me', [AuthController::class, 'me']);
        Route::post('/auth/logout', [AuthController::class, 'logout']);
        Route::post('/auth/change-password', [AuthController::class, 'changePassword'])->middleware('throttle:10,1');

        // Student Mobile App Routes
        Route::prefix('student')->middleware('role:STUDENT')->group(function () {
            Route::get('/profile', [StudentApiController::class, 'profile']);
            Route::post('/profile/update', [StudentApiController::class, 'updateProfile']);
            Route::put('/profile', [StudentApiController::class, 'updateProfile']);
            Route::post('/change-password', [AuthController::class, 'changePassword'])->middleware('throttle:10,1');
            Route::post('/payment-proof', [StudentApiController::class, 'uploadPaymentProof']);
            Route::get('/payments', [StudentApiController::class, 'payments']);
            Route::post('/electricity-reading', [StudentApiController::class, 'submitElectricityReading']);
            Route::get('/electricity-readings', [StudentApiController::class, 'electricityReadings']);
            Route::post('/complaint', [StudentApiController::class, 'createComplaint']);
            Route::get('/complaints', [StudentApiController::class, 'complaints']);
            Route::get('/notices', [StudentApiController::class, 'notices']);
            Route::get('/documents/{id}/view', [StudentApiController::class, 'viewDocument']);
            Route::delete('/account', [StudentApiController::class, 'deleteAccount']);
        });

        // Sub Admin Management Routes
        Route::prefix('sub-admin')->middleware('role:SUB_ADMIN')->group(function () {
            Route::get('/pending-verifications', [SubAdminApiController::class, 'pendingVerifications']);
            Route::post('/registrations/{id}/approve', [SubAdminApiController::class, 'approveRegistration']);
            Route::post('/registrations/{id}/reject', [SubAdminApiController::class, 'rejectRegistration']);
            Route::get('/room-matrix', [SubAdminApiController::class, 'roomMatrix']);
            Route::post('/payments/{id}/verify', [SubAdminApiController::class, 'verifyPayment']);
            Route::post('/electricity-readings/{id}/audit', [SubAdminApiController::class, 'auditElectricity']);
            Route::post('/complaints/{id}/resolve', [SubAdminApiController::class, 'resolveComplaint']);
        });

        // Super Admin Global Control Routes
        Route::prefix('super-admin')->middleware('role:SUPER_ADMIN')->group(function () {
            Route::get('/dashboard', [SuperAdminApiController::class, 'dashboard']);
            Route::post('/branches', [SuperAdminApiController::class, 'createBranch']);

            // Sub Admin Management
            Route::post('/sub-admins', [SuperAdminApiController::class, 'createSubAdmin']);
            Route::put('/sub-admins/{id}', [SuperAdminApiController::class, 'updateSubAdmin']);
            Route::post('/sub-admins/{id}/toggle-status', [SuperAdminApiController::class, 'toggleSubAdminStatus']);
            Route::post('/sub-admins/{id}/reset-password', [SuperAdminApiController::class, 'resetSubAdminPassword']);
            Route::post('/sub-admins/assign', [SuperAdminApiController::class, 'assignSubAdmin']);

            Route::get('/audit-logs', [SuperAdminApiController::class, 'auditLogs']);
        });
    });
});








