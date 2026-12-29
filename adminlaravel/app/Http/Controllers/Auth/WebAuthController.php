<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class WebAuthController extends Controller
{
    public function showLoginForm()
    {
        if (Auth::check()) {
            $user = Auth::user();
            if ($user->role === 'SUPER_ADMIN') {
                return redirect()->route('super_admin.dashboard');
            }
            if ($user->role === 'SUB_ADMIN') {
                return redirect()->route('sub_admin.dashboard');
            }
        }

        return view('auth.login');
    }

    public function login(Request $request)
    {
        if (Auth::check()) {
            $current = Auth::user();
            $roleLabel = $current->role === 'SUPER_ADMIN' ? 'Super Admin' : 'Sub-Admin';
            return back()->withErrors([
                'email' => "You are already logged in as {$roleLabel} ({$current->email}). Please logout first before signing in with another account.",
            ])->onlyInput('email');
        }

        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        $remember = $request->boolean('remember');

        if (Auth::attempt($credentials, $remember)) {
            $user = Auth::user();

            if ($user->status !== 'ACTIVE') {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return back()->withErrors([
                    'email' => 'Your account is inactive. Please contact system administrator.',
                ])->onlyInput('email');
            }

            if (! in_array($user->role, ['SUPER_ADMIN', 'SUB_ADMIN'], true)) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return back()->withErrors([
                    'email' => 'Access denied. Only Super Admin and Sub Admin can sign in here.',
                ])->onlyInput('email');
            }

            $request->session()->regenerate();
            $request->session()->put('_device_meta', [
                'ip' => (string) ($request->ip() ?? ''),
                'user_agent' => substr((string) ($request->userAgent() ?? ''), 0, 255),
                'logged_in_at' => time(),
            ]);

            if ($user->role === 'SUPER_ADMIN') {
                return redirect()->intended(route('super_admin.dashboard'))->with('success', 'Welcome back, Super Admin!');
            }

            return redirect()->intended(route('sub_admin.dashboard'))->with('success', 'Welcome back, Sub Admin!');
        }

        return back()->withErrors([
            'email' => 'The provided credentials do not match our records.',
        ])->onlyInput('email');
    }

    public function logout(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        app(\App\Services\SessionMonitorService::class)->broadcastSnapshot();

        return redirect()->route('login')->with('success', 'You have been signed out successfully.');
    }

    public function downloadApp()
    {
        $path = public_path('downloads/student-app.apk');
        if (!file_exists($path)) {
            abort(404, 'APK file not found.');
        }

        return response()->file($path, [
            'Content-Type' => 'application/vnd.android.package-archive',
            'Content-Disposition' => 'attachment; filename="rudraboyspg-student-v2.4.apk"',
            'Cache-Control' => 'no-cache, no-store, must-revalidate',
            'Pragma' => 'no-cache',
            'Expires' => '0',
        ]);
    }

    public function changePassword(Request $request)
    {
        $validated = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'current_password.required' => 'Please enter your current password.',
            'password.required' => 'Please enter a new password.',
            'password.min' => 'The new password must be at least 8 characters.',
            'password.confirmed' => 'New password confirmation does not match.',
        ]);

        /** @var \App\Models\User $user */
        $user = Auth::user();

        if (! Hash::check($validated['current_password'], $user->password)) {
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'The current password you provided is incorrect.',
                    'errors' => [
                        'current_password' => ['The current password you provided is incorrect.']
                    ]
                ], 422);
            }

            return back()->withErrors([
                'current_password' => 'The current password you provided is incorrect.',
            ]);
        }

        $user->password = Hash::make($validated['password']);
        $user->setRememberToken(Str::random(60));
        $user->save();
        $user->tokens()->delete();

        if ($request->hasSession()) {
            $request->session()->regenerate();
            $request->session()->put('_device_meta', [
                'ip' => (string) ($request->ip() ?? ''),
                'user_agent' => substr((string) ($request->userAgent() ?? ''), 0, 255),
                'logged_in_at' => time(),
            ]);
        }

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'status' => 'success',
                'message' => 'Password updated successfully.',
            ]);
        }

        return back()->with('success', 'Password updated successfully.');
    }

    public function submitDeleteAccountRequest(Request $request)
    {
        $validated = $request->validate([
            'full_name' => ['required', 'string', 'min:2', 'max:120'],
            'phone' => ['required', 'string', 'min:10', 'max:20'],
            'email' => ['nullable', 'email', 'max:150'],
            'branch_name' => ['nullable', 'string', 'max:120'],
            'reason' => ['nullable', 'string', 'max:1000'],
        ]);

        $digits = preg_replace('/\D+/', '', $validated['phone']);
        $phone10 = strlen($digits) >= 10 ? substr($digits, -10) : $digits;
        $refCode = 'DEL-' . date('Y') . '-' . random_int(10000, 99999);

        $matchedStudent = null;
        if ($phone10 !== '') {
            $matchedStudent = \App\Models\Student::whereRaw(
                "SUBSTR(REPLACE(REPLACE(REPLACE(phone, ' ', ''), '-', ''), '+', ''), -10) = ?",
                [$phone10]
            )->first();
        }

        if ($matchedStudent) {
            \App\Models\Complaint::create([
                'student_id' => $matchedStudent->id,
                'branch_id' => $matchedStudent->branch_id,
                'room_id' => $matchedStudent->room_id,
                'ticket_number' => $refCode,
                'category' => 'GENERAL',
                'subject' => 'Web Account & Data Deletion Request',
                'description' => trim(
                    "Submitted via public /delete-account web portal.\n" .
                    "Applicant: {$validated['full_name']} | Phone: {$validated['phone']}" .
                    (!empty($validated['branch_name']) ? " | Branch: {$validated['branch_name']}" : '') .
                    (!empty($validated['reason']) ? "\nReason: {$validated['reason']}" : '')
                ),
                'status' => 'OPEN',
                'priority' => 'HIGH',
            ]);
        }

        \App\Models\AuditLog::create([
            'user_id' => $matchedStudent?->user_id,
            'action' => 'Public Web Account Deletion Request Submitted (' . $refCode . ')',
            'module' => 'DATA_DELETION',
            'record_id' => $refCode,
            'ip_address' => $request->ip(),
            'user_agent' => (string) $request->userAgent(),
            'payload' => [
                'reference' => $refCode,
                'full_name' => $validated['full_name'],
                'phone_last4' => strlen($phone10) >= 4 ? substr($phone10, -4) : '****',
                'branch_name' => $validated['branch_name'] ?? null,
                'matched_student_id' => $matchedStudent?->id,
            ],
        ]);

        return back()->with(
            'deletion_success',
            "Your account & data deletion request (Reference: {$refCode}) has been received by Emperor Smart Solutions / Rudra Group PG. Our Data Protection Office will verify your identity and complete deletion within 7 business days."
        );
    }
}
