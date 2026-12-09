@extends('layouts.admin')

@section('title', 'Active Sessions & Device Control - Rudra Group PG')
@section('page_title', 'Active Sessions & Device Control')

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
                <span class="text-[11px] font-semibold px-2.5 py-0.5 rounded-full bg-slate-100 text-slate-600 dark:bg-slate-700 dark:text-slate-300">
                    <i class="fa-solid fa-circle text-[7px] text-emerald-500 mr-1"></i>
                    Live Sync: <span id="sessions-last-synced">{{ $summary['server_time_ist'] ?? '' }}</span>
                </span>
            </div>
            <p class="text-xs text-slate-500 dark:text-slate-400">
                100% live data from active encrypted session store (<span class="font-mono font-semibold">{{ $summary['session_driver'] }}</span>) &amp; Sanctum token table. Killing a session only signs out that device — user, resident, KYC, and payment records are never modified or deleted.
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2.5 shrink-0">
            <label class="inline-flex items-center gap-1.5 px-3 py-2 text-xs font-semibold rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-900 text-slate-600 dark:text-slate-300 cursor-pointer select-none">
                <input type="checkbox" id="auto-refresh-toggle" checked class="rounded border-slate-300 text-blue-600 focus:ring-blue-500">
                <span>Auto-Refresh (30s)</span>
            </label>
            <button type="button" id="refresh-sessions-btn"
                    class="px-4 py-2.5 text-xs font-bold rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-900 text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-700 transition-all flex items-center gap-2 cursor-pointer">
                <i class="fa-solid fa-rotate" id="refresh-sessions-icon"></i> Refresh Live
            </button>
            <button type="button" id="logout-all-students-btn"
                    class="px-4 py-2.5 text-xs font-bold rounded-xl bg-amber-500 hover:bg-amber-600 text-white shadow-xs transition-all flex items-center gap-2 cursor-pointer">
                <i class="fa-solid fa-mobile-screen-button"></i> Log Out All Students
            </button>
            <button type="button" id="logout-all-users-btn"
                    class="px-4 py-2.5 text-xs font-bold rounded-xl bg-rose-600 hover:bg-rose-700 text-white shadow-sm transition-all flex items-center gap-2 cursor-pointer">
                <i class="fa-solid fa-power-off"></i> Log Out All Users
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
    <div class="bg-white dark:bg-slate-800 p-6 rounded-2xl border border-slate-200 dark:border-slate-700 shadow-xs overflow-x-auto">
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
            <input type="text" id="users-search"
                   class="px-3.5 py-2 bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-xl text-sm w-full sm:w-72 focus:outline-none focus:ring-2 focus:ring-blue-500 text-slate-900 dark:text-slate-100"
                   placeholder="🔍 Search name, email, phone, branch...">
            <select id="users-role-filter"
                    class="px-3.5 py-2 bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-xl text-xs font-semibold text-slate-700 dark:text-slate-200 focus:outline-none focus:ring-2 focus:ring-blue-500">
                <option value="">All Roles</option>
                <option value="SUPER_ADMIN">Super Admin</option>
                <option value="SUB_ADMIN">Sub Admin</option>
                <option value="STUDENT">Student / Resident</option>
            </select>
            <select id="users-device-filter"
                    class="px-3.5 py-2 bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-xl text-xs font-semibold text-slate-700 dark:text-slate-200 focus:outline-none focus:ring-2 focus:ring-blue-500">
                <option value="">All Users</option>
                <option value="ONLINE">Logged In Only (1+ Devices)</option>
                <option value="MULTI">Multi-Device (2+ Devices)</option>
                <option value="OFFLINE">Offline (0 Devices)</option>
            </select>
        </div>

        <div id="users-sessions-table"></div>
    </div>

    <!-- Section 2: All Individual Active Sessions -->
    <div id="live-sessions-section" class="bg-white dark:bg-slate-800 p-6 rounded-2xl border border-slate-200 dark:border-slate-700 shadow-xs overflow-x-auto">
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
            <input type="text" id="sessions-search"
                   class="px-3.5 py-2 bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-xl text-sm w-full sm:w-72 focus:outline-none focus:ring-2 focus:ring-blue-500 text-slate-900 dark:text-slate-100"
                   placeholder="🔍 Search user, session ID, phone, branch...">
            <select id="sessions-channel-filter"
                    class="px-3.5 py-2 bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-xl text-xs font-semibold text-slate-700 dark:text-slate-200 focus:outline-none focus:ring-2 focus:ring-blue-500">
                <option value="">All Channels</option>
                <option value="web">Web Admin Portal</option>
                <option value="api">Mobile App / API</option>
            </select>
            <select id="sessions-role-filter"
                    class="px-3.5 py-2 bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-xl text-xs font-semibold text-slate-700 dark:text-slate-200 focus:outline-none focus:ring-2 focus:ring-blue-500">
                <option value="">All Roles</option>
                <option value="SUPER_ADMIN">Super Admin</option>
                <option value="SUB_ADMIN">Sub Admin</option>
                <option value="STUDENT">Student / Resident</option>
            </select>
        </div>

        <div id="live-sessions-table"></div>
    </div>
</div>
@endsection

@section('scripts')
<script>
    var usersSessionsData = @json($usersSessions);
    var liveSessionsData = @json($activeSessions);
    var selectedSessionUserId = null;

    function roleBadgeHtml(role) {
        if (role === "SUPER_ADMIN") {
            return '<span class="bg-purple-100 text-purple-800 dark:bg-purple-900/40 dark:text-purple-300 text-[11px] font-bold px-2.5 py-1 rounded-full">Super Admin</span>';
        } else if (role === "SUB_ADMIN") {
            return '<span class="bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-300 text-[11px] font-bold px-2.5 py-1 rounded-full">Sub Admin</span>';
        } else if (role === "STUDENT") {
            return '<span class="bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300 text-[11px] font-bold px-2.5 py-1 rounded-full">Resident</span>';
        }
        return '<span class="bg-slate-100 text-slate-700 text-[11px] font-bold px-2.5 py-1 rounded-full">' + escHtml(role || 'Unknown') + '</span>';
    }

    function deviceCountBadgeHtml(count, webCount, mobileCount) {
        var n = Number(count || 0);
        var cls = n >= 2
            ? 'bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300'
            : (n === 1
                ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300'
                : 'bg-slate-100 text-slate-500 dark:bg-slate-800 dark:text-slate-400');
        var label = n === 1 ? '1 Device' : (n + ' Devices');
        var html = '<span class="' + cls + ' text-xs font-extrabold px-2.5 py-1 rounded-full inline-flex items-center gap-1"><i class="fa-solid fa-laptop-mobile"></i> ' + escHtml(label) + '</span>';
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

    var usersTable = new Tabulator("#users-sessions-table", {
        data: usersSessionsData,
        layout: "fitColumns",
        pagination: "local",
        paginationSize: 10,
        paginationSizeSelector: [10, 20, 50, 100],
        paginationCounter: "rows",
        placeholder: "No users found",
        columns: [
            {title: "User", field: "name", minWidth: 210, formatter: function(cell){
                var row = cell.getRow().getData();
                var contact = row.email && row.email !== "N/A" ? row.email : (row.phone || "N/A");
                var extra = row.is_deleted
                    ? ' <span class="px-1.5 py-0.5 rounded bg-amber-100 text-amber-800 text-[10px] font-bold">Archived</span>'
                    : (row.status !== "ACTIVE" ? ' <span class="px-1.5 py-0.5 rounded bg-rose-100 text-rose-700 text-[10px] font-bold">' + escHtml(row.status) + '</span>' : '');
                return '<div><div class="font-bold text-slate-900 dark:text-slate-100">' + escHtml(row.name) + extra + '</div>'
                    + '<div class="text-[11px] text-slate-500 dark:text-slate-400">' + escHtml(contact) + (row.phone && row.phone !== "N/A" && row.email !== "N/A" ? ' • ' + escHtml(row.phone) : '') + '</div></div>';
            }},
            {title: "Role", field: "role", minWidth: 120, formatter: function(cell){
                return roleBadgeHtml(cell.getValue());
            }},
            {title: "Branch", field: "branch_name", minWidth: 140, formatter: function(cell){
                return '<span class="text-xs font-medium text-slate-700 dark:text-slate-300">' + escHtml(cell.getValue() || 'N/A') + '</span>';
            }},
            {title: "Devices Logged In", field: "device_count", minWidth: 150, sorter: "number", formatter: function(cell){
                var row = cell.getRow().getData();
                return deviceCountBadgeHtml(row.device_count, row.web_count, row.mobile_count);
            }},
            {title: "Remember Me", field: "has_remember_token", minWidth: 115, formatter: function(cell){
                return cell.getValue()
                    ? '<span class="bg-blue-100 text-blue-700 dark:bg-blue-900/40 dark:text-blue-300 text-[11px] font-bold px-2 py-0.5 rounded-full">Active</span>'
                    : '<span class="text-slate-400 text-xs">No</span>';
            }},
            {title: "Last Active", field: "last_active", minWidth: 165, formatter: function(cell){
                var val = cell.getValue();
                if (!val || val === "Offline") {
                    return '<span class="text-xs text-slate-400 italic">Offline</span>';
                }
                return '<span class="text-xs font-medium text-slate-700 dark:text-slate-300">' + escHtml(val) + '</span>';
            }},
            {title: "Actions", field: "user_id", minWidth: 210, hozAlign: "left", headerSort: false, formatter: function(cell){
                var row = cell.getRow().getData();
                var canLogout = Number(row.device_count || 0) > 0 || !!row.has_remember_token;
                var viewBtn = '<button type="button" class="view-user-sessions-btn bg-slate-100 hover:bg-slate-200 dark:bg-slate-700 dark:hover:bg-slate-600 text-slate-700 dark:text-slate-100 text-xs font-semibold px-2.5 py-1.5 rounded-lg transition-colors cursor-pointer"><i class="fa-solid fa-eye mr-1"></i>Sessions</button>';
                var logoutBtn = canLogout
                    ? '<button type="button" class="logout-user-all-btn bg-rose-600 hover:bg-rose-700 text-white text-xs font-semibold px-2.5 py-1.5 rounded-lg transition-colors cursor-pointer"><i class="fa-solid fa-right-from-bracket mr-1"></i>Log Out All</button>'
                    : '<span class="text-[11px] text-slate-400 italic px-2">No active sessions</span>';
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
        data: liveSessionsData,
        layout: "fitColumns",
        pagination: "local",
        paginationSize: 15,
        paginationSizeSelector: [10, 15, 25, 50, 100],
        paginationCounter: "rows",
        placeholder: "No Active Open Sessions Found",
        columns: [
            {title: "Session / Token", field: "display_id", minWidth: 160, formatter: function(cell){
                var row = cell.getRow().getData();
                var currentTag = row.is_current
                    ? '<div class="mt-1"><span class="bg-emerald-100 text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-300 text-[10px] font-bold px-2 py-0.5 rounded-full"><i class="fa-solid fa-circle-check mr-0.5"></i> Current Device</span></div>'
                    : '';
                return '<code class="bg-slate-100 dark:bg-slate-800 text-slate-800 dark:text-slate-200 px-2 py-0.5 rounded text-xs font-mono border border-slate-200 dark:border-slate-700">' + escHtml(cell.getValue()) + '</code>' + currentTag;
            }},
            {title: "User", field: "user_name", minWidth: 200, formatter: function(cell){
                var row = cell.getRow().getData();
                return '<div><div class="font-bold text-slate-900 dark:text-slate-100">' + escHtml(row.user_name) + '</div>'
                    + '<div class="text-[11px] text-slate-500 dark:text-slate-400">' + escHtml(row.user_contact) + ' • ' + escHtml(row.branch_name || 'N/A') + '</div></div>';
            }},
            {title: "Role", field: "user_role", minWidth: 115, formatter: function(cell){
                return roleBadgeHtml(cell.getValue());
            }},
            {title: "User Devices", field: "user_device_count", minWidth: 120, sorter: "number", formatter: function(cell){
                return deviceCountBadgeHtml(cell.getValue());
            }},
            {title: "Channel / Device", field: "channel_label", minWidth: 175, formatter: function(cell){
                var row = cell.getRow().getData();
                var icon = row.session_type === "web"
                    ? '<i class="fa-solid fa-globe text-indigo-500 mr-1"></i>'
                    : '<i class="fa-solid fa-mobile-screen-button text-amber-500 mr-1"></i>';
                return '<div><div class="text-xs font-bold text-slate-800 dark:text-slate-200">' + icon + escHtml(row.channel_label) + '</div>'
                    + '<div class="text-[11px] text-slate-500 dark:text-slate-400 truncate max-w-[190px]">' + escHtml(row.device_detail) + '</div></div>';
            }},
            {title: "Last Activity", field: "last_active", minWidth: 165, formatter: function(cell){
                var row = cell.getRow().getData();
                var subLine = row.session_type === "api"
                    ? ('Created: ' + (row.created_at || 'N/A'))
                    : (row.created_at && row.created_at !== 'Active Web Session'
                        ? ('Logged in: ' + row.created_at)
                        : 'Web Idle Timeout: {{ $summary['session_lifetime_minutes'] }}m');
                return '<div><div class="text-xs font-semibold text-slate-800 dark:text-slate-200">' + escHtml(row.last_active) + '</div>'
                    + '<div class="text-[10px] text-slate-400">' + escHtml(subLine) + '</div></div>';
            }},
            {title: "Actions", field: "row_id", minWidth: 215, headerSort: false, formatter: function(cell){
                var row = cell.getRow().getData();
                var killBtn = row.is_current
                    ? '<span class="bg-slate-100 dark:bg-slate-800 text-slate-500 dark:text-slate-400 text-[11px] font-bold px-2.5 py-1.5 rounded-lg border border-slate-200 dark:border-slate-700"><i class="fa-solid fa-shield mr-1"></i>Current Tab</span>'
                    : '<button type="button" class="kill-single-session-btn bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold px-2.5 py-1.5 rounded-lg transition-colors cursor-pointer"><i class="fa-solid fa-skull-crossbones mr-1"></i>Kill Session</button>';
                var logoutUserBtn = '<button type="button" class="logout-this-user-btn bg-amber-500 hover:bg-amber-600 text-white text-xs font-bold px-2.5 py-1.5 rounded-lg transition-colors cursor-pointer"><i class="fa-solid fa-right-from-bracket mr-1"></i>Log Out All</button>';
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

    function applyUsersFilters() {
        var searchVal = (document.getElementById("users-search").value || "").toLowerCase().trim();
        var roleVal = document.getElementById("users-role-filter").value;
        var devVal = document.getElementById("users-device-filter").value;

        usersTable.setFilter(function(data) {
            if (searchVal) {
                var hay = ((data.name || "") + " " + (data.email || "") + " " + (data.phone || "") + " " + (data.branch_name || "")).toLowerCase();
                if (!hay.includes(searchVal)) return false;
            }
            if (roleVal && data.role !== roleVal) return false;
            if (devVal === "ONLINE" && Number(data.device_count || 0) < 1) return false;
            if (devVal === "MULTI" && Number(data.device_count || 0) < 2) return false;
            if (devVal === "OFFLINE" && Number(data.device_count || 0) > 0) return false;
            return true;
        });
    }

    function applySessionsFilters() {
        var searchVal = (document.getElementById("sessions-search").value || "").toLowerCase().trim();
        var channelVal = document.getElementById("sessions-channel-filter").value;
        var roleVal = document.getElementById("sessions-role-filter").value;

        sessionsTable.setFilter(function(data) {
            if (selectedSessionUserId !== null && Number(data.user_id) !== Number(selectedSessionUserId)) {
                return false;
            }
            if (searchVal) {
                var hay = ((data.user_name || "") + " " + (data.user_contact || "") + " " + (data.display_id || "") + " " + (data.branch_name || "") + " " + (data.device_detail || "")).toLowerCase();
                if (!hay.includes(searchVal)) return false;
            }
            if (channelVal && data.session_type !== channelVal) return false;
            if (roleVal && data.user_role !== roleVal) return false;
            return true;
        });
    }

    function filterSessionsByUser(userId, userName) {
        selectedSessionUserId = userId;
        var chip = document.getElementById("selected-user-chip");
        document.getElementById("selected-user-chip-name").textContent = userName;
        chip.classList.remove("hidden");
        chip.classList.add("inline-flex");
        applySessionsFilters();
        document.getElementById("live-sessions-section").scrollIntoView({ behavior: "smooth", block: "start" });
    }

    document.getElementById("clear-user-filter-btn").addEventListener("click", function() {
        selectedSessionUserId = null;
        var chip = document.getElementById("selected-user-chip");
        chip.classList.add("hidden");
        chip.classList.remove("inline-flex");
        applySessionsFilters();
    });

    document.getElementById("users-search").addEventListener("input", applyUsersFilters);
    document.getElementById("users-role-filter").addEventListener("change", applyUsersFilters);
    document.getElementById("users-device-filter").addEventListener("change", applyUsersFilters);
    document.getElementById("sessions-search").addEventListener("input", applySessionsFilters);
    document.getElementById("sessions-channel-filter").addEventListener("change", applySessionsFilters);
    document.getElementById("sessions-role-filter").addEventListener("change", applySessionsFilters);

    document.getElementById("export-users-sessions-csv").addEventListener("click", function() {
        safeCsvDownload(usersTable, "users_logged_in_devices.csv");
    });
    document.getElementById("export-live-sessions-csv").addEventListener("click", function() {
        safeCsvDownload(sessionsTable, "active_sessions_list.csv");
    });

    function applyLivePayload(payload) {
        if (!payload) return;
        if (payload.summary) {
            document.getElementById("kpi-total-sessions").textContent = payload.summary.total_active_sessions;
            document.getElementById("kpi-logged-in-users").textContent = payload.summary.logged_in_users;
            document.getElementById("kpi-total-users").textContent = payload.summary.total_users;
            document.getElementById("kpi-web-sessions").textContent = payload.summary.web_sessions_count;
            document.getElementById("kpi-guest-sessions").textContent = payload.summary.guest_sessions_count;
            document.getElementById("kpi-remember-users").textContent = payload.summary.remember_me_users_count;
            document.getElementById("kpi-mobile-sessions").textContent = payload.summary.mobile_sessions_count;
            if (payload.summary.server_time_ist) {
                var syncEl = document.getElementById("sessions-last-synced");
                if (syncEl) syncEl.textContent = payload.summary.server_time_ist;
            }
        }
        if (Array.isArray(payload.users)) {
            usersTable.replaceData(payload.users).then(applyUsersFilters);
        }
        if (Array.isArray(payload.sessions)) {
            sessionsTable.replaceData(payload.sessions).then(applySessionsFilters);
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

    function fetchLiveSessions(showToast) {
        var icon = document.getElementById("refresh-sessions-icon");
        if (icon) icon.classList.add("fa-spin");
        fetch("{{ route('super_admin.sessions.data') }}?_t=" + Date.now(), {
            cache: "no-store",
            headers: { "Accept": "application/json" }
        })
        .then(parseJsonResponse)
        .then(function(res) {
            applyLivePayload(res.data);
            if (showToast) toastr.success("Live sessions refreshed.");
        })
        .catch(function(err) {
            if (showToast) toastr.error(err.message || "Failed to refresh sessions.");
        })
        .finally(function() {
            if (icon) icon.classList.remove("fa-spin");
        });
    }

    document.getElementById("refresh-sessions-btn").addEventListener("click", function() {
        fetchLiveSessions(true);
    });

    setInterval(function() {
        var toggle = document.getElementById("auto-refresh-toggle");
        if (toggle && toggle.checked && document.visibilityState === "visible") {
            fetchLiveSessions(false);
        }
    }, 30000);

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

    function confirmGlobalLogout(scope, title, text) {
        Swal.fire({
            title: title,
            text: text,
            icon: "warning",
            showCancelButton: true,
            confirmButtonColor: "#DC2626",
            confirmButtonText: "Yes, Log Out All",
            cancelButtonText: "Cancel"
        }).then(function(result) {
            if (!result.isConfirmed) return;
            fetch("{{ route('super_admin.sessions.logout_all') }}", {
                method: "POST",
                headers: {
                    "X-CSRF-TOKEN": "{{ csrf_token() }}",
                    "Content-Type": "application/json",
                    "Accept": "application/json"
                },
                body: JSON.stringify({ scope: scope })
            })
            .then(parseJsonResponse)
            .then(function(res) {
                toastr.success(res.message || "All target sessions terminated.");
                applyLivePayload(res.data);
            })
            .catch(function(err) {
                toastr.error(err.message || "Failed to log out sessions.");
            });
        });
    }

    document.getElementById("logout-all-students-btn").addEventListener("click", function() {
        confirmGlobalLogout(
            "students_only",
            "Log Out All Students?",
            "This will revoke all active Student mobile app & web sessions immediately. Residents will simply sign in again; zero student/payment data is affected."
        );
    });

    document.getElementById("logout-all-users-btn").addEventListener("click", function() {
        confirmGlobalLogout(
            "all_except_current",
            "Log Out ALL Users (Every Device)?",
            "This will immediately terminate ALL other Web Admin sessions, ALL Mobile App/API tokens, and ALL Remember-Me tokens across the entire platform. Your current Super Admin browser tab will remain signed in, and zero database records will be deleted."
        );
    });
</script>
@endsection
