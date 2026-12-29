<!DOCTYPE html>
<html lang="en" 
      x-data="{ 
          sidebarOpen: false, 
          profileDropdownOpen: false, 
          notificationOpen: false,
          searchModalOpen: false,
          changePasswordModalOpen: false,
          darkMode: localStorage.getItem('theme') === 'dark' 
      }"
      x-init="$watch('darkMode', val => localStorage.setItem('theme', val ? 'dark' : 'light'))"
      @close-password-modal.window="changePasswordModalOpen = false"
      :class="{ 'dark': darkMode }">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Rudra Group PG Admin Portal')</title>
    <script>
        window.escHtml = function (val) {
            if (val === null || val === undefined) return '';
            return String(val)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#39;');
        };
        window.safeCsvCell = function (val) {
            if (val === null || val === undefined) return '';
            var str = Array.isArray(val) ? val.join('; ') : String(val);
            if (/^[\s]*[=+\-@\t\r]/.test(str)) {
                str = "'" + str;
            }
            if (/[",\r\n]/.test(str)) {
                str = '"' + str.replace(/"/g, '""') + '"';
            }
            return str;
        };
        window.safeCsvDownload = function (tableInstance, filename) {
            var cols = tableInstance.getColumns().filter(function (c) {
                var def = c.getDefinition();
                return def && def.field && def.title && def.title !== 'Actions' && def.title !== 'Action' && def.title !== 'Audit Action' && def.download !== false;
            });
            var rows = tableInstance.getData('active') || [];
            var lines = [];
            lines.push(cols.map(function (c) { return window.safeCsvCell(c.getDefinition().title); }).join(','));
            rows.forEach(function (row) {
                lines.push(cols.map(function (c) {
                    var field = c.getDefinition().field;
                    return window.safeCsvCell(row ? row[field] : '');
                }).join(','));
            });
            var blob = new Blob(['\uFEFF' + lines.join('\r\n')], { type: 'text/csv;charset=utf-8;' });
            var url = URL.createObjectURL(blob);
            var a = document.createElement('a');
            a.href = url;
            a.download = filename;
            document.body.appendChild(a);
            a.click();
            document.body.removeChild(a);
            setTimeout(function () { URL.revokeObjectURL(url); }, 1000);
        };
    </script>
    
    <!-- Official Rudra Group PG Favicon & App Icons -->
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('favicon.png') }}">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('apple-touch-icon.png') }}">
    
    <!-- Tailwind CSS CDN -->
    <script>
        const _originalWarn = console.warn;
        console.warn = function(...args) {
            if (args[0] && typeof args[0] === 'string' && args[0].includes('cdn.tailwindcss.com')) return;
            _originalWarn.apply(console, args);
        };
    </script>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    colors: {
                        brand: {
                            50: '#f0f7ff',
                            100: '#e0effe',
                            500: '#2563eb',
                            600: '#1d4ed8',
                            900: '#0f172a',
                        },
                        slate: {
                            850: '#172033',
                            900: '#0f172a',
                        }
                    },
                    fontFamily: {
                        sans: ['Poppins', 'Inter', 'sans-serif'],
                    }
                }
            }
        }
    </script>
    
    <!-- Google Fonts Poppins & Inter -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <!-- FontAwesome 6 Pro/Free -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    
    <!-- Alpine.js v3 (Pinned) -->
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.9/dist/cdn.min.js"></script>

    <!-- SweetAlert2 v11 (Pinned) -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.14.5/dist/sweetalert2.all.min.js"></script>

    <!-- Toastr Notifications (Pinned) -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/2.1.4/toastr.min.css"/>
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/2.1.4/toastr.min.js"></script>
    
    <!-- Tabulator.js Core & Tailwind Compatible Styling -->
    <link href="https://unpkg.com/tabulator-tables@5.5.2/dist/css/tabulator_simple.min.css" rel="stylesheet">
    <script src="https://unpkg.com/tabulator-tables@5.5.2/dist/js/tabulator.min.js"></script>
    
    <script>
        window.APP_BASE_URL = "{{ url('/') }}";
        window.appUrl = function(path) {
            return window.APP_BASE_URL.replace(/\/+$/, '') + '/' + path.replace(/^\/+/, '');
        };
    </script>

    <!-- Chart.js (Pinned) -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>

    <style>
        [x-cloak] {
            display: none !important;
        }
        @media (max-width: 1023.98px) {
            aside[data-mobile-sidebar]:not(.sidebar-open) {
                transform: translateX(-100%);
            }
        }
        body {
            font-family: 'Poppins', 'Inter', sans-serif;
            -webkit-font-smoothing: antialiased;
        }

        /* Tabulator Pure Tailwind Styling Overrides */
        .tabulator {
            border-radius: 1rem;
            border: 1px solid #E2E8F0 !important;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.03);
            background-color: #FFFFFF;
            font-size: 0.875rem;
            overflow: hidden;
        }

        .dark .tabulator {
            background-color: #0F172A !important;
            border-color: #334155 !important;
            color: #F8FAFC !important;
        }

        .tabulator .tabulator-header {
            background-color: #0F172A !important;
            color: #FFFFFF !important;
            font-weight: 600;
            border-bottom: 2px solid #1E293B !important;
        }

        .tabulator .tabulator-header .tabulator-col {
            background-color: #0F172A !important;
            color: #FFFFFF !important;
            border-right: 1px solid rgba(255, 255, 255, 0.08) !important;
            padding: 12px 16px !important;
        }

        .tabulator-row {
            border-bottom: 1px solid #F1F5F9 !important;
            transition: background-color 0.15s ease;
        }

        .dark .tabulator-row {
            background-color: #0F172A !important;
            border-bottom-color: #1E293B !important;
            color: #F8FAFC !important;
        }

        .dark .tabulator-row.tabulator-row-even {
            background-color: #162032 !important;
        }

        .tabulator-row:hover {
            background-color: #F8FAFC !important;
        }

        .dark .tabulator-row:hover {
            background-color: #1E293B !important;
        }

        .tabulator-cell {
            padding: 14px 16px !important;
            vertical-align: middle !important;
        }

        .dark .tabulator-cell {
            color: #F8FAFC !important;
        }

        .tabulator-footer {
            background-color: #F8FAFC !important;
            border-top: 1px solid #E2E8F0 !important;
            padding: 10px 16px !important;
        }

        .dark .tabulator-footer {
            background-color: #0F172A !important;
            border-top-color: #334155 !important;
        }

        .tabulator-page {
            border-radius: 0.5rem !important;
            padding: 4px 12px !important;
            margin: 0 2px !important;
            border: 1px solid #CBD5E1 !important;
            font-weight: 500;
        }

        .dark .tabulator-page {
            color: #F8FAFC !important;
            border-color: #334155 !important;
        }

        .dark .tabulator-page:not(.active):hover {
            background-color: #1E293B !important;
        }

        .tabulator-page.active {
            background-color: #2563EB !important;
            color: #FFFFFF !important;
            border-color: #2563EB !important;
        }

        /* Toastr Custom Design */
        #toast-container > div {
            border-radius: 0.75rem !important;
            box-shadow: 0 10px 15px -3px rgba(0,0,0,0.1) !important;
            opacity: 0.98 !important;
        }

        /* Custom Scrollbars */
        ::-webkit-scrollbar {
            width: 6px;
            height: 6px;
        }
        ::-webkit-scrollbar-track {
            background: #F1F5F9;
        }
        .dark ::-webkit-scrollbar-track {
            background: #0F172A;
        }
        ::-webkit-scrollbar-thumb {
            background: #CBD5E1;
            border-radius: 4px;
        }
        .dark ::-webkit-scrollbar-thumb {
            background: #334155;
        }
        ::-webkit-scrollbar-thumb:hover {
            background: #94A3B8;
        }
    </style>

    @yield('styles')
</head>
<body class="bg-slate-50 dark:bg-slate-900 text-slate-900 dark:text-slate-100 min-h-screen flex flex-col transition-colors duration-200">

<div class="flex min-h-screen relative">
    <!-- Mobile Sidebar Backdrop Overlay -->
    <div x-show="sidebarOpen" 
         x-cloak
         x-transition:enter="transition-opacity ease-linear duration-300"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition-opacity ease-linear duration-300"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         @click="sidebarOpen = false" 
         class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm z-40 lg:hidden"></div>

    <!-- Sidebar Navigation -->
    <aside data-mobile-sidebar
           :class="{ 'sidebar-open translate-x-0': sidebarOpen, '-translate-x-full': !sidebarOpen }"
           class="fixed lg:sticky top-0 h-screen inset-y-0 left-0 w-64 bg-slate-900 text-slate-300 z-50 flex flex-col transition-transform duration-300 ease-in-out border-r border-slate-800 shadow-xl lg:shadow-none shrink-0 -translate-x-full lg:translate-x-0">
        
        <!-- Brand Header -->
        <div class="p-5 flex items-center justify-between border-b border-slate-800 shrink-0">
            <div class="flex items-center gap-3">
                <div class="bg-blue-600 text-white p-2.5 rounded-xl shadow-md shadow-blue-500/20">
                    <i class="fa-solid fa-building-user text-xl"></i>
                </div>
                <div>
                    <h1 class="text-white font-bold text-base tracking-tight">RUDRA GROUP PG</h1>
                    <p class="text-blue-400 text-xs font-medium">Enterprise Admin Panel</p>
                </div>
            </div>
            <button @click="sidebarOpen = false" class="lg:hidden text-slate-400 hover:text-white p-1">
                <i class="fa-solid fa-xmark text-xl"></i>
            </button>
        </div>

        <!-- Role Badge Indicator -->
        <div class="px-4 py-3 border-b border-slate-800/60 shrink-0">
            <div class="bg-slate-800/70 border border-slate-700/50 rounded-xl p-2.5 text-center">
                <span class="text-xs font-semibold tracking-wider text-cyan-400 uppercase flex items-center justify-center gap-1.5">
                    @if(request()->is('sub-admin*'))
                        <i class="fa-solid fa-shield-halved text-cyan-400"></i> SUB ADMIN VIEW
                    @else
                        <i class="fa-solid fa-user-shield text-blue-400"></i> SUPER ADMIN VIEW
                    @endif
                </span>
            </div>
        </div>

        <!-- Navigation Links -->
        <nav class="flex-1 px-3 py-4 space-y-1.5 overflow-y-auto">
            @if(request()->is('sub-admin*'))
                <!-- Sub Admin Menu -->
                <a href="{{ route('sub_admin.dashboard') }}" 
                   class="flex items-center gap-3 px-3.5 py-3 rounded-xl font-medium text-sm transition-all duration-200 {{ request()->routeIs('sub_admin.dashboard') ? 'bg-blue-600 text-white shadow-lg shadow-blue-600/30' : 'text-slate-400 hover:text-white hover:bg-slate-800/60' }}">
                    <i class="fa-solid fa-chart-line w-5 text-center"></i> Operational Dashboard
                </a>
                <a href="{{ route('sub_admin.verifications') }}" 
                   class="flex items-center justify-between px-3.5 py-3 rounded-xl font-medium text-sm transition-all duration-200 {{ request()->routeIs('sub_admin.verifications') ? 'bg-blue-600 text-white shadow-lg shadow-blue-600/30' : 'text-slate-400 hover:text-white hover:bg-slate-800/60' }}">
                    <span class="flex items-center gap-3">
                        <i class="fa-solid fa-user-check w-5 text-center"></i> Verification Desk
                    </span>
                    <span id="badge-verifications" class="{{ isset($pendingRegistrationCount) && $pendingRegistrationCount > 0 ? '' : 'hidden' }} bg-rose-500 text-white text-xs font-bold px-2 py-0.5 rounded-full">{{ $pendingRegistrationCount ?? 0 }}</span>
                </a>
                <a href="{{ route('sub_admin.bed_map') }}" 
                   class="flex items-center gap-3 px-3.5 py-3 rounded-xl font-medium text-sm transition-all duration-200 {{ request()->routeIs('sub_admin.bed_map') ? 'bg-blue-600 text-white shadow-lg shadow-blue-600/30' : 'text-slate-400 hover:text-white hover:bg-slate-800/60' }}">
                    <i class="fa-solid fa-bed w-5 text-center"></i> Bed Allocation Grid
                </a>
                <a href="{{ route('sub_admin.rent_ledger') }}" 
                   class="flex items-center justify-between px-3.5 py-3 rounded-xl font-medium text-sm transition-all duration-200 {{ request()->routeIs('sub_admin.rent_ledger') ? 'bg-blue-600 text-white shadow-lg shadow-blue-600/30' : 'text-slate-400 hover:text-white hover:bg-slate-800/60' }}">
                    <span class="flex items-center gap-3">
                        <i class="fa-solid fa-file-invoice-dollar w-5 text-center"></i> Rent Collection Dues
                    </span>
                    <span id="badge-rent" class="{{ isset($pendingPaymentCount) && $pendingPaymentCount > 0 ? '' : 'hidden' }} bg-amber-500 text-white text-xs font-bold px-2 py-0.5 rounded-full">{{ $pendingPaymentCount ?? 0 }}</span>
                </a>
                <a href="{{ route('sub_admin.electricity_audit') }}" 
                   class="flex items-center gap-3 px-3.5 py-3 rounded-xl font-medium text-sm transition-all duration-200 {{ request()->routeIs('sub_admin.electricity_audit') ? 'bg-blue-600 text-white shadow-lg shadow-blue-600/30' : 'text-slate-400 hover:text-white hover:bg-slate-800/60' }}">
                    <i class="fa-solid fa-bolt w-5 text-center"></i> Electricity Meter Audit
                </a>
                <a href="{{ route('sub_admin.complaints') }}" 
                   class="flex items-center justify-between px-3.5 py-3 rounded-xl font-medium text-sm transition-all duration-200 {{ request()->routeIs('sub_admin.complaints') ? 'bg-blue-600 text-white shadow-lg shadow-blue-600/30' : 'text-slate-400 hover:text-white hover:bg-slate-800/60' }}">
                    <span class="flex items-center gap-3">
                        <i class="fa-solid fa-headset w-5 text-center"></i> Complaints & Notices
                    </span>
                    <span id="badge-complaints" class="{{ isset($pendingComplaintsCount) && $pendingComplaintsCount > 0 ? '' : 'hidden' }} bg-blue-500 text-white text-xs font-bold px-2 py-0.5 rounded-full">{{ $pendingComplaintsCount ?? 0 }}</span>
                </a>
                <a href="{{ route('sub_admin.password_requests') }}" 
                   class="flex items-center justify-between px-3.5 py-3 rounded-xl font-medium text-sm transition-all duration-200 {{ request()->routeIs('sub_admin.password_requests*') ? 'bg-blue-600 text-white shadow-lg shadow-blue-600/30' : 'text-slate-400 hover:text-white hover:bg-slate-800/60' }}">
                    <span class="flex items-center gap-3">
                        <i class="fa-solid fa-user-lock w-5 text-center"></i> Password Requests
                    </span>
                    <span id="badge-sub-password-resets" class="hidden bg-amber-500 text-white text-xs font-bold px-2 py-0.5 rounded-full">0</span>
                </a>
                <a href="{{ route('sub_admin.left_residents') }}" 
                   class="flex items-center gap-3 px-3.5 py-3 rounded-xl font-medium text-sm transition-all duration-200 {{ request()->routeIs('sub_admin.left_residents*') ? 'bg-blue-600 text-white shadow-lg shadow-blue-600/30' : 'text-slate-400 hover:text-white hover:bg-slate-800/60' }}">
                    <i class="fa-solid fa-user-xmark w-5 text-center text-rose-400"></i> Left / Exited Residents
                </a>
                <a href="{{ route('sub_admin.terms_conditions') }}" 
                   class="flex items-center gap-3 px-3.5 py-3 rounded-xl font-medium text-sm transition-all duration-200 {{ request()->routeIs('sub_admin.terms_conditions*') ? 'bg-blue-600 text-white shadow-lg shadow-blue-600/30' : 'text-slate-400 hover:text-white hover:bg-slate-800/60' }}">
                    <i class="fa-solid fa-file-contract w-5 text-center text-indigo-400"></i> Terms & Conditions
                </a>
                <a href="{{ route('sub_admin.daily_summary') }}" 
                   class="flex items-center gap-3 px-3.5 py-3 rounded-xl font-medium text-sm transition-all duration-200 {{ request()->routeIs('sub_admin.daily_summary*') ? 'bg-blue-600 text-white shadow-lg shadow-blue-600/30' : 'text-slate-400 hover:text-white hover:bg-slate-800/60' }}">
                    <i class="fa-solid fa-chart-pie w-5 text-center text-emerald-400"></i> Daily Branch Summary
                </a>
                <a href="{{ route('sub_admin.inquiries') }}" 
                   class="flex items-center gap-3 px-3.5 py-3 rounded-xl font-medium text-sm transition-all duration-200 {{ request()->routeIs('sub_admin.inquiries*') ? 'bg-blue-600 text-white shadow-lg shadow-blue-600/30' : 'text-slate-400 hover:text-white hover:bg-slate-800/60' }}">
                    <i class="fa-solid fa-phone-volume w-5 text-center text-amber-400"></i> Inquiries & Deposits
                </a>
                <a href="{{ route('sub_admin.ac_bills') }}" 
                   class="flex items-center gap-3 px-3.5 py-3 rounded-xl font-medium text-sm transition-all duration-200 {{ request()->routeIs('sub_admin.ac_bills*') ? 'bg-blue-600 text-white shadow-lg shadow-blue-600/30' : 'text-slate-400 hover:text-white hover:bg-slate-800/60' }}">
                    <i class="fa-solid fa-snowflake w-5 text-center text-cyan-400"></i> AC Bill & Expenses
                </a>
                <a href="{{ route('super_admin.terms_conditions') }}" 
                   class="flex items-center gap-3 px-3.5 py-3 rounded-xl font-medium text-sm transition-all duration-200 {{ request()->routeIs('super_admin.terms_conditions*') ? 'bg-blue-600 text-white shadow-lg shadow-blue-600/30' : 'text-slate-400 hover:text-white hover:bg-slate-800/60' }}">
                    <i class="fa-solid fa-file-contract w-5 text-center text-indigo-400"></i> Terms & Conditions
                </a>
                <a href="{{ route('super_admin.daily_summary') }}" 
                   class="flex items-center gap-3 px-3.5 py-3 rounded-xl font-medium text-sm transition-all duration-200 {{ request()->routeIs('super_admin.daily_summary*') ? 'bg-blue-600 text-white shadow-lg shadow-blue-600/30' : 'text-slate-400 hover:text-white hover:bg-slate-800/60' }}">
                    <i class="fa-solid fa-chart-pie w-5 text-center text-emerald-400"></i> Daily Branch Summary
                </a>
                <a href="{{ route('super_admin.inquiries') }}" 
                   class="flex items-center gap-3 px-3.5 py-3 rounded-xl font-medium text-sm transition-all duration-200 {{ request()->routeIs('super_admin.inquiries*') ? 'bg-blue-600 text-white shadow-lg shadow-blue-600/30' : 'text-slate-400 hover:text-white hover:bg-slate-800/60' }}">
                    <i class="fa-solid fa-phone-volume w-5 text-center text-amber-400"></i> Inquiries & Deposits
                </a>
                <a href="{{ route('super_admin.ac_bills') }}" 
                   class="flex items-center gap-3 px-3.5 py-3 rounded-xl font-medium text-sm transition-all duration-200 {{ request()->routeIs('super_admin.ac_bills*') ? 'bg-blue-600 text-white shadow-lg shadow-blue-600/30' : 'text-slate-400 hover:text-white hover:bg-slate-800/60' }}">
                    <i class="fa-solid fa-snowflake w-5 text-center text-cyan-400"></i> AC Bill & Expenses
                </a>
                <button type="button" @click="changePasswordModalOpen = true" 
                        class="w-full flex items-center gap-3 px-3.5 py-3 rounded-xl font-medium text-sm text-slate-400 hover:text-white hover:bg-slate-800/60 transition-all duration-200">
                    <i class="fa-solid fa-key w-5 text-center text-amber-400"></i> Change Password
                </button>
                <form action="{{ route('logout') }}" method="POST" class="w-full pt-1.5 mt-1.5 border-t border-slate-800/60">
                    @csrf
                    <button type="submit" class="w-full flex items-center gap-3 px-3.5 py-3 rounded-xl font-medium text-sm text-rose-400 hover:text-white hover:bg-rose-900/30 transition-all duration-200">
                        <i class="fa-solid fa-right-from-bracket w-5 text-center"></i> Logout Account
                    </button>
                </form>
            @else
                <!-- Super Admin Menu -->
                <a href="{{ route('super_admin.dashboard') }}" 
                   class="flex items-center gap-3 px-3.5 py-3 rounded-xl font-medium text-sm transition-all duration-200 {{ request()->routeIs('super_admin.dashboard') ? 'bg-blue-600 text-white shadow-lg shadow-blue-600/30' : 'text-slate-400 hover:text-white hover:bg-slate-800/60' }}">
                    <i class="fa-solid fa-chart-pie w-5 text-center"></i> Executive Dashboard
                </a>
                <a href="{{ route('super_admin.branches') }}" 
                   class="flex items-center gap-3 px-3.5 py-3 rounded-xl font-medium text-sm transition-all duration-200 {{ request()->routeIs('super_admin.branches') ? 'bg-blue-600 text-white shadow-lg shadow-blue-600/30' : 'text-slate-400 hover:text-white hover:bg-slate-800/60' }}">
                    <i class="fa-solid fa-network-wired w-5 text-center"></i> Branch Management
                </a>
                <a href="{{ route('super_admin.sub_admins') }}" 
                   class="flex items-center gap-3 px-3.5 py-3 rounded-xl font-medium text-sm transition-all duration-200 {{ request()->routeIs('super_admin.sub_admins') ? 'bg-blue-600 text-white shadow-lg shadow-blue-600/30' : 'text-slate-400 hover:text-white hover:bg-slate-800/60' }}">
                    <i class="fa-solid fa-user-shield w-5 text-center"></i> Sub Admin Management
                </a>
                <a href="{{ route('super_admin.rooms_master') }}" 
                   class="flex items-center gap-3 px-3.5 py-3 rounded-xl font-medium text-sm transition-all duration-200 {{ request()->routeIs('super_admin.rooms_master') ? 'bg-blue-600 text-white shadow-lg shadow-blue-600/30' : 'text-slate-400 hover:text-white hover:bg-slate-800/60' }}">
                    <i class="fa-solid fa-door-open w-5 text-center"></i> Master Room Matrix
                </a>
                <a href="{{ route('super_admin.students') }}" 
                   class="flex items-center justify-between px-3.5 py-3 rounded-xl font-medium text-sm transition-all duration-200 {{ request()->routeIs('super_admin.students') ? 'bg-blue-600 text-white shadow-lg shadow-blue-600/30' : 'text-slate-400 hover:text-white hover:bg-slate-800/60' }}">
                    <span class="flex items-center gap-3">
                        <i class="fa-solid fa-users w-5 text-center"></i> Student Directory
                    </span>
                    <span id="badge-verifications-super" class="{{ isset($pendingRegistrationCount) && $pendingRegistrationCount > 0 ? '' : 'hidden' }} bg-rose-500 text-white text-xs font-bold px-2 py-0.5 rounded-full">{{ $pendingRegistrationCount ?? 0 }}</span>
                </a>
                <a href="{{ route('super_admin.left_residents') }}" 
                   class="flex items-center gap-3 px-3.5 py-3 rounded-xl font-medium text-sm transition-all duration-200 {{ request()->routeIs('super_admin.left_residents*') ? 'bg-blue-600 text-white shadow-lg shadow-blue-600/30' : 'text-slate-400 hover:text-white hover:bg-slate-800/60' }}">
                    <i class="fa-solid fa-user-xmark w-5 text-center text-rose-400"></i> Left / Exited Residents
                </a>
                <a href="{{ route('super_admin.finance') }}" 
                   class="flex items-center justify-between px-3.5 py-3 rounded-xl font-medium text-sm transition-all duration-200 {{ request()->routeIs('super_admin.finance') ? 'bg-blue-600 text-white shadow-lg shadow-blue-600/30' : 'text-slate-400 hover:text-white hover:bg-slate-800/60' }}">
                    <span class="flex items-center gap-3">
                        <i class="fa-solid fa-wallet w-5 text-center"></i> Financial & Revenue Hub
                    </span>
                    <span id="badge-rent-super" class="{{ isset($pendingPaymentCount) && $pendingPaymentCount > 0 ? '' : 'hidden' }} bg-amber-500 text-white text-xs font-bold px-2 py-0.5 rounded-full">{{ $pendingPaymentCount ?? 0 }}</span>
                </a>
                <a href="{{ route('super_admin.settings') }}" 
                   class="flex items-center gap-3 px-3.5 py-3 rounded-xl font-medium text-sm transition-all duration-200 {{ request()->routeIs('super_admin.settings') ? 'bg-blue-600 text-white shadow-lg shadow-blue-600/30' : 'text-slate-400 hover:text-white hover:bg-slate-800/60' }}">
                    <i class="fa-solid fa-sliders w-5 text-center"></i> Audit Logs & Settings
                </a>
                <a href="{{ route('super_admin.sessions') }}" 
                   class="flex items-center gap-3 px-3.5 py-3 rounded-xl font-medium text-sm transition-all duration-200 {{ request()->routeIs('super_admin.sessions*') ? 'bg-blue-600 text-white shadow-lg shadow-blue-600/30' : 'text-slate-400 hover:text-white hover:bg-slate-800/60' }}">
                    <i class="fa-solid fa-laptop-code w-5 text-center text-emerald-400"></i> Active Sessions
                </a>
                <a href="{{ route('super_admin.password_requests') }}" 
                   class="flex items-center justify-between px-3.5 py-3 rounded-xl font-medium text-sm transition-all duration-200 {{ request()->routeIs('super_admin.password_requests*') ? 'bg-blue-600 text-white shadow-lg shadow-blue-600/30' : 'text-slate-400 hover:text-white hover:bg-slate-800/60' }}">
                    <span class="flex items-center gap-3">
                        <i class="fa-solid fa-user-lock w-5 text-center"></i> Password Requests
                    </span>
                    <span id="badge-super-password-resets" class="hidden bg-amber-500 text-white text-xs font-bold px-2 py-0.5 rounded-full">0</span>
                </a>
                <a href="{{ route('super_admin.terms_conditions') }}" 
                   class="flex items-center gap-3 px-3.5 py-3 rounded-xl font-medium text-sm transition-all duration-200 {{ request()->routeIs('super_admin.terms_conditions*') ? 'bg-blue-600 text-white shadow-lg shadow-blue-600/30' : 'text-slate-400 hover:text-white hover:bg-slate-800/60' }}">
                    <i class="fa-solid fa-file-contract w-5 text-center text-indigo-400"></i> Terms & Conditions
                </a>
                <a href="{{ route('super_admin.daily_summary') }}" 
                   class="flex items-center gap-3 px-3.5 py-3 rounded-xl font-medium text-sm transition-all duration-200 {{ request()->routeIs('super_admin.daily_summary*') ? 'bg-blue-600 text-white shadow-lg shadow-blue-600/30' : 'text-slate-400 hover:text-white hover:bg-slate-800/60' }}">
                    <i class="fa-solid fa-chart-pie w-5 text-center text-emerald-400"></i> Daily Branch Summary
                </a>
                <a href="{{ route('super_admin.inquiries') }}" 
                   class="flex items-center gap-3 px-3.5 py-3 rounded-xl font-medium text-sm transition-all duration-200 {{ request()->routeIs('super_admin.inquiries*') ? 'bg-blue-600 text-white shadow-lg shadow-blue-600/30' : 'text-slate-400 hover:text-white hover:bg-slate-800/60' }}">
                    <i class="fa-solid fa-phone-volume w-5 text-center text-amber-400"></i> Inquiries & Deposits
                </a>
                <a href="{{ route('super_admin.ac_bills') }}" 
                   class="flex items-center gap-3 px-3.5 py-3 rounded-xl font-medium text-sm transition-all duration-200 {{ request()->routeIs('super_admin.ac_bills*') ? 'bg-blue-600 text-white shadow-lg shadow-blue-600/30' : 'text-slate-400 hover:text-white hover:bg-slate-800/60' }}">
                    <i class="fa-solid fa-snowflake w-5 text-center text-cyan-400"></i> AC Bill & Expenses
                </a>
                <button type="button" @click="changePasswordModalOpen = true" 
                        class="w-full flex items-center gap-3 px-3.5 py-3 rounded-xl font-medium text-sm text-slate-400 hover:text-white hover:bg-slate-800/60 transition-all duration-200">
                    <i class="fa-solid fa-key w-5 text-center text-amber-400"></i> Change Password
                </button>
                <form action="{{ route('logout') }}" method="POST" class="w-full pt-1.5 mt-1.5 border-t border-slate-800/60">
                    @csrf
                    <button type="submit" class="w-full flex items-center gap-3 px-3.5 py-3 rounded-xl font-medium text-sm text-rose-400 hover:text-white hover:bg-rose-900/30 transition-all duration-200">
                        <i class="fa-solid fa-right-from-bracket w-5 text-center"></i> Logout Account
                    </button>
                </form>
            @endif
        </nav>
        
        <!-- Sidebar Footer -->
        <div class="p-4 border-t border-slate-800 text-center shrink-0">
            <p class="text-xs text-slate-500">© 2026 Rudra Group PG v2.4</p>
        </div>
    </aside>

    <!-- Main Content Area Container -->
    <div class="flex-1 flex flex-col min-w-0">
        <!-- Sticky Navbar Header -->
        <header class="bg-white dark:bg-slate-800 border-b border-slate-200 dark:border-slate-700 sticky top-0 z-30 px-3 sm:px-6 py-2.5 flex items-center justify-between shadow-xs transition-colors duration-200">
            <!-- Left Side: Mobile Toggle, Breadcrumbs & Title -->
            <div class="flex items-center gap-2 sm:gap-4 min-w-0">
                <button @click="sidebarOpen = true" class="lg:hidden text-slate-600 dark:text-slate-300 hover:text-slate-900 dark:hover:text-white p-2 rounded-xl border border-slate-200 dark:border-slate-700 shrink-0">
                    <i class="fa-solid fa-bars text-base"></i>
                </button>
                <div class="min-w-0">
                    <!-- Breadcrumbs Component -->
                    <nav class="hidden sm:flex items-center gap-1.5 text-xs text-slate-400 dark:text-slate-400 font-medium mb-0.5">
                        <span>Portal</span>
                        <i class="fa-solid fa-chevron-right text-[10px]"></i>
                        <span>{{ request()->is('sub-admin*') ? 'Sub Admin' : 'Super Admin' }}</span>
                        <i class="fa-solid fa-chevron-right text-[10px]"></i>
                        <span class="text-blue-600 dark:text-blue-400 font-semibold truncate">@yield('page_title', 'Dashboard')</span>
                    </nav>
                    <h2 class="text-sm sm:text-base lg:text-lg font-bold text-slate-900 dark:text-white tracking-tight truncate max-w-[130px] sm:max-w-xs md:max-w-none">@yield('page_title', 'Dashboard')</h2>
                </div>
            </div>

            <!-- Center: Global Search Input Placeholder -->
            <div class="hidden md:flex items-center max-w-xs w-full">
                <div class="relative w-full">
                    <span class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                        <i class="fa-solid fa-magnifying-glass text-sm"></i>
                    </span>
                    <input type="text" 
                           placeholder="Search resident, room, UTR... (Ctrl+K)" 
                           @keydown.window.prevent.ctrl.k="searchModalOpen = true"
                           class="w-full pl-9 pr-4 py-1.5 bg-slate-100 dark:bg-slate-700/60 border border-slate-200 dark:border-slate-600 rounded-xl text-xs text-slate-900 dark:text-white placeholder-slate-400 focus:outline-hidden focus:ring-2 focus:ring-blue-500 transition-colors">
                </div>
            </div>

            <!-- Right Side: Dark Mode Toggle, Notifications & Profile -->
            <div class="flex items-center gap-1.5 sm:gap-3 shrink-0">
                <!-- Dark Mode Toggle Button -->
                <button @click="darkMode = !darkMode" 
                        class="p-2 rounded-xl border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-700 transition-colors"
                        title="Toggle Light / Dark Mode">
                    <template x-if="!darkMode">
                        <i class="fa-solid fa-moon text-sm sm:text-base text-amber-500"></i>
                    </template>
                    <template x-if="darkMode">
                        <i class="fa-solid fa-sun text-sm sm:text-base text-amber-400"></i>
                    </template>
                </button>

                <!-- Notifications Bell Dropdown -->
                <div class="relative">
                    <button @click="notificationOpen = !notificationOpen" @click.away="notificationOpen = false"
                            class="p-2 rounded-xl border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-700 transition-colors relative">
                        <i class="fa-solid fa-bell text-sm sm:text-base"></i>
                        <span id="badge-notifications-bell" class="{{ isset($systemNotifications) && count($systemNotifications) > 0 ? '' : 'hidden' }} absolute -top-1 -right-1 w-4 h-4 bg-rose-500 text-white text-[10px] font-bold rounded-full flex items-center justify-center">{{ isset($systemNotifications) ? count($systemNotifications) : 0 }}</span>
                    </button>

                    <!-- Notifications Drawer -->
                    <div x-show="notificationOpen"
                         x-cloak
                         x-transition:enter="transition ease-out duration-100"
                         x-transition:enter-start="transform opacity-0 scale-95"
                         x-transition:enter-end="transform opacity-100 scale-100"
                         x-transition:leave="transition ease-in duration-75"
                         x-transition:leave-start="transform opacity-100 scale-100"
                         x-transition:leave-end="transform opacity-0 scale-95"
                         class="absolute right-0 mt-2 w-72 sm:w-80 bg-white dark:bg-slate-800 rounded-2xl shadow-xl border border-slate-100 dark:border-slate-700 py-2 z-50">
                        <div class="px-4 py-2 border-b border-slate-100 dark:border-slate-700 flex items-center justify-between">
                            <span class="text-xs font-bold text-slate-900 dark:text-white uppercase tracking-wider">System Alerts</span>
                            @if(isset($systemNotifications) && count($systemNotifications) > 0)
                                <span class="text-[10px] bg-blue-100 text-blue-700 dark:bg-blue-900/60 dark:text-blue-300 font-semibold px-2 py-0.5 rounded-full">{{ count($systemNotifications) }} New</span>
                            @endif
                        </div>
                        <div class="max-h-64 overflow-y-auto divide-y divide-slate-100 dark:divide-slate-700/60">
                            @if(isset($systemNotifications) && count($systemNotifications) > 0)
                                @foreach($systemNotifications as $notification)
                                    <a href="{{ $notification['link'] }}" class="p-3 block hover:bg-slate-50 dark:hover:bg-slate-700/40 transition-colors">
                                        <div class="flex items-center justify-between text-xs mb-1">
                                            <span class="font-semibold text-slate-900 dark:text-white">{{ $notification['title'] }}</span>
                                            <span class="text-[10px] text-slate-400">{{ $notification['time'] }}</span>
                                        </div>
                                        <p class="text-xs text-slate-500 dark:text-slate-400">{{ $notification['message'] }}</p>
                                    </a>
                                @endforeach
                            @else
                                <div class="p-4 text-center text-xs text-slate-500 dark:text-slate-400">
                                    No new notifications.
                                </div>
                            @endif
                        </div>
                    </div>
                </div>

                <!-- Role Switcher Pill (Responsive) -->
                @auth
                    @if(auth()->user()->role === 'SUPER_ADMIN')
                        <div class="hidden sm:flex bg-slate-100 dark:bg-slate-700 p-1 rounded-full border border-slate-200 dark:border-slate-600 items-center">
                            <div class="px-2.5 py-1 rounded-full text-[11px] sm:text-xs font-semibold transition-all duration-200 bg-slate-900 text-white dark:bg-blue-600 shadow-xs">
                                🛡️ Executive
                            </div>
                        </div>
                    @else
                        <div class="hidden sm:flex bg-blue-50 dark:bg-blue-900/40 border border-blue-200 dark:border-blue-800 text-blue-700 dark:text-blue-300 px-2.5 py-1 rounded-full text-[11px] sm:text-xs font-semibold items-center gap-1">
                            <i class="fa-solid fa-shield-halved"></i> Sub Admin Desk
                        </div>
                    @endif
                @endauth

                <!-- User Profile Dropdown -->
                <div class="relative">
                    <button @click="profileDropdownOpen = !profileDropdownOpen" @click.away="profileDropdownOpen = false" 
                            class="flex items-center gap-2 p-1.5 rounded-xl border border-slate-200 dark:border-slate-700 hover:bg-slate-50 dark:hover:bg-slate-700 transition-colors">
                        <div class="w-8 h-8 rounded-lg bg-blue-600 text-white flex items-center justify-center font-bold text-sm shadow-xs">
                            {{ auth()->check() ? strtoupper(substr(auth()->user()->name, 0, 1)) : 'A' }}
                        </div>
                        <i class="fa-solid fa-chevron-down text-xs text-slate-400 px-1"></i>
                    </button>

                    <!-- Dropdown Menu -->
                    <div x-show="profileDropdownOpen" 
                         x-cloak
                         x-transition:enter="transition ease-out duration-100"
                         x-transition:enter-start="transform opacity-0 scale-95"
                         x-transition:enter-end="transform opacity-100 scale-100"
                         x-transition:leave="transition ease-in duration-75"
                         x-transition:leave-start="transform opacity-100 scale-100"
                         x-transition:leave-end="transform opacity-0 scale-95"
                         class="absolute right-0 mt-2 w-56 bg-white dark:bg-slate-800 rounded-2xl shadow-xl border border-slate-100 dark:border-slate-700 py-2 z-50">
                        <div class="px-4 py-2.5 border-b border-slate-100 dark:border-slate-700">
                            <p class="text-sm font-bold text-slate-900 dark:text-white">{{ auth()->check() ? auth()->user()->name : 'Administrator Desk' }}</p>
                            <p class="text-xs text-slate-500 dark:text-slate-400">{{ auth()->check() ? auth()->user()->email : 'admin@rudrapg.com' }}</p>
                            <div class="mt-1.5">
                                <span class="text-[10px] font-semibold px-2 py-0.5 rounded-full {{ auth()->check() && auth()->user()->role === 'SUPER_ADMIN' ? 'bg-blue-100 text-blue-700 dark:bg-blue-900/60 dark:text-blue-300' : 'bg-cyan-100 text-cyan-700 dark:bg-cyan-900/60 dark:text-cyan-300' }}">
                                    {{ auth()->check() && auth()->user()->role === 'SUPER_ADMIN' ? 'SUPER ADMIN' : 'SUB ADMIN' }}
                                </span>
                            </div>
                        </div>
                        @if(auth()->check() && auth()->user()->role === 'SUPER_ADMIN')
                            <a href="{{ route('super_admin.settings') }}" class="flex items-center gap-2.5 px-4 py-2.5 text-sm text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-700/60">
                                <i class="fa-solid fa-sliders text-slate-400"></i> System Settings
                            </a>
                        @endif
                        <button type="button" @click="profileDropdownOpen = false; changePasswordModalOpen = true" class="w-full flex items-center gap-2.5 px-4 py-2.5 text-sm text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-700/60 transition-colors">
                            <i class="fa-solid fa-key text-amber-500"></i> Change Password
                        </button>
                        <div class="border-t border-slate-100 dark:border-slate-700 my-1"></div>
                        <form id="logout-form" action="{{ route('logout') }}" method="POST" class="hidden">
                            @csrf
                        </form>
                        <button onclick="confirmLogout()" class="w-full flex items-center gap-2.5 px-4 py-2.5 text-sm text-rose-600 dark:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-950/40 font-medium">
                            <i class="fa-solid fa-right-from-bracket"></i> Sign Out
                        </button>
                    </div>
                </div>
            </div>
        </header>

        <!-- Dynamic Body Page Content -->
        <main class="flex-1 p-4 lg:p-8 w-full mx-auto">
            @yield('content')
        </main>
    </div>
</div>

    <!-- Universal Change Password Modal (For Super Admin and Sub Admin) -->
    <div x-show="changePasswordModalOpen" 
         x-cloak
         class="fixed inset-0 z-50 overflow-y-auto"
         aria-labelledby="modal-title" role="dialog" aria-modal="true">
        <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:block sm:p-0">
            <!-- Modal Backdrop -->
            <div x-show="changePasswordModalOpen"
                 x-transition:enter="ease-out duration-300"
                 x-transition:enter-start="opacity-0"
                 x-transition:enter-end="opacity-100"
                 x-transition:leave="ease-in duration-200"
                 x-transition:leave-start="opacity-100"
                 x-transition:leave-end="opacity-0"
                 @click="changePasswordModalOpen = false"
                 class="fixed inset-0 bg-slate-900/80 backdrop-blur-xs transition-opacity" 
                 aria-hidden="true"></div>

            <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>

            <div x-show="changePasswordModalOpen"
                 x-transition:enter="ease-out duration-300"
                 x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                 x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                 x-transition:leave="ease-in duration-200"
                 x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                 x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                 x-data="{ showCur: false, showNew: false, showConf: false }"
                 class="inline-block align-bottom bg-white dark:bg-slate-800 rounded-3xl text-left overflow-hidden shadow-2xl transform transition-all sm:my-8 sm:align-middle sm:max-w-md sm:w-full border border-slate-200 dark:border-slate-700">
                
                <!-- Modal Header -->
                <div class="px-6 pt-6 pb-4 border-b border-slate-100 dark:border-slate-700/80 flex items-center justify-between">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-2xl bg-amber-500/10 dark:bg-amber-500/20 text-amber-500 flex items-center justify-center font-bold text-lg">
                            <i class="fa-solid fa-key"></i>
                        </div>
                        <div>
                            <h3 class="text-base font-bold text-slate-900 dark:text-white">Change Account Password</h3>
                            <p class="text-xs text-slate-500 dark:text-slate-400">Update your account login security</p>
                        </div>
                    </div>
                    <button type="button" @click="changePasswordModalOpen = false" class="text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 p-1.5 rounded-lg transition-colors">
                        <i class="fa-solid fa-xmark text-lg"></i>
                    </button>
                </div>

                <!-- Modal Body & Form -->
                <form id="global-change-password-form" class="p-6 space-y-4">
                    @csrf
                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">Current Password</label>
                        <div class="relative">
                            <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                                <i class="fa-solid fa-lock text-xs"></i>
                            </span>
                            <input :type="showCur ? 'text' : 'password'" 
                                   name="current_password" 
                                   id="modal-current-password"
                                   required 
                                   autocomplete="current-password"
                                   placeholder="Enter current password" 
                                   class="w-full pl-9 pr-10 py-2.5 bg-slate-50 dark:bg-slate-900/60 border border-slate-200 dark:border-slate-700 rounded-xl text-sm text-slate-900 dark:text-white placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-500 transition-all">
                            <button type="button" @click="showCur = !showCur" class="absolute inset-y-0 right-0 pr-3 flex items-center text-slate-400 hover:text-slate-600 dark:hover:text-slate-200">
                                <i class="fa-solid text-xs" :class="showCur ? 'fa-eye-slash' : 'fa-eye'"></i>
                            </button>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">New Password</label>
                        <div class="relative">
                            <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                                <i class="fa-solid fa-shield-halved text-xs"></i>
                            </span>
                            <input :type="showNew ? 'text' : 'password'" 
                                   name="password" 
                                   id="modal-new-password"
                                   required 
                                   minlength="6"
                                   autocomplete="new-password"
                                   placeholder="At least 6 characters" 
                                   class="w-full pl-9 pr-10 py-2.5 bg-slate-50 dark:bg-slate-900/60 border border-slate-200 dark:border-slate-700 rounded-xl text-sm text-slate-900 dark:text-white placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-500 transition-all">
                            <button type="button" @click="showNew = !showNew" class="absolute inset-y-0 right-0 pr-3 flex items-center text-slate-400 hover:text-slate-600 dark:hover:text-slate-200">
                                <i class="fa-solid text-xs" :class="showNew ? 'fa-eye-slash' : 'fa-eye'"></i>
                            </button>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">Confirm New Password</label>
                        <div class="relative">
                            <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                                <i class="fa-solid fa-check-double text-xs"></i>
                            </span>
                            <input :type="showConf ? 'text' : 'password'" 
                                   name="password_confirmation" 
                                   id="modal-confirm-password"
                                   required 
                                   minlength="6"
                                   autocomplete="new-password"
                                   placeholder="Re-enter new password" 
                                   class="w-full pl-9 pr-10 py-2.5 bg-slate-50 dark:bg-slate-900/60 border border-slate-200 dark:border-slate-700 rounded-xl text-sm text-slate-900 dark:text-white placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-500 transition-all">
                            <button type="button" @click="showConf = !showConf" class="absolute inset-y-0 right-0 pr-3 flex items-center text-slate-400 hover:text-slate-600 dark:hover:text-slate-200">
                                <i class="fa-solid text-xs" :class="showConf ? 'fa-eye-slash' : 'fa-eye'"></i>
                            </button>
                        </div>
                    </div>

                    <div class="pt-4 flex items-center justify-end gap-3 border-t border-slate-100 dark:border-slate-700/80">
                        <button type="button" @click="changePasswordModalOpen = false" 
                                class="px-4 py-2.5 text-xs font-semibold text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-700 rounded-xl transition-all">
                            Cancel
                        </button>
                        <button type="submit" id="btn-submit-change-password"
                                class="px-5 py-2.5 bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold rounded-xl shadow-md shadow-blue-500/20 transition-all flex items-center gap-2">
                            <i class="fa-solid fa-shield-check"></i>
                            <span>Update Password</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

<script>
    // Global SweetAlert2 Logout Confirmation
    function confirmLogout() {
        Swal.fire({
            title: 'Confirm Sign Out?',
            text: "Are you sure you want to end your current session?",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#0F172A',
            cancelButtonColor: '#94A3B8',
            confirmButtonText: 'Yes, Sign Out'
        }).then((result) => {
            if (result.isConfirmed) {
                document.getElementById('logout-form').submit();
            }
        });
    }

    // Configure Toastr Options Globally
    toastr.options = {
        "closeButton": true,
        "progressBar": true,
        "positionClass": "toast-top-right",
        "timeOut": "4000"
    };

    // Automatic Session Flash Notifications
    @if(session('success'))
        toastr.success({!! json_encode(session('success')) !!});
    @endif
    @if(session('error'))
        toastr.error({!! json_encode(session('error')) !!});
    @endif
    @if(session('warning'))
        toastr.warning({!! json_encode(session('warning')) !!});
    @endif
    @if(session('info'))
        toastr.info({!! json_encode(session('info')) !!});
    @endif
    @if(isset($errors) && $errors->any())
        @foreach($errors->all() as $err)
            toastr.error({!! json_encode($err) !!}, "Validation Error");
        @endforeach
    @endif

    // Global Safe Clipboard Copy Helper
    window.copyPasswordText = function(pwd) {
        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(pwd).then(() => {
                toastr.success('Password copied to clipboard!');
            }).catch(() => {
                prompt('Copy password:', pwd);
            });
        } else {
            const ta = document.createElement('textarea');
            ta.value = pwd;
            ta.style.position = 'fixed';
            ta.style.opacity = '0';
            document.body.appendChild(ta);
            ta.select();
            try {
                document.execCommand('copy');
                toastr.success('Password copied to clipboard!');
            } catch(e) {
                prompt('Copy password:', pwd);
            }
            document.body.removeChild(ta);
        }
    };

    // Real-Time Sidebar & Notification Count Badges Update
    function updateSidebarBadges() {
        const isSubAdmin = window.location.pathname.includes('/sub-admin');
        const isSuperAdmin = window.location.pathname.includes('/super-admin');
        
        let endpoint = '';
        if (isSubAdmin) {
            endpoint = "{{ route('sub_admin.sidebar_counts') }}";
        } else if (isSuperAdmin) {
            endpoint = "{{ route('super_admin.sidebar_counts') }}";
        } else {
            return;
        }

        fetch(endpoint, {
            headers: {
                "Accept": "application/json"
            }
        })
        .then(res => {
            if (!res.ok) throw new Error('API offline');
            return res.json();
        })
        .then(data => {
            // 1. Sub Admin Badges
            const regBadge = document.getElementById('badge-verifications');
            if (regBadge) {
                if (data.pending_registrations > 0) {
                    regBadge.textContent = data.pending_registrations;
                    regBadge.classList.remove('hidden');
                } else {
                    regBadge.classList.add('hidden');
                }
            }

            const paymentBadge = document.getElementById('badge-rent');
            if (paymentBadge) {
                if (data.pending_payments > 0) {
                    paymentBadge.textContent = data.pending_payments;
                    paymentBadge.classList.remove('hidden');
                } else {
                    paymentBadge.classList.add('hidden');
                }
            }

            const complaintBadge = document.getElementById('badge-complaints');
            if (complaintBadge) {
                if (data.pending_complaints > 0) {
                    complaintBadge.textContent = data.pending_complaints;
                    complaintBadge.classList.remove('hidden');
                } else {
                    complaintBadge.classList.add('hidden');
                }
            }

            const resetBadgeSub = document.getElementById('badge-sub-password-resets');
            if (resetBadgeSub) {
                if (data.pending_password_resets > 0) {
                    resetBadgeSub.textContent = data.pending_password_resets;
                    resetBadgeSub.classList.remove('hidden');
                } else {
                    resetBadgeSub.classList.add('hidden');
                }
            }

            // 2. Super Admin Badges
            const regBadgeSuper = document.getElementById('badge-verifications-super');
            if (regBadgeSuper) {
                if (data.pending_registrations > 0) {
                    regBadgeSuper.textContent = data.pending_registrations;
                    regBadgeSuper.classList.remove('hidden');
                } else {
                    regBadgeSuper.classList.add('hidden');
                }
            }

            const paymentBadgeSuper = document.getElementById('badge-rent-super');
            if (paymentBadgeSuper) {
                if (data.pending_payments > 0) {
                    paymentBadgeSuper.textContent = data.pending_payments;
                    paymentBadgeSuper.classList.remove('hidden');
                } else {
                    paymentBadgeSuper.classList.add('hidden');
                }
            }

            const resetBadgeSuper = document.getElementById('badge-super-password-resets');
            if (resetBadgeSuper) {
                if (data.pending_password_resets > 0) {
                    resetBadgeSuper.textContent = data.pending_password_resets;
                    resetBadgeSuper.classList.remove('hidden');
                } else {
                    resetBadgeSuper.classList.add('hidden');
                }
            }

            // 3. Header Notification Bell Badge
            const bellBadge = document.getElementById('badge-notifications-bell');
            if (bellBadge) {
                const totalAlerts = (data.pending_registrations || 0) + (data.pending_payments || 0) + (data.pending_complaints || 0) + (data.pending_password_resets || 0);
                if (totalAlerts > 0) {
                    bellBadge.textContent = totalAlerts;
                    bellBadge.classList.remove('hidden');
                } else {
                    bellBadge.classList.add('hidden');
                }
            }

            // 4. Sub Admin Dashboard Dynamic KPI Updates
            const dbOccupancyRate = document.getElementById('db-occupancy-rate');
            if (dbOccupancyRate) {
                dbOccupancyRate.textContent = data.occupancy_rate;
            }
            const dbOccupiedBedsLabel = document.getElementById('db-occupied-beds-label');
            if (dbOccupiedBedsLabel) {
                dbOccupiedBedsLabel.textContent = `🟢 ${data.occupied_beds} / ${data.total_beds} Beds Occupied`;
            }
            const dbPendingVerifications = document.getElementById('db-pending-verifications');
            if (dbPendingVerifications) {
                dbPendingVerifications.textContent = data.pending_verifications;
            }
            const dbOverdueRents = document.getElementById('db-overdue-rents');
            if (dbOverdueRents) {
                dbOverdueRents.textContent = data.overdue_rents;
            }
            const dbMonthlyRevenue = document.getElementById('db-monthly-revenue');
            if (dbMonthlyRevenue) {
                dbMonthlyRevenue.textContent = data.monthly_revenue;
            }
            const dbBreakdownOccupied = document.getElementById('db-breakdown-occupied');
            if (dbBreakdownOccupied) {
                dbBreakdownOccupied.textContent = data.occupied_beds;
            }
            const dbBreakdownAvailable = document.getElementById('db-breakdown-available');
            if (dbBreakdownAvailable) {
                dbBreakdownAvailable.textContent = data.available_beds;
            }
            if (window.occupancyDoughnut) {
                window.occupancyDoughnut.data.datasets[0].data = [data.occupied_beds, data.available_beds];
                window.occupancyDoughnut.update();
            }
        })
        .catch(err => {
            console.debug('Badge sync deferred:', err.message);
        });
    }

    // Initialize and sync every 10 seconds
    updateSidebarBadges();
    setInterval(updateSidebarBadges, 10000);

    // Global Change Password Handler (Super Admin & Sub Admin)
    document.addEventListener("DOMContentLoaded", function () {
        const changePwdForm = document.getElementById("global-change-password-form");
        if (changePwdForm) {
            changePwdForm.addEventListener("submit", function (e) {
                e.preventDefault();
                const submitBtn = document.getElementById("btn-submit-change-password");
                const originalHtml = submitBtn.innerHTML;

                const curPwd = document.getElementById("modal-current-password").value;
                const newPwd = document.getElementById("modal-new-password").value;
                const confPwd = document.getElementById("modal-confirm-password").value;

                if (!curPwd) {
                    toastr.warning("Please enter your current password.");
                    return;
                }
                if (newPwd.length < 6) {
                    toastr.warning("New password must be at least 6 characters.");
                    return;
                }
                if (newPwd !== confPwd) {
                    toastr.warning("New password and confirmation do not match.");
                    return;
                }

                submitBtn.disabled = true;
                submitBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Updating...';

                const formData = new FormData(changePwdForm);
                const isSubAdmin = window.location.pathname.includes('/sub-admin');
                const targetUrl = isSubAdmin ? "{{ route('sub_admin.change_password') }}" : "{{ route('super_admin.change_password') }}";

                fetch(targetUrl, {
                    method: "POST",
                    headers: {
                        "X-CSRF-TOKEN": "{{ csrf_token() }}",
                        "Accept": "application/json"
                    },
                    body: formData
                })
                .then(async res => {
                    const data = await res.json();
                    if (!res.ok) {
                        if (res.status === 422 && data.errors) {
                            let firstError = "";
                            for (const field in data.errors) {
                                firstError = data.errors[field][0];
                                break;
                            }
                            toastr.error(firstError || data.message, "Validation Error");
                            return Promise.reject("Validation Error");
                        }
                        return Promise.reject(data.message || "Failed to update password.");
                    }
                    return data;
                })
                .then(data => {
                    toastr.success(data.message || "Password changed successfully!");
                    changePwdForm.reset();
                    window.dispatchEvent(new CustomEvent('close-password-modal'));
                })
                .catch(err => {
                    if (err !== "Validation Error") {
                        toastr.error(typeof err === 'string' ? err : "An error occurred while changing password.");
                    }
                })
                .finally(() => {
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = originalHtml;
                });
            });
        }
    });
</script>

@yield('scripts')

</body>
</html>
