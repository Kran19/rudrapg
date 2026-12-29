@extends('layouts.admin')

@section('title', 'AC Bill & Expenses - Rudra Group PG')
@section('page_title', 'AC Bill & Expenses (Meter Reading & Split)')

@section('content')
<div x-data="{ addAcModalOpen: false, payModalOpen: false, payId: '', payPending: 0, acSearch: '', acPage: 1, perPage: 10 }" class="space-y-6">
    @if(session('success'))
        <div class="p-4 rounded-xl bg-emerald-50 dark:bg-emerald-950/60 border border-emerald-200 dark:border-emerald-800 text-emerald-700 dark:text-emerald-300 text-sm font-semibold">
            <i class="fa-solid fa-circle-check mr-1.5"></i> {{ session('success') }}
        </div>
    @endif

    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h3 class="text-lg font-bold text-slate-900 dark:text-slate-100">AC Bill & Expenses</h3>
            <p class="text-xs text-slate-500 dark:text-slate-400">Record room AC meter readings, auto-calculate units & resident split, and track pending amounts.</p>
        </div>
        <button type="button" @click="addAcModalOpen = true" class="bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold px-4 py-2.5 rounded-xl shadow-sm flex items-center gap-2 cursor-pointer">
            <i class="fa-solid fa-bolt"></i> Record Meter Reading
        </button>
    </div>

    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white dark:bg-slate-800 rounded-2xl p-4 shadow-sm border border-slate-200 dark:border-slate-700">
            <span class="text-xs font-semibold text-slate-500">Total Units</span>
            <div class="text-2xl font-extrabold text-blue-600 mt-1">{{ number_format($readings->sum('units'), 0) }} kWh</div>
        </div>
        <div class="bg-white dark:bg-slate-800 rounded-2xl p-4 shadow-sm border border-slate-200 dark:border-slate-700">
            <span class="text-xs font-semibold text-slate-500">Total AC Bill</span>
            <div class="text-2xl font-extrabold text-indigo-600 mt-1">₹{{ number_format($readings->sum('total_amount'), 0) }}</div>
        </div>
        <div class="bg-white dark:bg-slate-800 rounded-2xl p-4 shadow-sm border border-slate-200 dark:border-slate-700">
            <span class="text-xs font-semibold text-slate-500">Collected</span>
            <div class="text-2xl font-extrabold text-emerald-600 mt-1">₹{{ number_format($readings->sum('paid_amount'), 0) }}</div>
        </div>
        <div class="bg-white dark:bg-slate-800 rounded-2xl p-4 shadow-sm border border-slate-200 dark:border-slate-700">
            <span class="text-xs font-semibold text-slate-500">Pending Amount</span>
            <div class="text-2xl font-extrabold text-rose-600 mt-1">₹{{ number_format($readings->sum('pending_amount'), 0) }}</div>
        </div>
    </div>

    <div class="bg-white dark:bg-slate-800 rounded-2xl shadow-sm border border-slate-200 dark:border-slate-700 overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-200 dark:border-slate-700 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <h4 class="text-sm font-bold text-slate-900 dark:text-slate-100">Room-Wise AC Meter Reading & Resident Split</h4>
            <input type="text" x-model="acSearch" @input="acPage = 1" placeholder="Search room, branch, month..."
                   class="px-3.5 py-2 text-xs rounded-xl border border-slate-200 dark:border-slate-600 bg-slate-50 dark:bg-slate-900 w-full sm:w-64">
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-900 text-white text-xs uppercase tracking-wider">
                        <th class="px-4 py-3">Room</th>
                        <th class="px-4 py-3">Month</th>
                        <th class="px-4 py-3 text-right">Prev → Curr</th>
                        <th class="px-4 py-3 text-right">Units</th>
                        <th class="px-4 py-3 text-right">Total Bill</th>
                        <th class="px-4 py-3 text-center">Residents</th>
                        <th class="px-4 py-3 text-right">Per Person</th>
                        <th class="px-4 py-3 text-right">Pending</th>
                        <th class="px-4 py-3">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-700 text-xs">
                    @forelse($readings as $aIdx => $r)
                        <tr class="hover:bg-slate-50 dark:hover:bg-slate-700/40"
                            x-show="(acSearch === '' || '{{ strtolower(($r->room->room_number ?? '') . ' ' . ($r->branch->name ?? '') . ' ' . $r->billing_month) }}'.includes(acSearch.toLowerCase())) && ({{ $aIdx }} >= (acPage - 1) * perPage && {{ $aIdx }} < acPage * perPage)">
                            <td class="px-4 py-3">
                                <div class="font-bold">Room {{ $r->room->room_number ?? '-' }}</div>
                                <div class="text-slate-400">{{ $r->branch->name ?? '' }}</div>
                            </td>
                            <td class="px-4 py-3 font-semibold">{{ $r->billing_month }}</td>
                            <td class="px-4 py-3 text-right">{{ $r->prev_reading }} → {{ $r->curr_reading }}</td>
                            <td class="px-4 py-3 text-right font-bold text-blue-600">{{ $r->units }} kWh</td>
                            <td class="px-4 py-3 text-right font-bold">₹{{ number_format($r->total_amount, 0) }}</td>
                            <td class="px-4 py-3 text-center">{{ $r->resident_count }}</td>
                            <td class="px-4 py-3 text-right font-bold text-indigo-600">₹{{ number_format($r->per_person_amount, 0) }}</td>
                            <td class="px-4 py-3 text-right font-bold {{ $r->pending_amount > 0 ? 'text-rose-600' : 'text-emerald-600' }}">
                                ₹{{ number_format($r->pending_amount, 0) }}
                            </td>
                            <td class="px-4 py-3">
                                @if($r->pending_amount > 0)
                                    <button type="button" @click="payId = '{{ $r->id }}'; payPending = '{{ $r->pending_amount }}'; payModalOpen = true"
                                            class="px-3 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg font-bold cursor-pointer">
                                        Collect
                                    </button>
                                @else
                                    <span class="px-2.5 py-1 rounded-full bg-emerald-100 text-emerald-700 font-bold">PAID</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="9" class="px-4 py-8 text-center text-slate-400">No AC meter readings recorded yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="px-6 py-3 border-t border-slate-100 dark:border-slate-700 flex items-center justify-between text-xs text-slate-500">
            <span>Page <strong x-text="acPage"></strong> of <strong>{{ max(1, ceil($readings->count() / 10)) }}</strong></span>
            <div class="flex gap-2">
                <button type="button" @click="if(acPage > 1) acPage--" :disabled="acPage <= 1" class="px-3 py-1 rounded-lg border disabled:opacity-40 cursor-pointer">Prev</button>
                <button type="button" @click="if(acPage < {{ max(1, ceil($readings->count() / 10)) }}) acPage++" :disabled="acPage >= {{ max(1, ceil($readings->count() / 10)) }}" class="px-3 py-1 rounded-lg border disabled:opacity-40 cursor-pointer">Next</button>
            </div>
        </div>
    </div>

    <!-- Record Meter Reading Modal -->
    <div x-show="addAcModalOpen" style="display: none;" class="fixed inset-0 z-[100] flex items-center justify-center p-4 bg-slate-900/75 backdrop-blur-sm">
        <div @click.away="addAcModalOpen = false" class="w-full max-w-lg bg-white dark:bg-slate-800 rounded-2xl shadow-2xl overflow-hidden">
            <div class="px-6 py-4 bg-slate-900 text-white flex justify-between items-center">
                <h4 class="font-bold text-sm">Record AC Meter Reading</h4>
                <button type="button" @click="addAcModalOpen = false" class="text-slate-400 hover:text-white"><i class="fa-solid fa-xmark"></i></button>
            </div>
            <form method="POST" action="{{ $storeRoute }}" class="p-6 space-y-4">
                @csrf
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold mb-1">Branch *</label>
                        <select name="branch_id" required class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 dark:border-slate-600 bg-slate-50 dark:bg-slate-900">
                            @foreach($branches as $b)<option value="{{ $b->id }}">{{ $b->name }}</option>@endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold mb-1">Room *</label>
                        <select name="room_id" required class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 dark:border-slate-600 bg-slate-50 dark:bg-slate-900">
                            @foreach($rooms as $rm)<option value="{{ $rm->id }}">Room {{ $rm->room_number }} ({{ $rm->branch->name ?? '' }})</option>@endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold mb-1">Billing Month *</label>
                        <input type="month" name="billing_month" value="{{ now()->format('Y-m') }}" required class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 dark:border-slate-600 bg-slate-50 dark:bg-slate-900">
                    </div>
                    <div>
                        <label class="block text-xs font-bold mb-1">Rate (₹/Unit) *</label>
                        <input type="number" step="0.5" name="rate_per_unit" value="11" required class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 dark:border-slate-600 bg-slate-50 dark:bg-slate-900">
                    </div>
                    <div>
                        <label class="block text-xs font-bold mb-1">Prev Reading *</label>
                        <input type="number" step="0.1" name="prev_reading" required class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 dark:border-slate-600 bg-slate-50 dark:bg-slate-900">
                    </div>
                    <div>
                        <label class="block text-xs font-bold mb-1">Curr Reading *</label>
                        <input type="number" step="0.1" name="curr_reading" required class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 dark:border-slate-600 bg-slate-50 dark:bg-slate-900">
                    </div>
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="addAcModalOpen = false" class="px-4 py-2 text-xs font-semibold rounded-xl border">Cancel</button>
                    <button type="submit" class="px-5 py-2 text-xs font-bold text-white bg-blue-600 rounded-xl">Calculate & Save</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Collect Payment Modal -->
    <div x-show="payModalOpen" style="display: none;" class="fixed inset-0 z-[100] flex items-center justify-center p-4 bg-slate-900/75 backdrop-blur-sm">
        <div @click.away="payModalOpen = false" class="w-full max-w-sm bg-white dark:bg-slate-800 rounded-2xl shadow-2xl overflow-hidden">
            <div class="px-6 py-4 bg-slate-900 text-white flex justify-between items-center">
                <h4 class="font-bold text-sm">Collect AC Bill Payment</h4>
                <button type="button" @click="payModalOpen = false" class="text-slate-400 hover:text-white"><i class="fa-solid fa-xmark"></i></button>
            </div>
            <form method="POST" :action="`${ '{{ $payRoutePrefix }}' }/${payId}/pay`" class="p-6 space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-bold mb-1">Amount Collected (₹) *</label>
                    <input type="number" step="1" min="1" name="amount" x-model="payPending" required class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 dark:border-slate-600 bg-slate-50 dark:bg-slate-900">
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="payModalOpen = false" class="px-4 py-2 text-xs font-semibold rounded-xl border">Cancel</button>
                    <button type="submit" class="px-5 py-2 text-xs font-bold text-white bg-emerald-600 rounded-xl">Save Payment</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
