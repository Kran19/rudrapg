@extends('layouts.admin')

@section('title', 'Daily Branch Summary - Rudra Group PG')
@section('page_title', 'Daily Branch Summary')

@section('content')
<div class="space-y-6">
    <!-- Header & Date Filter -->
    <div class="bg-white dark:bg-slate-800 rounded-2xl p-5 shadow-sm border border-slate-200 dark:border-slate-700 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h3 class="text-base font-bold text-slate-900 dark:text-slate-100">Daily Branch Summary</h3>
            <p class="text-xs text-slate-500 dark:text-slate-400">
                Showing metrics for <span class="font-semibold text-slate-700 dark:text-slate-200">{{ \Carbon\Carbon::parse($date)->format('d M Y') }}</span>
            </p>
        </div>
        <form method="GET" action="{{ route($routeName) }}" class="flex flex-wrap items-center gap-2">
            <a href="{{ route($routeName, ['date' => now()->toDateString()]) }}"
               class="px-3 py-2 text-xs font-bold rounded-xl border {{ $date === now()->toDateString() ? 'bg-blue-600 text-white border-blue-600' : 'border-slate-200 dark:border-slate-600 text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-700' }}">
                Today
            </a>
            <a href="{{ route($routeName, ['date' => now()->subDay()->toDateString()]) }}"
               class="px-3 py-2 text-xs font-bold rounded-xl border {{ $date === now()->subDay()->toDateString() ? 'bg-blue-600 text-white border-blue-600' : 'border-slate-200 dark:border-slate-600 text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-700' }}">
                Yesterday
            </a>
            <input type="text" id="daily-summary-calendar" name="date" value="{{ $date }}"
                   placeholder="Select Date"
                   class="px-3.5 py-2 text-xs font-bold rounded-xl border border-slate-200 dark:border-slate-600 bg-slate-50 dark:bg-slate-900 text-slate-800 dark:text-slate-100 w-36 cursor-pointer focus:ring-2 focus:ring-blue-500 focus:outline-none">
        </form>
    </div>

    <!-- 5 KPI Summary Cards -->
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-4">
        <div class="bg-white dark:bg-slate-800 rounded-2xl p-4 shadow-sm border border-slate-200 dark:border-slate-700">
            <div class="flex items-center justify-between mb-2">
                <span class="text-xs font-semibold text-slate-500 dark:text-slate-400">Total Boys</span>
                <span class="w-8 h-8 rounded-xl bg-blue-50 dark:bg-blue-950/60 text-blue-600 flex items-center justify-center"><i class="fa-solid fa-users text-sm"></i></span>
            </div>
            <div class="text-2xl font-extrabold text-slate-900 dark:text-slate-100">{{ $totals['total_boys'] }}</div>
        </div>

        <div class="bg-white dark:bg-slate-800 rounded-2xl p-4 shadow-sm border border-slate-200 dark:border-slate-700">
            <div class="flex items-center justify-between mb-2">
                <span class="text-xs font-semibold text-slate-500 dark:text-slate-400">Cash Collection</span>
                <span class="w-8 h-8 rounded-xl bg-emerald-50 dark:bg-emerald-950/60 text-emerald-600 flex items-center justify-center"><i class="fa-solid fa-money-bill-wave text-sm"></i></span>
            </div>
            <div class="text-2xl font-extrabold text-emerald-600">₹{{ number_format($totals['cash'], 0) }}</div>
        </div>

        <div class="bg-white dark:bg-slate-800 rounded-2xl p-4 shadow-sm border border-slate-200 dark:border-slate-700">
            <div class="flex items-center justify-between mb-2">
                <span class="text-xs font-semibold text-slate-500 dark:text-slate-400">Online Collection</span>
                <span class="w-8 h-8 rounded-xl bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 flex items-center justify-center"><i class="fa-solid fa-qrcode text-sm"></i></span>
            </div>
            <div class="text-2xl font-extrabold text-indigo-600">₹{{ number_format($totals['online'], 0) }}</div>
        </div>

        <div class="bg-white dark:bg-slate-800 rounded-2xl p-4 shadow-sm border border-slate-200 dark:border-slate-700">
            <div class="flex items-center justify-between mb-2">
                <span class="text-xs font-semibold text-slate-500 dark:text-slate-400">Deposit Return</span>
                <span class="w-8 h-8 rounded-xl bg-amber-50 dark:bg-amber-950/60 text-amber-600 flex items-center justify-center"><i class="fa-solid fa-rotate-left text-sm"></i></span>
            </div>
            <div class="text-2xl font-extrabold text-amber-600">₹{{ number_format($totals['deposit_return'], 0) }}</div>
        </div>

        <div class="bg-white dark:bg-slate-800 rounded-2xl p-4 shadow-sm border border-slate-200 dark:border-slate-700 col-span-2 sm:col-span-1">
            <div class="flex items-center justify-between mb-2">
                <span class="text-xs font-semibold text-slate-500 dark:text-slate-400">Empty Beds</span>
                <span class="w-8 h-8 rounded-xl bg-slate-100 dark:bg-slate-700 text-slate-600 dark:text-slate-300 flex items-center justify-center"><i class="fa-solid fa-bed text-sm"></i></span>
            </div>
            <div class="text-2xl font-extrabold text-slate-900 dark:text-slate-100">{{ $totals['empty_beds'] }}</div>
        </div>
    </div>

    <!-- Branch-Wise Daily Breakdown Table -->
    <div class="bg-white dark:bg-slate-800 rounded-2xl shadow-sm border border-slate-200 dark:border-slate-700 overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-200 dark:border-slate-700">
            <h4 class="text-sm font-bold text-slate-900 dark:text-slate-100">Branch-Wise Daily Breakdown</h4>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-900 text-white text-xs uppercase tracking-wider">
                        <th class="px-5 py-3.5 font-semibold">Branch Name</th>
                        <th class="px-5 py-3.5 font-semibold text-center">Total Boys</th>
                        <th class="px-5 py-3.5 font-semibold text-right">Cash</th>
                        <th class="px-5 py-3.5 font-semibold text-right">Online Collection</th>
                        <th class="px-5 py-3.5 font-semibold text-right">Deposit Return</th>
                        <th class="px-5 py-3.5 font-semibold text-center">Empty Beds</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-700 text-sm">
                    @forelse($rows as $row)
                        <tr class="hover:bg-slate-50 dark:hover:bg-slate-700/40 transition-colors">
                            <td class="px-5 py-3.5 font-bold text-slate-900 dark:text-slate-100">
                                {{ $row['name'] }}
                                <span class="ml-1.5 text-[11px] font-semibold text-slate-400">({{ $row['code'] }})</span>
                            </td>
                            <td class="px-5 py-3.5 text-center font-bold text-blue-600">{{ $row['total_boys'] }}</td>
                            <td class="px-5 py-3.5 text-right font-bold text-emerald-600">₹{{ number_format($row['cash'], 0) }}</td>
                            <td class="px-5 py-3.5 text-right font-bold text-indigo-600">₹{{ number_format($row['online'], 0) }}</td>
                            <td class="px-5 py-3.5 text-right font-bold text-amber-600">₹{{ number_format($row['deposit_return'], 0) }}</td>
                            <td class="px-5 py-3.5 text-center font-bold text-slate-700 dark:text-slate-200">{{ $row['empty_beds'] }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-8 text-center text-xs text-slate-400">No branches found.</td>
                        </tr>
                    @endforelse
                </tbody>
                @if(count($rows) > 0)
                    <tfoot>
                        <tr class="bg-slate-100 dark:bg-slate-900/80 font-extrabold text-sm border-t-2 border-slate-200 dark:border-slate-700">
                            <td class="px-5 py-3.5 text-slate-900 dark:text-slate-100">Grand Total</td>
                            <td class="px-5 py-3.5 text-center text-blue-600">{{ $totals['total_boys'] }}</td>
                            <td class="px-5 py-3.5 text-right text-emerald-600">₹{{ number_format($totals['cash'], 0) }}</td>
                            <td class="px-5 py-3.5 text-right text-indigo-600">₹{{ number_format($totals['online'], 0) }}</td>
                            <td class="px-5 py-3.5 text-right text-amber-600">₹{{ number_format($totals['deposit_return'], 0) }}</td>
                            <td class="px-5 py-3.5 text-center text-slate-900 dark:text-slate-100">{{ $totals['empty_beds'] }}</td>
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>
    </div>
</div>

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/flatpickr/4.6.13/flatpickr.min.css">
<script src="https://cdnjs.cloudflare.com/ajax/libs/flatpickr/4.6.13/flatpickr.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const input = document.getElementById('daily-summary-calendar');
    if (!input || typeof flatpickr === 'undefined') return;
    flatpickr(input, {
        dateFormat: 'Y-m-d',
        altInput: true,
        altFormat: 'd M Y',
        defaultDate: '{{ $date }}',
        maxDate: 'today',
        disableMobile: true,
        onChange: function (selectedDates, dateStr) {
            if (dateStr) {
                input.value = dateStr;
                input.form.submit();
            }
        }
    });
});
</script>
@endsection
