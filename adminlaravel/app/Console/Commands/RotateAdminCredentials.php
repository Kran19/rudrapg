<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\SessionMonitorService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class RotateAdminCredentials extends Command
{
    protected $signature = 'admin:rotate-credentials
                            {--dry-run : Preview target Super Admin & Sub Admin accounts without making changes}
                            {--keep-emails : Rotate passwords and kill sessions only; keep existing login emails}
                            {--domain=rudrapg.in : Email domain for newly generated admin login IDs}
                            {--length=16 : Strong password length (minimum 14)}
                            {--force : Execute without interactive confirmation prompt}';

    protected $description = 'Log out all Super Admin & Sub Admin sessions and generate new login IDs and strong passwords with zero student data loss';

    public function handle(SessionMonitorService $monitor): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $keepEmails = (bool) $this->option('keep-emails');
        $domain = strtolower(trim((string) $this->option('domain')));
        $length = max(14, (int) $this->option('length'));

        if (!$keepEmails && !preg_match('/^[a-z0-9.-]+\.[a-z]{2,}$/', $domain)) {
            $this->error("Invalid --domain value '{$domain}'. Provide a valid email domain (e.g. rudrapg.in).");
            return self::FAILURE;
        }

        // Target strictly SUPER_ADMIN and SUB_ADMIN accounts (never STUDENT)
        $activeAdmins = User::with('branches')
            ->whereRaw("UPPER(TRIM(COALESCE(role, ''))) IN ('SUPER_ADMIN', 'SUB_ADMIN')")
            ->orderByRaw("CASE WHEN UPPER(TRIM(role)) = 'SUPER_ADMIN' THEN 0 ELSE 1 END")
            ->orderBy('id')
            ->get();

        // Include soft-deleted admins ONLY for session/token cleanup (never reactivated or modified)
        $allAdminIds = User::withTrashed()
            ->whereRaw("UPPER(TRIM(COALESCE(role, ''))) IN ('SUPER_ADMIN', 'SUB_ADMIN')")
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();

        if ($activeAdmins->isEmpty()) {
            $this->warn('No active Super Admin or Sub Admin accounts found.');
            return self::SUCCESS;
        }

        $beforeCounts = $this->captureDataIntegrityCounts();

        $this->info('====================================================================');
        $this->info('  Rudra Group PG — Admin Credential Rotation & Session Termination');
        $this->info('====================================================================');
        $this->line('Target accounts : ' . $activeAdmins->count() . ' (SUPER_ADMIN & SUB_ADMIN only)');
        $this->line('Student records : ' . $beforeCounts['students_total'] . ' students / ' . $beforeCounts['student_users'] . ' student users (UNTOUCHED)');
        $this->line('Mode            : ' . ($dryRun ? 'DRY RUN (no changes will be made)' : 'LIVE ROTATION'));
        $this->newLine();

        if ($dryRun) {
            $previewRows = $activeAdmins->map(function (User $admin) {
                $branches = strtoupper(trim((string) $admin->role)) === 'SUPER_ADMIN'
                    ? 'All Branches'
                    : ($admin->branches->pluck('name')->implode(', ') ?: 'Unassigned');

                return [
                    $admin->id,
                    $admin->name,
                    strtoupper(trim((string) $admin->role)),
                    $branches,
                    $admin->email,
                    $admin->status,
                ];
            })->all();

            $this->table(['ID', 'Name', 'Role', 'Branches', 'Current Login Email', 'Status'], $previewRows);
            $this->info('Dry run complete. Re-run without --dry-run (add --force for non-interactive mode) to execute.');
            return self::SUCCESS;
        }

        if (!$this->option('force')) {
            if (!$this->confirm('Log out all Super Admins & Sub Admins and rotate their login IDs and passwords now? (Student data will NOT be modified)')) {
                $this->warn('Aborted. No changes were made.');
                return self::SUCCESS;
            }
        }

        $usedNewEmails = [];
        $results = [];

        // 1. Atomically rotate credentials in DB (in-place update preserves all user_ids, branch links, and student data)
        DB::transaction(function () use ($activeAdmins, $allAdminIds, $keepEmails, $domain, $length, &$usedNewEmails, &$results, $beforeCounts) {
            foreach ($activeAdmins as $admin) {
                $role = strtoupper(trim((string) $admin->role));
                if (!in_array($role, ['SUPER_ADMIN', 'SUB_ADMIN'], true)) {
                    throw new \RuntimeException("Refusing to modify non-admin user #{$admin->id} (role={$role}).");
                }

                $oldEmail = (string) $admin->email;
                $newEmail = $keepEmails
                    ? $oldEmail
                    : $this->generateUniqueAdminEmail($admin, $role, $domain, $usedNewEmails);

                $usedNewEmails[] = strtolower($newEmail);
                $newPassword = $this->generateStrongPassword($length);

                $admin->email = $newEmail;
                $admin->password = Hash::make($newPassword);
                $admin->remember_token = null;
                $admin->save();

                // Verify the freshly persisted hash matches before committing
                $freshHash = (string) DB::table('users')->where('id', $admin->id)->value('password');
                if (!Hash::check($newPassword, $freshHash)) {
                    throw new \RuntimeException("Password hash verification failed for user #{$admin->id}.");
                }

                // Clear any stale password reset token tied to the old email
                if ($oldEmail !== '' && Schema::hasTable('password_reset_tokens')) {
                    DB::table('password_reset_tokens')->where('email', $oldEmail)->delete();
                }

                $branches = $role === 'SUPER_ADMIN'
                    ? 'All Branches'
                    : ($admin->branches->pluck('name')->implode(', ') ?: 'Unassigned');

                $results[$admin->id] = [
                    'id' => $admin->id,
                    'name' => $admin->name,
                    'role' => $role,
                    'branches' => $branches,
                    'old_email' => $oldEmail,
                    'new_email' => $newEmail,
                    'new_password' => $newPassword,
                    'web_sessions_killed' => 0,
                    'api_tokens_revoked' => 0,
                ];
            }

            // Revoke all Sanctum API tokens belonging ONLY to SUPER_ADMIN / SUB_ADMIN users
            if (!empty($allAdminIds) && Schema::hasTable('personal_access_tokens')) {
                $tokensByUser = DB::table('personal_access_tokens')
                    ->where('tokenable_type', User::class)
                    ->whereIn('tokenable_id', $allAdminIds)
                    ->select('tokenable_id', DB::raw('COUNT(*) as cnt'))
                    ->groupBy('tokenable_id')
                    ->pluck('cnt', 'tokenable_id');

                DB::table('personal_access_tokens')
                    ->where('tokenable_type', User::class)
                    ->whereIn('tokenable_id', $allAdminIds)
                    ->delete();

                foreach ($tokensByUser as $uid => $cnt) {
                    if (isset($results[(int) $uid])) {
                        $results[(int) $uid]['api_tokens_revoked'] = (int) $cnt;
                    }
                }
            }

            // Also clear remember_token on any soft-deleted admin accounts for completeness
            if (!empty($allAdminIds)) {
                DB::table('users')
                    ->whereIn('id', $allAdminIds)
                    ->whereNotNull('deleted_at')
                    ->update(['remember_token' => null]);
            }

            // Strict zero-data-loss assertion inside transaction before commit
            $afterCounts = $this->captureDataIntegrityCounts();
            foreach ($beforeCounts as $key => $beforeVal) {
                if (($afterCounts[$key] ?? null) !== $beforeVal) {
                    throw new \RuntimeException("Data integrity check failed for {$key}: before={$beforeVal}, after=" . ($afterCounts[$key] ?? 'null'));
                }
            }
        });

        // 2. Kill every active web session (file or database driver) belonging to SUPER_ADMIN / SUB_ADMIN
        $totalWebKilled = 0;
        $webData = $monitor->collectActiveWebSessions(null, null);
        $adminIdLookup = array_flip($allAdminIds);

        foreach ($webData['sessions'] as $ws) {
            $uid = (int) ($ws['user_id'] ?? 0);
            if (!isset($adminIdLookup[$uid])) {
                continue;
            }
            if ($monitor->deleteWebSessionByRawId((string) $ws['raw_id'])) {
                $totalWebKilled++;
                if (isset($results[$uid])) {
                    $results[$uid]['web_sessions_killed']++;
                }
            }
        }

        // Notify any live WebSocket listeners immediately
        $monitor->broadcastSnapshot();

        $afterCounts = $this->captureDataIntegrityCounts();
        $totalApiRevoked = array_sum(array_column($results, 'api_tokens_revoked'));

        $this->newLine();
        $this->info('NEW ADMIN CREDENTIALS (Save these securely — passwords are NOT logged to disk):');
        $this->table(
            ['ID', 'Name', 'Role', 'Branches', 'Old Login ID', 'New Login ID', 'New Strong Password', 'Web Killed', 'API Revoked'],
            array_map(fn ($r) => [
                $r['id'],
                $r['name'],
                $r['role'],
                $r['branches'],
                $r['old_email'],
                $r['new_email'],
                $r['new_password'],
                $r['web_sessions_killed'],
                $r['api_tokens_revoked'],
            ], array_values($results))
        );

        $this->newLine();
        $this->info('SESSION TERMINATION SUMMARY:');
        $this->line("  • Admin accounts rotated   : " . count($results));
        $this->line("  • Admin web sessions killed: {$totalWebKilled}");
        $this->line("  • Admin API tokens revoked : {$totalApiRevoked}");
        $this->line("  • Remember-Me tokens wiped : " . count($allAdminIds));

        $this->newLine();
        $this->info('ZERO DATA LOSS VERIFICATION (BEFORE vs AFTER):');
        $this->table(
            ['Table / Metric', 'Before', 'After', 'Status'],
            [
                ['Students (total incl. archived)', $beforeCounts['students_total'], $afterCounts['students_total'], $beforeCounts['students_total'] === $afterCounts['students_total'] ? 'INTACT' : 'CHANGED'],
                ['Users (role = STUDENT)', $beforeCounts['student_users'], $afterCounts['student_users'], $beforeCounts['student_users'] === $afterCounts['student_users'] ? 'INTACT' : 'CHANGED'],
                ['Payments', $beforeCounts['payments'], $afterCounts['payments'], $beforeCounts['payments'] === $afterCounts['payments'] ? 'INTACT' : 'CHANGED'],
                ['Registration Requests', $beforeCounts['registrations'], $afterCounts['registrations'], $beforeCounts['registrations'] === $afterCounts['registrations'] ? 'INTACT' : 'CHANGED'],
                ['Branches', $beforeCounts['branches'], $afterCounts['branches'], $beforeCounts['branches'] === $afterCounts['branches'] ? 'INTACT' : 'CHANGED'],
                ['Sub-Admin Branch Links', $beforeCounts['sub_admin_branch'], $afterCounts['sub_admin_branch'], $beforeCounts['sub_admin_branch'] === $afterCounts['sub_admin_branch'] ? 'INTACT' : 'CHANGED'],
            ]
        );

        $this->warn('Important: Copy the new credentials into a password manager now and clear your terminal scrollback if shared.');

        return self::SUCCESS;
    }

    private function generateUniqueAdminEmail(User $admin, string $role, string $domain, array $usedInBatch): string
    {
        if ($role === 'SUPER_ADMIN') {
            $prefix = 'sa';
        } else {
            $branchName = (string) ($admin->branches->first()?->name ?? '');
            $cleaned = preg_replace('/\b(rudra|group|boys|girls|pg|branch|hostel)\b/i', ' ', $branchName);
            $slug = Str::slug(trim((string) $cleaned) !== '' ? $cleaned : $branchName, '');
            $slug = preg_replace('/[^a-z0-9]/', '', strtolower($slug));
            $slug = $slug !== '' ? substr($slug, 0, 12) : ('u' . $admin->id);
            $prefix = 'sub.' . $slug;
        }

        $alphabet = 'abcdefghjkmnpqrstuvwxyz23456789';
        for ($attempt = 0; $attempt < 50; $attempt++) {
            $suffix = '';
            for ($i = 0; $i < 5; $i++) {
                $suffix .= $alphabet[random_int(0, strlen($alphabet) - 1)];
            }
            $candidate = "{$prefix}.{$suffix}@{$domain}";

            if (in_array(strtolower($candidate), $usedInBatch, true)) {
                continue;
            }
            if (!User::withTrashed()->whereRaw('LOWER(email) = ?', [strtolower($candidate)])->exists()) {
                return $candidate;
            }
        }

        throw new \RuntimeException("Unable to generate unique admin email for user #{$admin->id}.");
    }

    private function generateStrongPassword(int $length = 16): string
    {
        $upper = 'ABCDEFGHJKLMNPQRSTUVWXYZ';
        $lower = 'abcdefghijkmnopqrstuvwxyz';
        $digits = '23456789';
        $symbols = '@#%$&*!?';
        $all = $upper . $lower . $digits . $symbols;

        $chars = [];
        // Guarantee strong complexity: at least 2 of each character class
        for ($i = 0; $i < 2; $i++) {
            $chars[] = $upper[random_int(0, strlen($upper) - 1)];
            $chars[] = $lower[random_int(0, strlen($lower) - 1)];
            $chars[] = $digits[random_int(0, strlen($digits) - 1)];
            $chars[] = $symbols[random_int(0, strlen($symbols) - 1)];
        }

        while (count($chars) < $length) {
            $chars[] = $all[random_int(0, strlen($all) - 1)];
        }

        // Cryptographically secure Fisher-Yates shuffle
        for ($i = count($chars) - 1; $i > 0; $i--) {
            $j = random_int(0, $i);
            [$chars[$i], $chars[$j]] = [$chars[$j], $chars[$i]];
        }

        return implode('', $chars);
    }

    private function captureDataIntegrityCounts(): array
    {
        return [
            'students_total' => Schema::hasTable('students') ? (int) DB::table('students')->count() : 0,
            'student_users' => Schema::hasTable('users')
                ? (int) DB::table('users')->whereRaw("UPPER(TRIM(COALESCE(role, ''))) = 'STUDENT'")->count()
                : 0,
            'payments' => Schema::hasTable('payments') ? (int) DB::table('payments')->count() : 0,
            'registrations' => Schema::hasTable('registration_requests') ? (int) DB::table('registration_requests')->count() : 0,
            'branches' => Schema::hasTable('branches') ? (int) DB::table('branches')->count() : 0,
            'sub_admin_branch' => Schema::hasTable('sub_admin_branch') ? (int) DB::table('sub_admin_branch')->count() : 0,
        ];
    }
}
