<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Dual-keyed login rate limiters (throttle both by IP and by target account identifier)
        RateLimiter::for('web-login', function (Request $request) {
            $email = strtolower(trim((string) $request->input('email', '')));
            $limits = [Limit::perMinute(10)->by($request->ip())];
            if ($email !== '') {
                $limits[] = Limit::perMinute(10)->by('web-login:' . $email);
            }
            return $limits;
        });

        RateLimiter::for('api-login', function (Request $request) {
            $identifier = strtolower(trim((string) ($request->input('email') ?? $request->input('phone', ''))));
            $limits = [Limit::perMinute(10)->by($request->ip())];
            if ($identifier !== '') {
                $limits[] = Limit::perMinute(10)->by('api-login:' . $identifier);
            }
            return $limits;
        });

        $appUrl = config('app.url');
        $originalUri = $_SERVER['HTTP_X_ORIGINAL_URI'] ?? $_SERVER['REQUEST_URI'] ?? '';
        $isSubfolder = str_contains($originalUri, '/rudrapgwebsite') || str_contains($appUrl, '/rudrapgwebsite');

        if ($isSubfolder && isset($_SERVER['HTTP_HOST'])) {
            $scheme = ((isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') || str_starts_with($appUrl, 'https://')) ? 'https' : 'http';
            $host = $_SERVER['HTTP_HOST'];
            \Illuminate\Support\Facades\URL::forceRootUrl("{$scheme}://{$host}/rudrapgwebsite");
            if ($scheme === 'https') {
                \Illuminate\Support\Facades\URL::forceScheme('https');
            }
        } elseif (!empty($appUrl) && $appUrl !== 'http://localhost' && $appUrl !== 'http://127.0.0.1:8000') {
            \Illuminate\Support\Facades\URL::forceRootUrl($appUrl);
            if (str_starts_with($appUrl, 'https://')) {
                \Illuminate\Support\Facades\URL::forceScheme('https');
            }
        }

        \Illuminate\Support\Facades\View::composer('layouts.admin', function ($view) {
            $notifications = [];
            $user = Auth::user();
            $isSuperAdmin = $user && method_exists($user, 'isSuperAdmin') && $user->isSuperAdmin();
            $allowedBranchIds = null;

            if (!$isSuperAdmin) {
                $allowedBranchIds = ($user && method_exists($user, 'branches'))
                    ? $user->branches()->pluck('branches.id')->toArray()
                    : [];
            }

            $scopeBranch = function ($query, string $column = 'branch_id') use ($isSuperAdmin, $allowedBranchIds) {
                if (!$isSuperAdmin) {
                    if (!empty($allowedBranchIds)) {
                        $query->whereIn($column, $allowedBranchIds);
                    } else {
                        $query->whereRaw('1 = 0');
                    }
                }
            };

            // Get pending registration requests
            $pendingRegistrations = \App\Models\RegistrationRequest::with(['student', 'branch'])
                ->whereIn('status', ['PENDING', 'pending'])
                ->tap(fn ($q) => $scopeBranch($q))
                ->latest()
                ->take(5)
                ->get();

            foreach ($pendingRegistrations as $reg) {
                $notifications[] = [
                    'title' => 'New QR Registration',
                    'time' => $reg->created_at ? $reg->created_at->diffForHumans() : 'Just now',
                    'message' => ($reg->student?->full_name ?? 'A student') . ' submitted KYC documents for ' . ($reg->branch?->name ?? 'a branch') . '.',
                    'created_at' => $reg->created_at ?? now(),
                    'link' => route('sub_admin.verifications'),
                ];
            }

            // Get pending payment proofs
            $pendingPayments = \App\Models\PaymentProof::with(['payment.student'])
                ->whereIn('status', ['PENDING', 'pending'])
                ->whereHas('payment', fn ($q) => $scopeBranch($q))
                ->latest()
                ->take(5)
                ->get();

            foreach ($pendingPayments as $proof) {
                $payment = $proof->payment;
                $notifications[] = [
                    'title' => 'Payment UTR Proof',
                    'time' => $proof->created_at ? $proof->created_at->diffForHumans() : 'Just now',
                    'message' => 'UPI payment ₹' . number_format($payment?->amount ?? 0, 2) . ' proof uploaded by ' . ($payment?->student?->full_name ?? 'a student') . '.',
                    'created_at' => $proof->created_at ?? now(),
                    'link' => '#',
                ];
            }

            // Get pending complaints
            $pendingComplaints = \App\Models\Complaint::with(['student', 'branch'])
                ->whereNotIn('status', ['RESOLVED', 'CLOSED', 'Resolved', 'Solved'])
                ->tap(fn ($q) => $scopeBranch($q))
                ->latest()
                ->take(5)
                ->get();

            foreach ($pendingComplaints as $complaint) {
                $notifications[] = [
                    'title' => 'New Support Ticket',
                    'time' => $complaint->created_at ? $complaint->created_at->diffForHumans() : 'Just now',
                    'message' => ($complaint->student?->full_name ?? 'A student') . ' opened a complaint ticket for ' . ($complaint->category ?? 'support') . '.',
                    'created_at' => $complaint->created_at ?? now(),
                    'link' => route('sub_admin.complaints'),
                ];
            }

            // Sort notifications by created_at descending
            usort($notifications, function ($a, $b) {
                return $b['created_at'] <=> $a['created_at'];
            });

            // Limit to top 5 recent notifications overall
            $notifications = array_slice($notifications, 0, 5);

            $view->with('systemNotifications', $notifications);
            $view->with('pendingRegistrationCount', \App\Models\RegistrationRequest::whereIn('status', ['PENDING', 'pending'])->tap(fn ($q) => $scopeBranch($q))->count());
            $view->with('pendingPaymentCount', \App\Models\PaymentProof::whereIn('status', ['PENDING', 'pending'])->whereHas('payment', fn ($q) => $scopeBranch($q))->count());
            $view->with('pendingComplaintsCount', \App\Models\Complaint::whereNotIn('status', ['RESOLVED', 'CLOSED', 'Resolved', 'Solved'])->tap(fn ($q) => $scopeBranch($q))->count());
        });
    }
}
