@extends('layouts.admin')

@section('title', 'Active Sessions & Device Control - Rudra Group PG')
@section('page_title', 'Active Sessions & Device Control')

@section('styles')
<style>
    #users-sessions-table .tabulator-cell,
    #live-sessions-table .tabulator-cell {
        padding: 11px 12px !important;
        white-space: normal !important;
        overflow: hidden !important;
        text-overflow: clip !important;
        word-break: break-word;
        line-height: 1.35;
    }
    #users-sessions-table .tabulator-header .tabulator-col,
    #live-sessions-table .tabulator-header .tabulator-col {
        padding: 10px 12px !important;
    }
    #users-sessions-table .tabulator-tableholder,
    #live-sessions-table .tabulator-tableholder {
        overflow-x: auto !important;
        -webkit-overflow-scrolling: touch;
    }
    #users-sessions-table .tabulator-tableholder::-webkit-scrollbar,
    #live-sessions-table .tabulator-tableholder::-webkit-scrollbar {
        height: 10px;
    }
</style>
@endsection

@section('content')
<div class="space-y-6">
    <!-- Top Banner & Global Controls -->
    <div class="bg-white dark:bg-slate-800 p-5 rounded-2xl border border-slate-200 dark:border-slate-700 shadow-xs flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div class="space-y-1">
            <div class="flex flex-wrap items-center gap-2">
                <h3 class="text-base font-bold text-slate-900 dark:text-slate-100 flex items-center gap-2">
                    <i class="fa-solid fa-shield-halved text-blue-600"></i> Live User Sessions &amp; Device Management
                </h3>
                <span class="text-[11px] font-bold px-2.5 py-0.5 rounded-full bg-emerald-100 text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-300">
                    Zero Data Loss Safe
                </span>
                <span id="ws-status-badge" class="text-[11px] font-bold px-2.5 py-0.5 rounded-full bg-blue-100 text-blue-700 dark:bg-blue-900/40 dark:text-blue-300 inline-flex items-center gap-1.5">
                    <span id="ws-status-dot" class="w-2 h-2 rounded-full bg-blue-500 animate-pulse"></span>
                    <span id="ws-status-text">{{ !empty($reverbConfig['enabled']) ? 'Connecting WebSocket...' : 'Live 1s Sync' }}</span>
                </span>
                <span class="text-[11px] font-semibold px-2.5 py-0.5 rounded-full bg-slate-100 text-slate-600 dark:bg-slate-700 dark:text-slate-300">
                    <i class="fa-regular fa-clock text-[10px] text-slate-400 mr-1"></i>
                    Live Sync: <span id="sessions-last-synced">{{ $summary['server_time_ist'] ?? '' }}</span>
                </span>
            </div>
            <p class="text-xs text-slate-500 dark:text-slate-400">
                100% live 1-second real-time stream from active encrypted session store (<span class="font-mono font-semibold">{{ $summary['session_driver'] }}</span>) &amp; Sanctum token table. Killing a session only signs out that device — user, resident, KYC, and payment records are never modified or deleted.
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2.5 shrink-0">
            <label class="inline-flex items-center gap-1.5 px-3 py-2 text-xs font-semibold rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-900 text-slate-600 dark:text-slate-300 cursor-pointer select-none">
                <input type="checkbox" id="auto-refresh-toggle" checked class="rounded border-slate-300 text-blue-600 focus:ring-blue-500">
                <span>Live 1s Updates</span>
            </label>
            <button type="button" id="refresh-sessions-btn"
                    class="px-4 py-2.5 text-xs font-bold rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-900 text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-700 transition-all flex items-center gap-2 cursor-pointer">
                <i class="fa-solid fa-rotate" id="refresh-sessions-icon"></i> Refresh Live
            </button>
        </div>
    </div>

    <!-- KPI Metric Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
        <div class="bg-white dark:bg-slate-800 rounded-2xl p-5 border border-slate-200 dark:border-slate-700 shadow-xs">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Open Sessions / Devices</p>
                    <h3 id="kpi-total-sessions" class="text-2xl font-extrabold text-slate-900 dark:text-white mt-1.5">{{ $summary['total_active_sessions'] }}</h3>
                </div>
                <div class="bg-blue-50 dark:bg-blue-900/40 text-blue-600 dark:text-blue-400 p-3 rounded-2xl">
                    <i class="fa-solid fa-laptop-code text-xl"></i>
                </div>
            </div>
            <div class="mt-3 text-xs font-semibold text-slate-500 dark:text-slate-400">
                Combined active Web &amp; App sessions
            </div>
        </div>

        <div class="bg-white dark:bg-slate-800 rounded-2xl p-5 border border-slate-200 dark:border-slate-700 shadow-xs">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Users Logged In</p>
                    <h3 class="text-2xl font-extrabold text-emerald-600 dark:text-emerald-400 mt-1.5">
                        <span id="kpi-logged-in-users">{{ $summary['logged_in_users'] }}</span>
                        <span class="text-sm font-semibold text-slate-400">/ <span id="kpi-total-users">{{ $summary['total_users'] }}</span></span>
                    </h3>
                </div>
                <div class="bg-emerald-50 dark:bg-emerald-900/40 text-emerald-600 dark:text-emerald-400 p-3 rounded-2xl">
                    <i class="fa-solid fa-users text-xl"></i>
                </div>
            </div>
            <div class="mt-3 text-xs font-semibold text-emerald-700 dark:text-emerald-400">
                Unique accounts with 1+ active device
            </div>
        </div>

        <div class="bg-white dark:bg-slate-800 rounded-2xl p-5 border border-slate-200 dark:border-slate-700 shadow-xs">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Web Admin Sessions</p>
                    <h3 id="kpi-web-sessions" class="text-2xl font-extrabold text-indigo-600 dark:text-indigo-400 mt-1.5">{{ $summary['web_sessions_count'] }}</h3>
                </div>
                <div class="bg-indigo-50 dark:bg-indigo-900/40 text-indigo-600 dark:text-indigo-400 p-3 rounded-2xl">
                    <i class="fa-solid fa-globe text-xl"></i>
                </div>
            </div>
            <div class="mt-3 text-xs font-semibold text-slate-500 dark:text-slate-400">
                Guests: <span id="kpi-guest-sessions">{{ $summary['guest_sessions_count'] }}</span> • Remember-Me: <span id="kpi-remember-users">{{ $summary['remember_me_users_count'] }}</span>
            </div>
        </div>

        <div class="bg-white dark:bg-slate-800 rounded-2xl p-5 border border-slate-200 dark:border-slate-700 shadow-xs">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Mobile App / API</p>
                    <h3 id="kpi-mobile-sessions" class="text-2xl font-extrabold text-amber-600 dark:text-amber-400 mt-1.5">{{ $summary['mobile_sessions_count'] }}</h3>
                </div>
                <div class="bg-amber-50 dark:bg-amber-900/40 text-amber-600 dark:text-amber-400 p-3 rounded-2xl">
                    <i class="fa-solid fa-mobile-screen text-xl"></i>
                </div>
            </div>
            <div class="mt-3 text-xs font-semibold text-slate-500 dark:text-slate-400">
                Active Sanctum tokens ({{ $summary['sanctum_expiration_minutes'] ? round($summary['sanctum_expiration_minutes'] / 1440) . 'd' : 'no' }} expiry)
            </div>
        </div>
    </div>

    <!-- Section 1: All Users & Number of Logged-In Devices -->
    <div class="bg-white dark:bg-slate-800 p-6 rounded-2xl border border-slate-200 dark:border-slate-700 shadow-xs">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-3 mb-4">
            <div>
                <h4 class="text-base font-bold text-slate-900 dark:text-slate-100 flex items-center gap-2">
                    <i class="fa-solid fa-id-badge text-blue-600"></i> All Users &amp; Logged-In Devices
                </h4>
                <p class="text-xs text-slate-500 dark:text-slate-400">Shows every user account, total number of devices currently logged in, and one-click Log Out All per user.</p>
            </div>
            <button type="button" id="export-users-sessions-csv"
                    class="border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-700 text-xs font-semibold px-4 py-2 rounded-xl transition-all flex items-center justify-center gap-2 cursor-pointer">
                <i class="fa-solid fa-file-csv"></i> Export Users CSV
            </button>
        </div>

        <div class="flex flex-col sm:flex-row flex-wrap items-stretch sm:items-center gap-3 mb-4">
            <div class="relative w-full sm:w-80">
                <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                    <i class="fa-solid fa-magnifying-glass text-xs"></i>
                </span>
                <input type="text" id="users-search"
                       class="w-full pl-9 pr-8 py-2 bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-xl text-xs font-medium focus:outline-none focus:ring-2 focus:ring-blue-500 text-slate-900 dark:text-slate-100 placeholder-slate-400"
                       placeholder="Search name, email, phone, branch...">
                <button type="button" id="users-search-clear" class="hidden absolute inset-y-0 right-0 pr-3 items-center text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 cursor-pointer" title="Clear search">
                    <i class="fa-solid fa-xmark text-xs"></i>
                </button>
            </div>

            <div class="relative">
                <select id="users-role-filter"
                        class="appearance-none w-full sm:w-auto pl-3.5 pr-9 py-2 bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-xl text-xs font-semibold text-slate-700 dark:text-slate-200 focus:outline-none focus:ring-2 focus:ring-blue-500 cursor-pointer">
                    <option value="">All Roles</option>
                    <option value="SUPER_ADMIN">Super Admin</option>
                    <option value="SUB_ADMIN">Sub Admin</option>
                    <option value="STUDENT">Student / Resident</option>
                </select>
                <span class="pointer-events-none absolute inset-y-0 right-0 pr-3 flex items-center text-slate-400">
                    <i class="fa-solid fa-chevron-down text-[10px]"></i>
                </span>
            </div>

            <div class="relative">
                <select id="users-device-filter"
                        class="appearance-none w-full sm:w-auto pl-3.5 pr-9 py-2 bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-xl text-xs font-semibold text-slate-700 dark:text-slate-200 focus:outline-none focus:ring-2 focus:ring-blue-500 cursor-pointer">
                    <option value="">All Users</option>
                    <option value="ONLINE">Logged In Only (1+ Devices)</option>
                    <option value="MULTI">Multi-Device (2+ Devices)</option>
                    <option value="OFFLINE">Offline (0 Devices)</option>
                    <option value="REMEMBER">Remember-Me Active</option>
                </select>
                <span class="pointer-events-none absolute inset-y-0 right-0 pr-3 flex items-center text-slate-400">
                    <i class="fa-solid fa-chevron-down text-[10px]"></i>
                </span>
            </div>

            <div class="relative">
                <select id="users-branch-filter"
                        class="appearance-none w-full sm:w-auto pl-3.5 pr-9 py-2 bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-xl text-xs font-semibold text-slate-700 dark:text-slate-200 focus:outline-none focus:ring-2 focus:ring-blue-500 cursor-pointer">
                    <option value="">All Branches</option>
                </select>
                <span class="pointer-events-none absolute inset-y-0 right-0 pr-3 flex items-center text-slate-400">
                    <i class="fa-solid fa-chevron-down text-[10px]"></i>
                </span>
            </div>

            <div class="flex items-center gap-2 sm:ml-auto">
                <span id="users-filter-count" class="text-xs font-semibold text-slate-500 dark:text-slate-400 bg-slate-100 dark:bg-slate-900 px-3 py-1.5 rounded-xl border border-slate-200 dark:border-slate-700 whitespace-nowrap">
                    Showing {{ count($usersSessions) }} of {{ count($usersSessions) }} users
                </span>
                <button type="button" id="users-reset-filters-btn"
                        class="hidden px-3 py-1.5 text-xs font-bold text-rose-600 dark:text-rose-400 bg-rose-50 dark:bg-rose-900/30 hover:bg-rose-100 dark:hover:bg-rose-900/50 border border-rose-200 dark:border-rose-800 rounded-xl transition-colors cursor-pointer items-center gap-1 whitespace-nowrap">
                    <i class="fa-solid fa-rotate-left"></i> Reset
                </button>
            </div>
        </div>

        <div id="users-sessions-table"></div>
    </div>

    <!-- Section 2: All Individual Active Sessions -->
    <div id="live-sessions-section" class="bg-white dark:bg-slate-800 p-6 rounded-2xl border border-slate-200 dark:border-slate-700 shadow-xs">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-3 mb-4">
            <div>
                <h4 class="text-base font-bold text-slate-900 dark:text-slate-100 flex items-center gap-2">
                    <i class="fa-solid fa-tower-broadcast text-emerald-500"></i> All Individual Open Sessions
                </h4>
                <p class="text-xs text-slate-500 dark:text-slate-400">Kill any individual web browser session or mobile app device token, or log out all devices for that user.</p>
            </div>
            <div class="flex items-center gap-2">
                <div id="selected-user-chip" class="hidden items-center gap-2 px-3 py-1.5 rounded-xl bg-blue-50 dark:bg-blue-900/40 border border-blue-200 dark:border-blue-800 text-xs font-bold text-blue-700 dark:text-blue-300">
                    <span>Filtered: <span id="selected-user-chip-name"></span></span>
                    <button type="button" id="clear-user-filter-btn" class="text-blue-500 hover:text-rose-500 cursor-pointer" title="Clear user filter">
                        <i class="fa-solid fa-xmark"></i>
                    </button>
                </div>
                <button type="button" id="export-live-sessions-csv"
                        class="border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-700 text-xs font-semibold px-4 py-2 rounded-xl transition-all flex items-center justify-center gap-2 cursor-pointer">
                    <i class="fa-solid fa-file-csv"></i> Export Sessions CSV
                </button>
            </div>
        </div>

        <div class="flex flex-col sm:flex-row flex-wrap items-stretch sm:items-center gap-3 mb-4">
            <div class="relative w-full sm:w-80">
                <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                    <i class="fa-solid fa-magnifying-glass text-xs"></i>
                </span>
                <input type="text" id="sessions-search"
                       class="w-full pl-9 pr-8 py-2 bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-xl text-xs font-medium focus:outline-none focus:ring-2 focus:ring-blue-500 text-slate-900 dark:text-slate-100 placeholder-slate-400"
                       placeholder="Search user, session ID, phone, device...">
                <button type="button" id="sessions-search-clear" class="hidden absolute inset-y-0 right-0 pr-3 items-center text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 cursor-pointer" title="Clear search">
                    <i class="fa-solid fa-xmark text-xs"></i>
                </button>
            </div>

            <div class="relative">
                <select id="sessions-channel-filter"
                        class="appearance-none w-full sm:w-auto pl-3.5 pr-9 py-2 bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-xl text-xs font-semibold text-slate-700 dark:text-slate-200 focus:outline-none focus:ring-2 focus:ring-blue-500 cursor-pointer">
                    <option value="">All Channels</option>
                    <option value="web">Web Admin Portal</option>
                    <option value="api">Mobile App / API</option>
                </select>
                <span class="pointer-events-none absolute inset-y-0 right-0 pr-3 flex items-center text-slate-400">
                    <i class="fa-solid fa-chevron-down text-[10px]"></i>
                </span>
            </div>

            <div class="relative">
                <select id="sessions-role-filter"
                        class="appearance-none w-full sm:w-auto pl-3.5 pr-9 py-2 bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-xl text-xs font-semibold text-slate-700 dark:text-slate-200 focus:outline-none focus:ring-2 focus:ring-blue-500 cursor-pointer">
                    <option value="">All Roles</option>
                    <option value="SUPER_ADMIN">Super Admin</option>
                    <option value="SUB_ADMIN">Sub Admin</option>
                    <option value="STUDENT">Student / Resident</option>
                </select>
                <span class="pointer-events-none absolute inset-y-0 right-0 pr-3 flex items-center text-slate-400">
                    <i class="fa-solid fa-chevron-down text-[10px]"></i>
                </span>
            </div>

            <div class="flex items-center gap-2 sm:ml-auto">
                <span id="sessions-filter-count" class="text-xs font-semibold text-slate-500 dark:text-slate-400 bg-slate-100 dark:bg-slate-900 px-3 py-1.5 rounded-xl border border-slate-200 dark:border-slate-700 whitespace-nowrap">
                    Showing {{ count($activeSessions) }} of {{ count($activeSessions) }} sessions
                </span>
                <button type="button" id="sessions-reset-filters-btn"
                        class="hidden px-3 py-1.5 text-xs font-bold text-rose-600 dark:text-rose-400 bg-rose-50 dark:bg-rose-900/30 hover:bg-rose-100 dark:hover:bg-rose-900/50 border border-rose-200 dark:border-rose-800 rounded-xl transition-colors cursor-pointer items-center gap-1 whitespace-nowrap">
                    <i class="fa-solid fa-rotate-left"></i> Reset
                </button>
            </div>
        </div>

        <div id="live-sessions-table"></div>
    </div>
</div>
@endsection

@section('scripts')
<script src="https://cdn.jsdelivr.net/npm/pusher-js@8.3.0/dist/web/pusher.min.js"></script>
<script>
    var allUsersData = @json($usersSessions);
    var allSessionsData = @json($activeSessions);
    var lastDataHash = @json($initialDataHash ?? '');
    var currentSessionRef = @json($currentSessionRef ?? '');
    var reverbConfig = @json($reverbConfig ?? ['enabled' => false]);
    var selectedSessionUserId = null;
    var usersTableReady = false;
    var sessionsTableReady = false;
    var wsConnected = false;
    var fallbackTimer = null;
    var isFetchInFlight = false;
    var pusherClient = null;

    function normalizeRole(role) {
        return String(role || '').trim().toUpperCase();
    }

    function roleBadgeHtml(role) {
        var r = normalizeRole(role);
        if (r === "SUPER_ADMIN") {
            return '<span class="bg-purple-100 text-purple-800 dark:bg-purple-900/40 dark:text-purple-300 text-[11px] font-bold px-2 py-0.5 rounded-full whitespace-nowrap inline-block">Super Admin</span>';
        } else if (r === "SUB_ADMIN") {
            return '<span class="bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-300 text-[11px] font-bold px-2 py-0.5 rounded-full whitespace-nowrap inline-block">Sub Admin</span>';
        } else if (r === "STUDENT") {
            return '<span class="bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300 text-[11px] font-bold px-2 py-0.5 rounded-full whitespace-nowrap inline-block">Resident</span>';
        }
        return '<span class="bg-slate-100 text-slate-700 text-[11px] font-bold px-2 py-0.5 rounded-full whitespace-nowrap inline-block">' + escHtml(role || 'Unknown') + '</span>';
    }

    function deviceCountBadgeHtml(count, webCount, mobileCount) {
        var n = Number(count || 0);
        var cls = n >= 2
            ? 'bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300'
            : (n === 1
                ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300'
                : 'bg-slate-100 text-slate-500 dark:bg-slate-800 dark:text-slate-400');
        var label = n === 1 ? '1 Device' : (n + ' Devices');
        var html = '<span class="' + cls + ' text-[11px] font-extrabold px-2 py-0.5 rounded-full inline-flex items-center gap-1 whitespace-nowrap"><i class="fa-solid fa-laptop"></i> ' + escHtml(label) + '</span>';
        if (n > 0 && (webCount !== undefined || mobileCount !== undefined)) {
            var parts = [];
            if (Number(webCount || 0) > 0) parts.push(Number(webCount) + ' Web');
            if (Number(mobileCount || 0) > 0) parts.push(Number(mobileCount) + ' App');
            if (parts.length > 0) {
                html += '<div class="text-[10px] text-slate-500 dark:text-slate-400 mt-0.5 font-semibold">' + escHtml(parts.join(' • ')) + '</div>';
            }
        }
        return html;
    }

    function formatCompactDateTime(val) {
        if (!val || val === "Offline") {
            return '<span class="text-xs text-slate-400 italic">Offline</span>';
        }
        var parts = String(val).split(',');
        if (parts.length >= 2) {
            return '<div class="text-xs font-semibold text-slate-800 dark:text-slate-200 whitespace-nowrap">' + escHtml(parts[0].trim()) + '</div>'
                + '<div class="text-[11px] text-slate-500 dark:text-slate-400 whitespace-nowrap">' + escHtml(parts.slice(1).join(',').trim()) + '</div>';
        }
        return '<span class="text-xs font-medium text-slate-700 dark:text-slate-300">' + escHtml(val) + '</span>';
    }

    var usersTable = new Tabulator("#users-sessions-table", {
        data: allUsersData,
        layout: "fitColumns",
        pagination: "local",
        paginationSize: 10,
        paginationSizeSelector: [10, 20, 50, 100],
        paginationCounter: "rows",
        placeholder: "No users found",
        columns: [
            {title: "User", field: "name", minWidth: 165, widthGrow: 2.2, formatter: function(cell){
                var row = cell.getRow().getData();
                var contact = row.email && row.email !== "N/A" ? row.email : (row.phone || "N/A");
                var extra = row.is_deleted
                    ? ' <span class="px-1.5 py-0.5 rounded bg-amber-100 text-amber-800 text-[10px] font-bold">Archived</span>'
                    : (row.status !== "ACTIVE" ? ' <span class="px-1.5 py-0.5 rounded bg-rose-100 text-rose-700 text-[10px] font-bold">' + escHtml(row.status) + '</span>' : '');
                return '<div class="min-w-0"><div class="font-bold text-slate-900 dark:text-slate-100 break-words">' + escHtml(row.name) + extra + '</div>'
                    + '<div class="text-[11px] text-slate-500 dark:text-slate-400 break-all">' + escHtml(contact) + (row.phone && row.phone !== "N/A" && row.email !== "N/A" ? ' • ' + escHtml(row.phone) : '') + '</div></div>';
            }},
            {title: "Role", field: "role", minWidth: 106, widthGrow: 0.9, formatter: function(cell){
                return roleBadgeHtml(cell.getValue());
            }},
            {title: "Branch", field: "branch_name", minWidth: 95, widthGrow: 1, formatter: function(cell){
                return '<span class="text-xs font-medium text-slate-700 dark:text-slate-300">' + escHtml(cell.getValue() || 'N/A') + '</span>';
            }},
            {title: "Devices", field: "device_count", minWidth: 116, widthGrow: 1, sorter: "number", formatter: function(cell){
                var row = cell.getRow().getData();
                return deviceCountBadgeHtml(row.device_count, row.web_count, row.mobile_count);
            }},
            {title: "Remember", field: "has_remember_token", minWidth: 82, widthGrow: 0.7, formatter: function(cell){
                return cell.getValue()
                    ? '<span class="bg-blue-100 text-blue-700 dark:bg-blue-900/40 dark:text-blue-300 text-[11px] font-bold px-2 py-0.5 rounded-full whitespace-nowrap">Active</span>'
                    : '<span class="text-slate-400 text-xs">No</span>';
            }},
            {title: "Last Active", field: "last_active", minWidth: 108, widthGrow: 1, formatter: function(cell){
                return formatCompactDateTime(cell.getValue());
            }},
            {title: "Actions", field: "user_id", minWidth: 172, widthGrow: 1.5, hozAlign: "left", headerSort: false, formatter: function(cell){
                var row = cell.getRow().getData();
                var canLogout = Number(row.device_count || 0) > 0 || !!row.has_remember_token;
                var viewBtn = '<button type="button" class="view-user-sessions-btn bg-slate-100 hover:bg-slate-200 dark:bg-slate-700 dark:hover:bg-slate-600 text-slate-700 dark:text-slate-100 text-[11px] font-semibold px-2.5 py-1.5 rounded-lg transition-colors cursor-pointer whitespace-nowrap"><i class="fa-solid fa-eye mr-1"></i>Sessions</button>';
                var logoutBtn = canLogout
                    ? '<button type="button" class="logout-user-all-btn bg-rose-600 hover:bg-rose-700 text-white text-[11px] font-semibold px-2.5 py-1.5 rounded-lg transition-colors cursor-pointer whitespace-nowrap"><i class="fa-solid fa-right-from-bracket mr-1"></i>Log Out All</button>'
                    : '<span class="text-[11px] text-slate-400 italic px-1">Offline</span>';
                return '<div class="flex items-center gap-1.5 flex-wrap">' + viewBtn + logoutBtn + '</div>';
            }, cellClick: function(e, cell){
                var row = cell.getRow().getData();
                if (e.target.closest('.logout-user-all-btn')) {
                    confirmLogoutUserAll(row.user_id, row.name, row.device_count, row.has_current_session);
                } else if (e.target.closest('.view-user-sessions-btn')) {
                    filterSessionsByUser(row.user_id, row.name);
                }
            }}
        ]
    });

    var sessionsTable = new Tabulator("#live-sessions-table", {
        data: allSessionsData,
        layout: "fitColumns",
        pagination: "local",
        paginationSize: 15,
        paginationSizeSelector: [10, 15, 25, 50, 100],
        paginationCounter: "rows",
        placeholder: "No Active Open Sessions Found",
        columns: [
            {title: "Session", field: "display_id", minWidth: 112, widthGrow: 1, formatter: function(cell){
                var row = cell.getRow().getData();
                var currentTag = row.is_current
                    ? '<div class="mt-1"><span class="bg-emerald-100 text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-300 text-[10px] font-bold px-2 py-0.5 rounded-full whitespace-nowrap"><i class="fa-solid fa-circle-check mr-0.5"></i> Current</span></div>'
                    : '';
                return '<code class="bg-slate-100 dark:bg-slate-800 text-slate-800 dark:text-slate-200 px-1.5 py-0.5 rounded text-[11px] font-mono border border-slate-200 dark:border-slate-700 whitespace-nowrap">' + escHtml(cell.getValue()) + '</code>' + currentTag;
            }},
            {title: "User", field: "user_name", minWidth: 150, widthGrow: 1.8, formatter: function(cell){
                var row = cell.getRow().getData();
                return '<div class="min-w-0"><div class="font-bold text-slate-900 dark:text-slate-100 break-words">' + escHtml(row.user_name) + '</div>'
                    + '<div class="text-[11px] text-slate-500 dark:text-slate-400 break-all">' + escHtml(row.user_contact) + ' • ' + escHtml(row.branch_name || 'N/A') + '</div></div>';
            }},
            {title: "Role", field: "user_role", minWidth: 104, widthGrow: 0.8, formatter: function(cell){
                return roleBadgeHtml(cell.getValue());
            }},
            {title: "Devices", field: "user_device_count", minWidth: 108, widthGrow: 0.8, sorter: "number", formatter: function(cell){
                return deviceCountBadgeHtml(cell.getValue());
            }},
            {title: "Channel / Device", field: "channel_label", minWidth: 140, widthGrow: 1.5, formatter: function(cell){
                var row = cell.getRow().getData();
                var icon = row.session_type === "web"
                    ? '<i class="fa-solid fa-globe text-indigo-500 mr-1"></i>'
                    : '<i class="fa-solid fa-mobile-screen-button text-amber-500 mr-1"></i>';
                return '<div class="min-w-0"><div class="text-xs font-bold text-slate-800 dark:text-slate-200 whitespace-nowrap">' + icon + escHtml(row.channel_label) + '</div>'
                    + '<div class="text-[11px] text-slate-500 dark:text-slate-400 break-words">' + escHtml(row.device_detail) + '</div></div>';
            }},
            {title: "Last Activity", field: "last_active", minWidth: 114, widthGrow: 1.1, formatter: function(cell){
                var row = cell.getRow().getData();
                var subLine = row.session_type === "api"
                    ? ('Created: ' + (row.created_at || 'N/A'))
                    : (row.created_at && row.created_at !== 'Active Web Session'
                        ? ('In: ' + row.created_at)
                        : 'Timeout: {{ $summary['session_lifetime_minutes'] }}m');
                return '<div>' + formatCompactDateTime(row.last_active)
                    + '<div class="text-[10px] text-slate-400 mt-0.5">' + escHtml(subLine) + '</div></div>';
            }},
            {title: "Actions", field: "row_id", minWidth: 170, widthGrow: 1.5, headerSort: false, formatter: function(cell){
                var row = cell.getRow().getData();
                var killBtn = row.is_current
                    ? '<span class="bg-slate-100 dark:bg-slate-800 text-slate-500 dark:text-slate-400 text-[11px] font-bold px-2 py-1.5 rounded-lg border border-slate-200 dark:border-slate-700 whitespace-nowrap"><i class="fa-solid fa-shield mr-1"></i>Current Tab</span>'
                    : '<button type="button" class="kill-single-session-btn bg-rose-600 hover:bg-rose-700 text-white text-[11px] font-bold px-2.5 py-1.5 rounded-lg transition-colors cursor-pointer whitespace-nowrap"><i class="fa-solid fa-skull-crossbones mr-1"></i>Kill</button>';
                var logoutUserBtn = '<button type="button" class="logout-this-user-btn bg-amber-500 hover:bg-amber-600 text-white text-[11px] font-bold px-2.5 py-1.5 rounded-lg transition-colors cursor-pointer whitespace-nowrap"><i class="fa-solid fa-right-from-bracket mr-1"></i>Log Out All</button>';
                return '<div class="flex items-center gap-1.5 flex-wrap">' + killBtn + logoutUserBtn + '</div>';
            }, cellClick: function(e, cell){
                var row = cell.getRow().getData();
                if (e.target.closest('.kill-single-session-btn')) {
                    confirmKillSingleSession(row);
                } else if (e.target.closest('.logout-this-user-btn')) {
                    confirmLogoutUserAll(row.user_id, row.user_name, row.user_device_count, row.is_current);
                }
            }}
        ]
    });

    usersTable.on("tableBuilt", function() {
        usersTableReady = true;
        populateBranchFilterOptions(allUsersData);
        applyUsersFilters(false);
    });

    sessionsTable.on("tableBuilt", function() {
        sessionsTableReady = true;
        applySessionsFilters(false);
    });

    function populateBranchFilterOptions(usersList) {
        var select = document.getElementById("users-branch-filter");
        if (!select) return;
        var currentVal = select.value;
        var branchSet = {};
        (usersList || []).forEach(function(u) {
            var b = String(u.branch_name || '').trim();
            if (b && b !== 'N/A') branchSet[b] = true;
        });
        var branches = Object.keys(branchSet).sort(function(a, b) { return a.localeCompare(b); });
        select.innerHTML = '<option value="">All Branches</option>';
        branches.forEach(function(b) {
            var opt = document.createElement('option');
            opt.value = b;
            opt.textContent = b;
            select.appendChild(opt);
        });
        if (currentVal && branchSet[currentVal]) {
            select.value = currentVal;
        }
    }

    function getFilteredUsers(sourceList) {
        var searchVal = (document.getElementById("users-search").value || "").toLowerCase().trim();
        var roleVal = normalizeRole(document.getElementById("users-role-filter").value);
        var devVal = document.getElementById("users-device-filter").value;
        var branchVal = (document.getElementById("users-branch-filter").value || "").trim();

        return (sourceList || []).filter(function(data) {
            if (searchVal) {
                var hay = ((data.name || "") + " " + (data.email || "") + " " + (data.phone || "") + " " + (data.branch_name || "") + " " + (data.role || "") + " " + (data.status || "")).toLowerCase();
                if (!hay.includes(searchVal)) return false;
            }
            if (roleVal && normalizeRole(data.role) !== roleVal) return false;
            if (branchVal && String(data.branch_name || "").trim() !== branchVal) return false;
            if (devVal === "ONLINE" && Number(data.device_count || 0) < 1) return false;
            if (devVal === "MULTI" && Number(data.device_count || 0) < 2) return false;
            if (devVal === "OFFLINE" && Number(data.device_count || 0) > 0) return false;
            if (devVal === "REMEMBER" && !data.has_remember_token) return false;
            return true;
        });
    }

    function applyUsersFilters(preservePage) {
        var searchInput = document.getElementById("users-search");
        var searchVal = (searchInput.value || "").trim();
        var roleVal = document.getElementById("users-role-filter").value;
        var devVal = document.getElementById("users-device-filter").value;
        var branchVal = document.getElementById("users-branch-filter").value;

        var clearSearchBtn = document.getElementById("users-search-clear");
        if (clearSearchBtn) {
            clearSearchBtn.classList.toggle("hidden", !searchVal);
            clearSearchBtn.classList.toggle("flex", !!searchVal);
        }

        var hasAnyFilter = !!(searchVal || roleVal || devVal || branchVal);
        var resetBtn = document.getElementById("users-reset-filters-btn");
        if (resetBtn) {
            resetBtn.classList.toggle("hidden", !hasAnyFilter);
            resetBtn.classList.toggle("inline-flex", hasAnyFilter);
        }

        var filtered = getFilteredUsers(allUsersData);
        var countBadge = document.getElementById("users-filter-count");
        if (countBadge) {
            countBadge.textContent = "Showing " + filtered.length + " of " + allUsersData.length + " users";
        }

        if (!usersTableReady) return;
        setTableDataPreservingScroll(usersTable, "#users-sessions-table", filtered, preservePage);
    }

    function setTableDataPreservingScroll(tableInstance, tableSelector, rows, preservePage) {
        var holder = document.querySelector ? document.querySelector(tableSelector + " .tabulator-tableholder") : null;
        var savedLeft = (preservePage && holder) ? holder.scrollLeft : 0;
        var savedTop = (preservePage && holder) ? holder.scrollTop : 0;
        var prevPage = preservePage ? (tableInstance.getPage() || 1) : 1;

        tableInstance.setData(rows).then(function() {
            var maxPage = tableInstance.getPageMax() || 1;
            var targetPage = Math.min(prevPage, maxPage);
            var pagePromise = (tableInstance.getPage() !== targetPage) ? Promise.resolve(tableInstance.setPage(targetPage)) : Promise.resolve();
            return pagePromise.then(function() {
                if (preservePage && (savedLeft > 0 || savedTop > 0)) {
                    var restore = function() {
                        var h = document.querySelector ? document.querySelector(tableSelector + " .tabulator-tableholder") : null;
                        if (h) {
                            h.scrollLeft = savedLeft;
                            h.scrollTop = savedTop;
                        }
                    };
                    if (typeof requestAnimationFrame === "function") {
                        requestAnimationFrame(restore);
                    } else {
                        restore();
                    }
                }
            });
        });
    }

    function getFilteredSessions(sourceList) {
        var searchVal = (document.getElementById("sessions-search").value || "").toLowerCase().trim();
        var channelVal = document.getElementById("sessions-channel-filter").value;
        var roleVal = normalizeRole(document.getElementById("sessions-role-filter").value);

        return (sourceList || []).filter(function(data) {
            if (selectedSessionUserId !== null && Number(data.user_id) !== Number(selectedSessionUserId)) {
                return false;
            }
            if (searchVal) {
                var hay = ((data.user_name || "") + " " + (data.user_contact || "") + " " + (data.display_id || "") + " " + (data.branch_name || "") + " " + (data.device_detail || "") + " " + (data.channel_label || "")).toLowerCase();
                if (!hay.includes(searchVal)) return false;
            }
            if (channelVal && String(data.session_type || "").toLowerCase() !== channelVal) return false;
            if (roleVal && normalizeRole(data.user_role) !== roleVal) return false;
            return true;
        });
    }

    function applySessionsFilters(preservePage) {
        var searchVal = (document.getElementById("sessions-search").value || "").trim();
        var channelVal = document.getElementById("sessions-channel-filter").value;
        var roleVal = document.getElementById("sessions-role-filter").value;

        var clearSearchBtn = document.getElementById("sessions-search-clear");
        if (clearSearchBtn) {
            clearSearchBtn.classList.toggle("hidden", !searchVal);
            clearSearchBtn.classList.toggle("flex", !!searchVal);
        }

        var hasAnyFilter = !!(searchVal || channelVal || roleVal || selectedSessionUserId !== null);
        var resetBtn = document.getElementById("sessions-reset-filters-btn");
        if (resetBtn) {
            resetBtn.classList.toggle("hidden", !hasAnyFilter);
            resetBtn.classList.toggle("inline-flex", hasAnyFilter);
        }

        var filtered = getFilteredSessions(allSessionsData);
        var countBadge = document.getElementById("sessions-filter-count");
        if (countBadge) {
            countBadge.textContent = "Showing " + filtered.length + " of " + allSessionsData.length + " sessions";
        }

        if (!sessionsTableReady) return;
        setTableDataPreservingScroll(sessionsTable, "#live-sessions-table", filtered, preservePage);
    }

    function filterSessionsByUser(userId, userName) {
        selectedSessionUserId = userId;
        var chip = document.getElementById("selected-user-chip");
        document.getElementById("selected-user-chip-name").textContent = userName;
        chip.classList.remove("hidden");
        chip.classList.add("inline-flex");
        applySessionsFilters(false);
        document.getElementById("live-sessions-section").scrollIntoView({ behavior: "smooth", block: "start" });
    }

    function clearSelectedUserChip() {
        selectedSessionUserId = null;
        var chip = document.getElementById("selected-user-chip");
        chip.classList.add("hidden");
        chip.classList.remove("inline-flex");
    }

    document.getElementById("clear-user-filter-btn").addEventListener("click", function() {
        clearSelectedUserChip();
        applySessionsFilters(false);
    });

    document.getElementById("users-search").addEventListener("input", function() { applyUsersFilters(false); });
    document.getElementById("users-search-clear").addEventListener("click", function() {
        document.getElementById("users-search").value = "";
        applyUsersFilters(false);
    });
    document.getElementById("users-role-filter").addEventListener("change", function() { applyUsersFilters(false); });
    document.getElementById("users-device-filter").addEventListener("change", function() { applyUsersFilters(false); });
    document.getElementById("users-branch-filter").addEventListener("change", function() { applyUsersFilters(false); });
    document.getElementById("users-reset-filters-btn").addEventListener("click", function() {
        document.getElementById("users-search").value = "";
        document.getElementById("users-role-filter").value = "";
        document.getElementById("users-device-filter").value = "";
        document.getElementById("users-branch-filter").value = "";
        applyUsersFilters(false);
    });

    document.getElementById("sessions-search").addEventListener("input", function() { applySessionsFilters(false); });
    document.getElementById("sessions-search-clear").addEventListener("click", function() {
        document.getElementById("sessions-search").value = "";
        applySessionsFilters(false);
    });
    document.getElementById("sessions-channel-filter").addEventListener("change", function() { applySessionsFilters(false); });
    document.getElementById("sessions-role-filter").addEventListener("change", function() { applySessionsFilters(false); });
    document.getElementById("sessions-reset-filters-btn").addEventListener("click", function() {
        document.getElementById("sessions-search").value = "";
        document.getElementById("sessions-channel-filter").value = "";
        document.getElementById("sessions-role-filter").value = "";
        clearSelectedUserChip();
        applySessionsFilters(false);
    });

    document.getElementById("export-users-sessions-csv").addEventListener("click", function() {
        safeCsvDownload(usersTable, "users_logged_in_devices.csv");
    });
    document.getElementById("export-live-sessions-csv").addEventListener("click", function() {
        safeCsvDownload(sessionsTable, "active_sessions_list.csv");
    });

    function tagCurrentSessionOnPayload(payload) {
        if (!payload || !currentSessionRef) return payload;
        var currentUserId = null;
        if (Array.isArray(payload.sessions)) {
            payload.sessions = payload.sessions.map(function(row) {
                var isCur = (row.session_type === "web" && row.session_ref === currentSessionRef);
                if (isCur) currentUserId = Number(row.user_id);
                return Object.assign({}, row, { is_current: isCur });
            });
        }
        if (Array.isArray(payload.users)) {
            payload.users = payload.users.map(function(u) {
                var hasCur = currentUserId !== null && Number(u.user_id) === currentUserId;
                return Object.assign({}, u, { has_current_session: hasCur });
            });
        }
        return payload;
    }

    function updateSyncClock(serverTimeIst) {
        if (!serverTimeIst) return;
        var syncEl = document.getElementById("sessions-last-synced");
        if (syncEl) syncEl.textContent = serverTimeIst;
    }

    function setWsBadge(mode, label) {
        var badge = document.getElementById("ws-status-badge");
        var dot = document.getElementById("ws-status-dot");
        var text = document.getElementById("ws-status-text");
        if (!badge || !dot || !text) return;
        text.textContent = label;
        badge.className = "text-[11px] font-bold px-2.5 py-0.5 rounded-full inline-flex items-center gap-1.5 ";
        dot.className = "w-2 h-2 rounded-full ";
        if (mode === "ws") {
            badge.className += "bg-emerald-100 text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-300";
            dot.className += "bg-emerald-500 animate-pulse";
        } else if (mode === "paused") {
            badge.className += "bg-slate-200 text-slate-600 dark:bg-slate-700 dark:text-slate-300";
            dot.className += "bg-slate-400";
        } else if (mode === "fallback") {
            badge.className += "bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300";
            dot.className += "bg-amber-500 animate-pulse";
        } else {
            badge.className += "bg-blue-100 text-blue-700 dark:bg-blue-900/40 dark:text-blue-300";
            dot.className += "bg-blue-500 animate-pulse";
        }
    }

    function applyLivePayload(payload) {
        if (!payload) return;
        payload = tagCurrentSessionOnPayload(payload);
        if (payload.data_hash) {
            lastDataHash = payload.data_hash;
        }
        if (payload.summary) {
            document.getElementById("kpi-total-sessions").textContent = payload.summary.total_active_sessions;
            document.getElementById("kpi-logged-in-users").textContent = payload.summary.logged_in_users;
            document.getElementById("kpi-total-users").textContent = payload.summary.total_users;
            document.getElementById("kpi-web-sessions").textContent = payload.summary.web_sessions_count;
            document.getElementById("kpi-guest-sessions").textContent = payload.summary.guest_sessions_count;
            document.getElementById("kpi-remember-users").textContent = payload.summary.remember_me_users_count;
            document.getElementById("kpi-mobile-sessions").textContent = payload.summary.mobile_sessions_count;
            updateSyncClock(payload.summary.server_time_ist);
        }
        if (Array.isArray(payload.users)) {
            allUsersData = payload.users;
            populateBranchFilterOptions(allUsersData);
            applyUsersFilters(true);
        }
        if (Array.isArray(payload.sessions)) {
            allSessionsData = payload.sessions;
            applySessionsFilters(true);
        }
    }

    async function parseJsonResponse(res) {
        if (res.status === 419) {
            throw new Error("Your session expired. Please refresh and sign in again.");
        }
        var text = await res.text();
        var data = null;
        try { data = text ? JSON.parse(text) : null; } catch (e) { data = null; }
        if (!res.ok) {
            throw new Error((data && data.message) ? data.message : ("Request failed (" + res.status + ")"));
        }
        return data || {};
    }

    function isLiveEnabled() {
        var toggle = document.getElementById("auto-refresh-toggle");
        return !toggle || !!toggle.checked;
    }

    function fetchLiveSessions(showToast, forceFull) {
        if (isFetchInFlight && !showToast) return;
        isFetchInFlight = true;
        var icon = document.getElementById("refresh-sessions-icon");
        if (showToast && icon) icon.classList.add("fa-spin");

        var url = "{{ route('super_admin.sessions.data') }}?_t=" + Date.now();
        if (!forceFull && !showToast && lastDataHash) {
            url += "&hash=" + encodeURIComponent(lastDataHash);
        }

        fetch(url, {
            cache: "no-store",
            headers: { "Accept": "application/json" }
        })
        .then(parseJsonResponse)
        .then(function(res) {
            if (res.unchanged) {
                updateSyncClock(res.server_time_ist);
                if (res.data_hash) lastDataHash = res.data_hash;
            } else if (res.data) {
                applyLivePayload(res.data);
            }
            if (showToast) toastr.success("Live sessions refreshed.");
        })
        .catch(function(err) {
            if (showToast) toastr.error(err.message || "Failed to refresh sessions.");
        })
        .finally(function() {
            isFetchInFlight = false;
            if (icon) icon.classList.remove("fa-spin");
        });
    }

    function stopFallbackPolling() {
        if (fallbackTimer !== null) {
            clearInterval(fallbackTimer);
            fallbackTimer = null;
        }
    }

    function startFallbackPolling() {
        if (fallbackTimer !== null) return;
        if (!wsConnected && isLiveEnabled()) {
            setWsBadge("fallback", reverbConfig.enabled ? "1s Live (Reconnecting WS...)" : "1s Live Sync");
        }
        fallbackTimer = setInterval(function() {
            if (wsConnected || !isLiveEnabled() || document.visibilityState !== "visible") return;
            fetchLiveSessions(false, false);
        }, 1000);
    }

    function initRealtimeWebSocket() {
        if (!reverbConfig || !reverbConfig.enabled || !reverbConfig.key || typeof Pusher === "undefined") {
            startFallbackPolling();
            return;
        }

        try {
            Pusher.logToConsole = false;
            pusherClient = new Pusher(reverbConfig.key, {
                wsHost: reverbConfig.host,
                wsPort: Number(reverbConfig.port || 8080),
                wssPort: Number(reverbConfig.port || 443),
                forceTLS: !!reverbConfig.force_tls,
                enabledTransports: ["ws", "wss"],
                disableStats: true,
                cluster: "mt1",
                channelAuthorization: {
                    endpoint: "{{ url('/broadcasting/auth') }}",
                    transport: "ajax",
                    headers: {
                        "X-CSRF-TOKEN": "{{ csrf_token() }}",
                        "Accept": "application/json"
                    }
                }
            });

            pusherClient.connection.bind("state_change", function(states) {
                if (states.current === "connected") {
                    wsConnected = true;
                    stopFallbackPolling();
                    if (isLiveEnabled()) {
                        setWsBadge("ws", "WebSocket Live (1s)");
                    }
                } else if (states.current === "connecting" || states.current === "initialized") {
                    wsConnected = false;
                    if (isLiveEnabled()) {
                        setWsBadge("connecting", "Connecting WebSocket...");
                    }
                } else {
                    wsConnected = false;
                    if (isLiveEnabled()) {
                        startFallbackPolling();
                    }
                }
            });

            pusherClient.connection.bind("error", function() {
                wsConnected = false;
                if (isLiveEnabled()) {
                    startFallbackPolling();
                }
            });

            var channel = pusherClient.subscribe("private-super-admin.sessions");
            channel.bind("pusher:subscription_succeeded", function() {
                wsConnected = true;
                stopFallbackPolling();
                if (isLiveEnabled()) {
                    setWsBadge("ws", "WebSocket Live (1s)");
                }
            });

            channel.bind("pusher:subscription_error", function() {
                wsConnected = false;
                if (isLiveEnabled()) {
                    startFallbackPolling();
                }
            });

            channel.bind("sessions.updated", function(event) {
                if (!isLiveEnabled() || !event) return;
                if (event.tick_only) {
                    updateSyncClock(event.server_time_ist);
                    if (event.data_hash && lastDataHash && event.data_hash !== lastDataHash) {
                        fetchLiveSessions(false, true);
                    }
                } else if (event.data) {
                    applyLivePayload(event.data);
                }
            });

            // If WebSocket handshake hasn't connected within 4 seconds, activate 1s fallback until WS connects
            setTimeout(function() {
                if (!wsConnected && isLiveEnabled()) {
                    startFallbackPolling();
                }
            }, 4000);
        } catch (err) {
            wsConnected = false;
            startFallbackPolling();
        }
    }

    document.getElementById("refresh-sessions-btn").addEventListener("click", function() {
        fetchLiveSessions(true, true);
    });

    document.getElementById("auto-refresh-toggle").addEventListener("change", function() {
        if (isLiveEnabled()) {
            if (wsConnected) {
                setWsBadge("ws", "WebSocket Live (1s)");
                fetchLiveSessions(false, true);
            } else {
                startFallbackPolling();
                fetchLiveSessions(false, true);
            }
        } else {
            stopFallbackPolling();
            setWsBadge("paused", "Live Updates Paused");
        }
    });

    initRealtimeWebSocket();

    function confirmKillSingleSession(row) {
        Swal.fire({
            title: "Kill This Session?",
            text: "Sign out " + row.user_name + " from " + row.channel_label + " (" + row.display_id + ")? No user or PG data will be deleted.",
            icon: "warning",
            showCancelButton: true,
            confirmButtonColor: "#DC2626",
            confirmButtonText: "Yes, Kill Session",
            cancelButtonText: "Cancel"
        }).then(function(result) {
            if (!result.isConfirmed) return;
            fetch("{{ route('super_admin.sessions.kill') }}", {
                method: "POST",
                headers: {
                    "X-CSRF-TOKEN": "{{ csrf_token() }}",
                    "Content-Type": "application/json",
                    "Accept": "application/json"
                },
                body: JSON.stringify({
                    session_type: row.session_type,
                    session_ref: row.session_ref
                })
            })
            .then(parseJsonResponse)
            .then(function(res) {
                toastr.success(res.message || "Session terminated.");
                applyLivePayload(res.data);
            })
            .catch(function(err) {
                toastr.error(err.message || "Failed to kill session.");
            });
        });
    }

    function confirmLogoutUserAll(userId, userName, deviceCount, hasCurrent) {
        var note = hasCurrent
            ? "This will kill all other web browsers, remember-me tokens, and mobile/API tokens for " + userName + " while keeping your current browser tab signed in. Zero data is lost."
            : "This will immediately log out " + userName + " from all " + Number(deviceCount || 0) + " active device(s) (Web + Mobile App) and clear Remember-Me. Zero data is lost.";
        Swal.fire({
            title: "Log Out All Devices for " + userName + "?",
            text: note,
            icon: "warning",
            showCancelButton: true,
            confirmButtonColor: "#DC2626",
            confirmButtonText: "Yes, Log Out All",
            cancelButtonText: "Cancel"
        }).then(function(result) {
            if (!result.isConfirmed) return;
            fetch(appUrl("super-admin/sessions/users/" + encodeURIComponent(userId) + "/logout-all"), {
                method: "POST",
                headers: {
                    "X-CSRF-TOKEN": "{{ csrf_token() }}",
                    "Content-Type": "application/json",
                    "Accept": "application/json"
                }
            })
            .then(parseJsonResponse)
            .then(function(res) {
                toastr.success(res.message || "All sessions terminated for user.");
                applyLivePayload(res.data);
            })
            .catch(function(err) {
                toastr.error(err.message || "Failed to log out user sessions.");
            });
        });
    }
</script>
@endsection
