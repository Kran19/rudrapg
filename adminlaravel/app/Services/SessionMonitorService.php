<?php

namespace App\Services;

use App\Events\ActiveSessionsUpdated;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class SessionMonitorService
{
    public function hashSessionRef(string $sessionId): string
    {
        return hash_hmac('sha256', $sessionId, (string) config('app.key'));
    }

    public function decodeSessionPayload(string $raw): array
    {
        $inner = $raw;
        try {
            $inner = app('encrypter')->decrypt($raw);
        } catch (\Throwable $e) {
            // Fallback for legacy unencrypted session payloads
        }

        $data = @unserialize($inner, ['allowed_classes' => false]);
        return is_array($data) ? $data : [];
    }

    public function extractAuthenticatedUserIdFromSessionData(array $data): ?int
    {
        foreach ($data as $key => $value) {
            if (str_starts_with((string) $key, 'login_web_') && is_numeric($value)) {
                return (int) $value;
            }
        }
        return null;
    }

    public function parseUserAgentSummary(?string $ua): string
    {
        $ua = trim((string) $ua);
        if ($ua === '') {
            return '';
        }

        if (stripos($ua, 'Dart') !== false) {
            return 'Flutter Mobile App';
        }

        $browser = 'Browser';
        if (stripos($ua, 'Edg/') !== false || stripos($ua, 'Edge/') !== false) {
            $browser = 'Edge';
        } elseif (stripos($ua, 'OPR/') !== false || stripos($ua, 'Opera') !== false) {
            $browser = 'Opera';
        } elseif (stripos($ua, 'Chrome/') !== false && stripos($ua, 'Chromium') === false) {
            $browser = 'Chrome';
        } elseif (stripos($ua, 'Firefox/') !== false) {
            $browser = 'Firefox';
        } elseif (stripos($ua, 'Safari/') !== false) {
            $browser = 'Safari';
        }

        $os = '';
        if (stripos($ua, 'Windows') !== false) {
            $os = 'Windows';
        } elseif (stripos($ua, 'Android') !== false) {
            $os = 'Android';
        } elseif (stripos($ua, 'iPhone') !== false) {
            $os = 'iPhone';
        } elseif (stripos($ua, 'iPad') !== false) {
            $os = 'iPad';
        } elseif (stripos($ua, 'Macintosh') !== false || stripos($ua, 'Mac OS') !== false) {
            $os = 'macOS';
        } elseif (stripos($ua, 'Linux') !== false) {
            $os = 'Linux';
        }

        return $os !== '' ? "{$browser} on {$os}" : $browser;
    }

    public function formatWebDeviceDetail(?string $ua, ?string $ip): string
    {
        $parsed = $this->parseUserAgentSummary($ua);
        $ip = trim((string) $ip);
        if ($parsed !== '' && $ip !== '') {
            return "{$parsed} • {$ip}";
        }
        if ($parsed !== '') {
            return $parsed;
        }
        if ($ip !== '') {
            return "Web Browser • {$ip}";
        }
        return 'Web Browser (pre-tracking session)';
    }

    public function formatApiTokenDetail(?string $tokenName): string
    {
        $name = trim((string) $tokenName);
        if ($name === '' || $name === 'api_token_student') {
            return 'Student App Token';
        }
        if ($name === 'api_token_sub_admin') {
            return 'Sub-Admin API Token';
        }
        if ($name === 'api_token_super_admin') {
            return 'Super-Admin API Token';
        }
        return $name;
    }

    public function collectActiveWebSessions(?string $currentSessionId = null, ?Request $request = null): array
    {
        $driver = (string) config('session.driver', 'file');
        $lifetimeMinutes = (int) config('session.lifetime', 120);
        $cutoff = time() - ($lifetimeMinutes * 60);

        $sessions = [];
        $guestCount = 0;
        $expiredCount = 0;
        $foundCurrent = false;

        if ($driver === 'file') {
            $dir = (string) config('session.files');
            if ($dir !== '' && is_dir($dir)) {
                clearstatcache();
                foreach (glob($dir . DIRECTORY_SEPARATOR . '*') ?: [] as $file) {
                    if (!is_file($file) || str_starts_with(basename($file), '.')) {
                        continue;
                    }
                    $mtime = @filemtime($file) ?: 0;
                    if ($mtime < $cutoff) {
                        $expiredCount++;
                        continue;
                    }
                    $raw = @file_get_contents($file);
                    $data = is_string($raw) ? $this->decodeSessionPayload($raw) : [];
                    $uid = $this->extractAuthenticatedUserIdFromSessionData($data);
                    if ($uid) {
                        $rawId = basename($file);
                        $isCurrent = $currentSessionId !== null && hash_equals($currentSessionId, $rawId);
                        if ($isCurrent) {
                            $foundCurrent = true;
                        }
                        $meta = isset($data['_device_meta']) && is_array($data['_device_meta']) ? $data['_device_meta'] : [];
                        $ip = !empty($meta['ip']) ? (string) $meta['ip'] : ($isCurrent && $request ? (string) $request->ip() : null);
                        $ua = !empty($meta['user_agent']) ? (string) $meta['user_agent'] : ($isCurrent && $request ? (string) $request->userAgent() : null);
                        $loggedInTs = !empty($meta['logged_in_at']) ? (int) $meta['logged_in_at'] : null;

                        $sessions[] = [
                            'raw_id' => $rawId,
                            'session_ref' => $this->hashSessionRef($rawId),
                            'display_id' => 'WEB-' . strtoupper(substr($rawId, 0, 8)),
                            'user_id' => $uid,
                            'ip_address' => $ip,
                            'device_detail' => $this->formatWebDeviceDetail($ua, $ip),
                            'logged_in_ts' => $loggedInTs,
                            'last_activity_ts' => $isCurrent ? max($mtime, time()) : $mtime,
                            'is_current' => $isCurrent,
                        ];
                    } else {
                        $guestCount++;
                    }
                }
            }
        } elseif ($driver === 'database') {
            $table = (string) config('session.table', 'sessions');
            if (Schema::hasTable($table)) {
                $rows = DB::table($table)->get();
                foreach ($rows as $row) {
                    $lastAct = (int) ($row->last_activity ?? 0);
                    if ($lastAct < $cutoff) {
                        $expiredCount++;
                        continue;
                    }
                    $data = [];
                    if (!empty($row->payload)) {
                        $decodedRaw = base64_decode((string) $row->payload, true);
                        if (is_string($decodedRaw)) {
                            $data = $this->decodeSessionPayload($decodedRaw);
                        }
                    }
                    $uid = !empty($row->user_id) ? (int) $row->user_id : $this->extractAuthenticatedUserIdFromSessionData($data);
                    if ($uid) {
                        $rawId = (string) $row->id;
                        $isCurrent = $currentSessionId !== null && hash_equals($currentSessionId, $rawId);
                        if ($isCurrent) {
                            $foundCurrent = true;
                        }
                        $meta = isset($data['_device_meta']) && is_array($data['_device_meta']) ? $data['_device_meta'] : [];
                        $ip = !empty($row->ip_address) ? (string) $row->ip_address : (!empty($meta['ip']) ? (string) $meta['ip'] : ($isCurrent && $request ? (string) $request->ip() : null));
                        $ua = !empty($row->user_agent) ? (string) $row->user_agent : (!empty($meta['user_agent']) ? (string) $meta['user_agent'] : ($isCurrent && $request ? (string) $request->userAgent() : null));
                        $loggedInTs = !empty($meta['logged_in_at']) ? (int) $meta['logged_in_at'] : null;

                        $sessions[] = [
                            'raw_id' => $rawId,
                            'session_ref' => $this->hashSessionRef($rawId),
                            'display_id' => 'WEB-' . strtoupper(substr($rawId, 0, 8)),
                            'user_id' => $uid,
                            'ip_address' => $ip,
                            'device_detail' => $this->formatWebDeviceDetail($ua, $ip),
                            'logged_in_ts' => $loggedInTs,
                            'last_activity_ts' => $isCurrent ? max($lastAct, time()) : $lastAct,
                            'is_current' => $isCurrent,
                        ];
                    } else {
                        $guestCount++;
                    }
                }
            }
        }

        if (!$foundCurrent && $currentSessionId !== null && $currentSessionId !== '' && Auth::check()) {
            $meta = ($request && $request->hasSession()) ? $request->session()->get('_device_meta', []) : [];
            $ip = (is_array($meta) && !empty($meta['ip'])) ? (string) $meta['ip'] : ($request ? (string) $request->ip() : null);
            $ua = (is_array($meta) && !empty($meta['user_agent'])) ? (string) $meta['user_agent'] : ($request ? (string) $request->userAgent() : null);
            $loggedInTs = (is_array($meta) && !empty($meta['logged_in_at'])) ? (int) $meta['logged_in_at'] : time();

            $sessions[] = [
                'raw_id' => $currentSessionId,
                'session_ref' => $this->hashSessionRef($currentSessionId),
                'display_id' => 'WEB-' . strtoupper(substr($currentSessionId, 0, 8)),
                'user_id' => (int) Auth::id(),
                'ip_address' => $ip,
                'device_detail' => $this->formatWebDeviceDetail($ua, $ip),
                'logged_in_ts' => $loggedInTs,
                'last_activity_ts' => time(),
                'is_current' => true,
            ];
        }

        return [
            'driver' => $driver,
            'lifetime_minutes' => $lifetimeMinutes,
            'sessions' => $sessions,
            'guest_count' => $guestCount,
            'expired_count' => $expiredCount,
        ];
    }

    public function deleteWebSessionByRawId(string $rawId): bool
    {
        if (!preg_match('/^[A-Za-z0-9_-]{16,128}$/', $rawId)) {
            return false;
        }

        $driver = (string) config('session.driver', 'file');
        if ($driver === 'file') {
            $baseDir = realpath((string) config('session.files'));
            if ($baseDir === false) {
                return false;
            }
            $candidate = $baseDir . DIRECTORY_SEPARATOR . basename($rawId);
            $realCandidate = realpath($candidate);
            if ($realCandidate === false || dirname($realCandidate) !== $baseDir || !is_file($realCandidate)) {
                return false;
            }
            return @unlink($realCandidate);
        }

        if ($driver === 'database') {
            $table = (string) config('session.table', 'sessions');
            if (Schema::hasTable($table)) {
                return DB::table($table)->where('id', $rawId)->delete() > 0;
            }
        }

        return false;
    }

    public function buildSessionsPayload(?Request $request = null): array
    {
        $currentSessionId = ($request && $request->hasSession()) ? $request->session()->getId() : null;
        $webData = $this->collectActiveWebSessions($currentSessionId, $request);
        $webSessions = $webData['sessions'];

        $sanctumExpMin = config('sanctum.expiration');
        $activeTokens = DB::table('personal_access_tokens')
            ->where('tokenable_type', User::class)
            ->when($sanctumExpMin, function ($q) use ($sanctumExpMin) {
                $q->where('created_at', '>=', now()->subMinutes((int) $sanctumExpMin));
            })
            ->where(function ($q) {
                $q->whereNull('expires_at')->orWhere('expires_at', '>', now());
            })
            ->orderByDesc('last_used_at')
            ->orderByDesc('created_at')
            ->get();

        $sessionUserIds = collect($webSessions)->pluck('user_id')
            ->merge($activeTokens->pluck('tokenable_id'))
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values();

        $allUsers = User::withTrashed()
            ->with(['branches', 'studentProfile' => function ($q) {
                $q->withTrashed()->with('branch');
            }])
            ->where(function ($q) use ($sessionUserIds) {
                $q->whereNull('deleted_at');
                if ($sessionUserIds->isNotEmpty()) {
                    $q->orWhereIn('id', $sessionUserIds);
                }
            })
            ->get()
            ->keyBy('id');

        $webByUser = collect($webSessions)->groupBy('user_id');
        $apiByUser = $activeTokens->groupBy('tokenable_id');

        $resolveBranchName = function (?User $user): string {
            if (!$user) {
                return 'N/A';
            }
            $normRole = strtoupper(trim((string) ($user->role ?? '')));
            if ($normRole === 'SUPER_ADMIN') {
                return 'All Branches';
            }
            if ($normRole === 'SUB_ADMIN') {
                $names = $user->branches->pluck('name')->filter()->values();
                return $names->isNotEmpty() ? $names->implode(', ') : 'Unassigned';
            }
            return $user->studentProfile?->branch?->name ?? 'Unassigned';
        };

        $formatIst = function (?int $timestamp): string {
            if (!$timestamp) {
                return 'Offline';
            }
            return Carbon::createFromTimestamp($timestamp)->timezone('Asia/Kolkata')->format('d M Y, h:i A') . ' IST';
        };

        $usersList = [];
        $loggedInUsersCount = 0;
        $rememberMeCount = 0;

        foreach ($allUsers as $user) {
            $uWeb = $webByUser->get($user->id, collect());
            $uApi = $apiByUser->get($user->id, collect());
            $webCount = $uWeb->count();
            $mobileCount = $uApi->count();
            $deviceCount = $webCount + $mobileCount;
            $hasRemember = !empty($user->remember_token);
            $hasCurrent = $uWeb->contains(fn ($s) => !empty($s['is_current']));

            if ($deviceCount > 0) {
                $loggedInUsersCount++;
            }
            if ($hasRemember) {
                $rememberMeCount++;
            }

            $latestTs = 0;
            foreach ($uWeb as $ws) {
                $latestTs = max($latestTs, (int) ($ws['last_activity_ts'] ?? 0));
            }
            foreach ($uApi as $tk) {
                $tkTime = $tk->last_used_at ?: $tk->created_at;
                if ($tkTime) {
                    $latestTs = max($latestTs, Carbon::parse($tkTime)->timestamp);
                }
            }

            $usersList[] = [
                'user_id' => $user->id,
                'name' => $user->name,
                'email' => $user->email ?? 'N/A',
                'phone' => $user->phone ?? 'N/A',
                'role' => strtoupper(trim((string) ($user->role ?? ''))),
                'status' => $user->trashed() ? 'ARCHIVED' : strtoupper(trim((string) ($user->status ?? 'ACTIVE'))),
                'is_deleted' => $user->trashed(),
                'branch_name' => $resolveBranchName($user),
                'device_count' => $deviceCount,
                'web_count' => $webCount,
                'mobile_count' => $mobileCount,
                'has_remember_token' => $hasRemember,
                'has_current_session' => $hasCurrent,
                'last_active' => $latestTs > 0 ? $formatIst($latestTs) : 'Offline',
                'last_active_ts' => $latestTs,
            ];
        }

        usort($usersList, function ($a, $b) {
            if ($b['device_count'] !== $a['device_count']) {
                return $b['device_count'] <=> $a['device_count'];
            }
            if ($b['last_active_ts'] !== $a['last_active_ts']) {
                return $b['last_active_ts'] <=> $a['last_active_ts'];
            }
            return strcasecmp((string) $a['name'], (string) $b['name']);
        });

        $deviceCountByUser = [];
        foreach ($usersList as $uRow) {
            $deviceCountByUser[$uRow['user_id']] = $uRow['device_count'];
        }

        $sessionsList = [];

        foreach ($webSessions as $ws) {
            $u = $allUsers->get($ws['user_id']);
            $sessionsList[] = [
                'row_id' => 'web_' . $ws['session_ref'],
                'session_type' => 'web',
                'session_ref' => $ws['session_ref'],
                'display_id' => $ws['display_id'],
                'user_id' => $ws['user_id'],
                'user_name' => $u ? $u->name : ('User #' . $ws['user_id']),
                'user_contact' => $u ? ($u->email ?: ($u->phone ?: 'N/A')) : 'N/A',
                'user_role' => $u ? strtoupper(trim((string) ($u->role ?? 'UNKNOWN'))) : 'UNKNOWN',
                'user_status' => $u ? ($u->trashed() ? 'ARCHIVED' : strtoupper(trim((string) ($u->status ?? 'ACTIVE')))) : 'UNKNOWN',
                'branch_name' => $resolveBranchName($u),
                'user_device_count' => $deviceCountByUser[$ws['user_id']] ?? 1,
                'channel_label' => 'Web Admin Portal',
                'device_detail' => $ws['device_detail'],
                'created_at' => !empty($ws['logged_in_ts']) ? $formatIst((int) $ws['logged_in_ts']) : 'Active Web Session',
                'last_active' => $formatIst((int) $ws['last_activity_ts']),
                'last_active_ts' => (int) $ws['last_activity_ts'],
                'is_current' => (bool) $ws['is_current'],
            ];
        }

        foreach ($activeTokens as $tk) {
            $uid = (int) $tk->tokenable_id;
            $u = $allUsers->get($uid);
            $createdTs = $tk->created_at ? Carbon::parse($tk->created_at)->timestamp : 0;
            $lastUsedTs = $tk->last_used_at ? Carbon::parse($tk->last_used_at)->timestamp : $createdTs;

            $sessionsList[] = [
                'row_id' => 'api_' . $tk->id,
                'session_type' => 'api',
                'session_ref' => (string) $tk->id,
                'display_id' => 'TOKEN #' . $tk->id,
                'user_id' => $uid,
                'user_name' => $u ? $u->name : ('User #' . $uid),
                'user_contact' => $u ? ($u->phone ?: ($u->email ?: 'N/A')) : 'N/A',
                'user_role' => $u ? strtoupper(trim((string) ($u->role ?? 'UNKNOWN'))) : 'UNKNOWN',
                'user_status' => $u ? ($u->trashed() ? 'ARCHIVED' : strtoupper(trim((string) ($u->status ?? 'ACTIVE')))) : 'UNKNOWN',
                'branch_name' => $resolveBranchName($u),
                'user_device_count' => $deviceCountByUser[$uid] ?? 1,
                'channel_label' => 'Mobile App / API',
                'device_detail' => $this->formatApiTokenDetail($tk->name),
                'created_at' => $createdTs > 0 ? $formatIst($createdTs) : 'N/A',
                'last_active' => $lastUsedTs > 0 ? $formatIst($lastUsedTs) : 'Never Used',
                'last_active_ts' => $lastUsedTs,
                'is_current' => false,
            ];
        }

        usort($sessionsList, fn ($a, $b) => $b['last_active_ts'] <=> $a['last_active_ts']);

        $payload = [
            'summary' => [
                'total_active_sessions' => count($sessionsList),
                'logged_in_users' => $loggedInUsersCount,
                'total_users' => count($usersList),
                'web_sessions_count' => count($webSessions),
                'mobile_sessions_count' => $activeTokens->count(),
                'guest_sessions_count' => $webData['guest_count'],
                'expired_sessions_count' => $webData['expired_count'],
                'remember_me_users_count' => $rememberMeCount,
                'session_driver' => $webData['driver'],
                'session_lifetime_minutes' => $webData['lifetime_minutes'],
                'sanctum_expiration_minutes' => $sanctumExpMin ? (int) $sanctumExpMin : null,
                'server_time_ist' => now()->timezone('Asia/Kolkata')->format('d M Y, h:i:s A') . ' IST',
            ],
            'users' => $usersList,
            'sessions' => $sessionsList,
        ];

        $payload['data_hash'] = $this->computePayloadHash($payload);
        return $payload;
    }

    public function computePayloadHash(array $payload): string
    {
        $summary = $payload['summary'] ?? [];
        unset($summary['server_time_ist']);

        $users = array_map(function ($u) {
            unset($u['has_current_session']);
            return $u;
        }, $payload['users'] ?? []);

        $sessions = array_map(function ($s) {
            unset($s['is_current']);
            return $s;
        }, $payload['sessions'] ?? []);

        return hash('sha256', json_encode([
            'summary' => $summary,
            'users' => $users,
            'sessions' => $sessions,
        ]));
    }

    public function isReverbConfigured(): bool
    {
        return config('broadcasting.default') === 'reverb'
            && !empty(config('broadcasting.connections.reverb.key'))
            && !empty(config('broadcasting.connections.reverb.secret'))
            && !empty(config('broadcasting.connections.reverb.app_id'));
    }

    public function getClientReverbConfig(): array
    {
        $scheme = (string) config('reverb.client.scheme', 'https');
        return [
            'enabled' => $this->isReverbConfigured(),
            'key' => $this->isReverbConfigured() ? (string) config('broadcasting.connections.reverb.key') : '',
            'host' => (string) config('reverb.client.host', 'localhost'),
            'port' => (int) config('reverb.client.port', $scheme === 'https' ? 443 : 8080),
            'scheme' => $scheme,
            'force_tls' => $scheme === 'https',
        ];
    }

    public function hasActiveMonitorSubscribers(): ?bool
    {
        if (!$this->isReverbConfigured()) {
            return false;
        }

        try {
            $driver = Broadcast::driver('reverb');
            if (method_exists($driver, 'getPusher')) {
                $info = $driver->getPusher()->getChannelInfo('private-super-admin.sessions');
                if (is_object($info) && property_exists($info, 'occupied')) {
                    return (bool) $info->occupied;
                }
                if (is_array($info) && array_key_exists('occupied', $info)) {
                    return (bool) $info['occupied'];
                }
            }
        } catch (\Throwable $e) {
            return null;
        }

        return null;
    }

    public function broadcastSnapshot(?array $payload = null): bool
    {
        if (!$this->isReverbConfigured()) {
            return false;
        }

        try {
            $snapshot = $payload ?? $this->buildSessionsPayload();
            broadcast(new ActiveSessionsUpdated([
                'tick_only' => false,
                'server_time_ist' => $snapshot['summary']['server_time_ist'] ?? now()->timezone('Asia/Kolkata')->format('d M Y, h:i:s A') . ' IST',
                'data_hash' => $snapshot['data_hash'] ?? $this->computePayloadHash($snapshot),
                'data' => $snapshot,
            ]));
            return true;
        } catch (\Throwable $e) {
            Log::debug('Reverb sessions broadcast skipped: ' . $e->getMessage());
            return false;
        }
    }

    public function broadcastTick(string $dataHash): bool
    {
        if (!$this->isReverbConfigured()) {
            return false;
        }

        try {
            broadcast(new ActiveSessionsUpdated([
                'tick_only' => true,
                'server_time_ist' => now()->timezone('Asia/Kolkata')->format('d M Y, h:i:s A') . ' IST',
                'data_hash' => $dataHash,
            ]));
            return true;
        } catch (\Throwable $e) {
            Log::debug('Reverb sessions tick skipped: ' . $e->getMessage());
            return false;
        }
    }
}
