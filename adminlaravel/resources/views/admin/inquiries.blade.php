@extends('layouts.admin')

@section('title', 'Deposit & Inquiry Follow-Up - Rudra Group PG')
@section('page_title', 'Deposit Return & Inquiry Follow-Up')

@section('content')
<div x-data="{ newInquiryOpen: false, followUpOpen: false, activeInquiryId: '', activeInquiryName: '', activeStatus: 'FOLLOW_UP', inqSearch: '', inqPage: 1, depSearch: '', depPage: 1, perPage: 10 }" class="space-y-6">
    @if(session('success'))
        <div class="p-4 rounded-xl bg-emerald-50 dark:bg-emerald-950/60 border border-emerald-200 dark:border-emerald-800 text-emerald-700 dark:text-emerald-300 text-sm font-semibold">
            <i class="fa-solid fa-circle-check mr-1.5"></i> {{ session('success') }}
        </div>
    @endif

    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h3 class="text-lg font-bold text-slate-900 dark:text-slate-100">Deposit Return & Inquiry Follow-Up</h3>
            <p class="text-xs text-slate-500 dark:text-slate-400">Track prospect inquiries with date/time, daily follow-ups, and exited resident deposit returns.</p>
        </div>
        <button type="button" @click="newInquiryOpen = true" class="bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold px-4 py-2.5 rounded-xl shadow-sm transition-all flex items-center gap-2 cursor-pointer">
            <i class="fa-solid fa-plus"></i> New Inquiry
        </button>
    </div>

    <!-- KPI Cards -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white dark:bg-slate-800 rounded-2xl p-4 shadow-sm border border-slate-200 dark:border-slate-700">
            <span class="text-xs font-semibold text-slate-500">Total Inquiries</span>
            <div class="text-2xl font-extrabold text-blue-600 mt-1">{{ $inquiries->count() }}</div>
        </div>
        <div class="bg-white dark:bg-slate-800 rounded-2xl p-4 shadow-sm border border-slate-200 dark:border-slate-700">
            <span class="text-xs font-semibold text-slate-500">Hot / Follow-Up</span>
            <div class="text-2xl font-extrabold text-amber-600 mt-1">{{ $inquiries->whereIn('status', ['HOT', 'FOLLOW_UP'])->count() }}</div>
        </div>
        <div class="bg-white dark:bg-slate-800 rounded-2xl p-4 shadow-sm border border-slate-200 dark:border-slate-700">
            <span class="text-xs font-semibold text-slate-500">Converted</span>
            <div class="text-2xl font-extrabold text-emerald-600 mt-1">{{ $inquiries->where('status', 'CONVERTED')->count() }}</div>
        </div>
        <div class="bg-white dark:bg-slate-800 rounded-2xl p-4 shadow-sm border border-slate-200 dark:border-slate-700">
            <span class="text-xs font-semibold text-slate-500">Deposits Refunded</span>
            <div class="text-2xl font-extrabold text-indigo-600 mt-1">₹{{ number_format($deposits->where('deposit_refund_status', 'REFUNDED')->sum('deposit_refund_amount'), 0) }}</div>
        </div>
    </div>

    <!-- Inquiry & Daily Follow-Up Table -->
    <div class="bg-white dark:bg-slate-800 rounded-2xl shadow-sm border border-slate-200 dark:border-slate-700 overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-200 dark:border-slate-700 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <h4 class="text-sm font-bold text-slate-900 dark:text-slate-100">Inquiry & Daily Follow-Up</h4>
            <input type="text" x-model="inqSearch" @input="inqPage = 1" placeholder="Search prospect, phone, branch..."
                   class="px-3.5 py-2 text-xs rounded-xl border border-slate-200 dark:border-slate-600 bg-slate-50 dark:bg-slate-900 w-full sm:w-64">
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-900 text-white text-xs uppercase tracking-wider">
                        <th class="px-4 py-3">Prospect</th>
                        <th class="px-4 py-3">Branch</th>
                        <th class="px-4 py-3">Inquiry Date & Time</th>
                        <th class="px-4 py-3">Next Follow-Up</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-700 text-xs">
                    @forelse($inquiries as $idx => $inq)
                        <tr class="hover:bg-slate-50 dark:hover:bg-slate-700/40"
                            x-show="(inqSearch === '' || '{{ strtolower($inq->prospect_name . ' ' . $inq->phone . ' ' . ($inq->branch->name ?? '')) }}'.includes(inqSearch.toLowerCase())) && ({{ $idx }} >= (inqPage - 1) * perPage && {{ $idx }} < inqPage * perPage)">
                            <td class="px-4 py-3">
                                <div class="font-bold text-slate-900 dark:text-slate-100">{{ $inq->prospect_name }}</div>
                                <div class="text-slate-500">{{ $inq->phone }} • {{ $inq->source }}</div>
                            </td>
                            <td class="px-4 py-3 font-semibold">{{ $inq->branch->name ?? '-' }}</td>
                            <td class="px-4 py-3">{{ $inq->inquiry_at?->format('d M Y, h:i A') }}</td>
                            <td class="px-4 py-3">{{ $inq->next_follow_up_at?->format('d M Y, h:i A') ?? 'Not set' }}</td>
                            <td class="px-4 py-3">
                                <span class="px-2.5 py-1 rounded-full font-bold text-[11px] {{ $inq->status === 'HOT' ? 'bg-rose-100 text-rose-700' : ($inq->status === 'CONVERTED' ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700') }}">
                                    {{ $inq->status }}
                                </span>
                            </td>
                            <td class="px-4 py-3">
                                <button type="button"
                                        @click="activeInquiryId = '{{ $inq->id }}'; activeInquiryName = '{{ addslashes($inq->prospect_name) }}'; activeStatus = '{{ $inq->status }}'; followUpOpen = true"
                                        class="px-3 py-1.5 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg font-bold cursor-pointer">
                                    Log Follow-Up
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-4 py-8 text-center text-slate-400">No inquiries recorded yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="px-6 py-3 border-t border-slate-100 dark:border-slate-700 flex items-center justify-between text-xs text-slate-500">
            <span>Page <strong x-text="inqPage"></strong> of <strong>{{ max(1, ceil($inquiries->count() / 10)) }}</strong></span>
            <div class="flex gap-2">
                <button type="button" @click="if(inqPage > 1) inqPage--" :disabled="inqPage <= 1" class="px-3 py-1 rounded-lg border disabled:opacity-40 cursor-pointer">Prev</button>
                <button type="button" @click="if(inqPage < {{ max(1, ceil($inquiries->count() / 10)) }}) inqPage++" :disabled="inqPage >= {{ max(1, ceil($inquiries->count() / 10)) }}" class="px-3 py-1 rounded-lg border disabled:opacity-40 cursor-pointer">Next</button>
            </div>
        </div>
    </div>

    <!-- Deposit Return Tracker -->
    <div class="bg-white dark:bg-slate-800 rounded-2xl shadow-sm border border-slate-200 dark:border-slate-700 overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-200 dark:border-slate-700 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <h4 class="text-sm font-bold text-slate-900 dark:text-slate-100">Deposit Return Tracker (Exited Residents)</h4>
            <input type="text" x-model="depSearch" @input="depPage = 1" placeholder="Search resident or branch..."
                   class="px-3.5 py-2 text-xs rounded-xl border border-slate-200 dark:border-slate-600 bg-slate-50 dark:bg-slate-900 w-full sm:w-64">
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-900 text-white text-xs uppercase tracking-wider">
                        <th class="px-4 py-3">Resident</th>
                        <th class="px-4 py-3">Branch</th>
                        <th class="px-4 py-3 text-right">Refund Amount</th>
                        <th class="px-4 py-3">Return Date</th>
                        <th class="px-4 py-3">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-700 text-xs">
                    @forelse($deposits as $dIdx => $dep)
                        <tr class="hover:bg-slate-50 dark:hover:bg-slate-700/40"
                            x-show="(depSearch === '' || '{{ strtolower($dep->full_name . ' ' . ($dep->branch->name ?? '')) }}'.includes(depSearch.toLowerCase())) && ({{ $dIdx }} >= (depPage - 1) * perPage && {{ $dIdx }} < depPage * perPage)">
                            <td class="px-4 py-3 font-bold">{{ $dep->full_name }}</td>
                            <td class="px-4 py-3">{{ $dep->branch->name ?? '-' }}</td>
                            <td class="px-4 py-3 text-right font-bold">₹{{ number_format($dep->deposit_refund_amount ?? 0, 0) }}</td>
                            <td class="px-4 py-3">{{ $dep->deposit_refund_date ? $dep->deposit_refund_date->format('d M Y') : 'Pending' }}</td>
                            <td class="px-4 py-3">
                                <span class="px-2.5 py-1 rounded-full font-bold text-[11px] {{ ($dep->deposit_refund_status ?? 'PENDING') === 'REFUNDED' ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700' }}">
                                    {{ $dep->deposit_refund_status ?? 'PENDING' }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-4 py-8 text-center text-slate-400">No exited residents found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- New Inquiry Modal -->
    <div x-show="newInquiryOpen" style="display: none;" class="fixed inset-0 z-[100] flex items-center justify-center p-4 bg-slate-900/75 backdrop-blur-sm">
        <div @click.away="newInquiryOpen = false" class="w-full max-w-lg bg-white dark:bg-slate-800 rounded-2xl shadow-2xl overflow-hidden">
            <div class="px-6 py-4 bg-slate-900 text-white flex justify-between items-center">
                <h4 class="font-bold text-sm">New Prospect Inquiry</h4>
                <button type="button" @click="newInquiryOpen = false" class="text-slate-400 hover:text-white"><i class="fa-solid fa-xmark"></i></button>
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
                        <label class="block text-xs font-bold mb-1">Source</label>
                        <select name="source" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 dark:border-slate-600 bg-slate-50 dark:bg-slate-900">
                            <option value="WALK_IN">Walk-in</option>
                            <option value="CALL">Phone Call</option>
                            <option value="WHATSAPP">WhatsApp</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold mb-1">Prospect Name *</label>
                        <input type="text" name="prospect_name" required class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 dark:border-slate-600 bg-slate-50 dark:bg-slate-900">
                    </div>
                    <div>
                        <label class="block text-xs font-bold mb-1">Phone *</label>
                        <input type="text" name="phone" required class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 dark:border-slate-600 bg-slate-50 dark:bg-slate-900">
                    </div>
                    <div>
                        <label class="block text-xs font-bold mb-1">Inquiry Date & Time *</label>
                        <input type="datetime-local" name="inquiry_at" value="{{ now()->format('Y-m-d\TH:i') }}" required class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 dark:border-slate-600 bg-slate-50 dark:bg-slate-900">
                    </div>
                    <div>
                        <label class="block text-xs font-bold mb-1">Next Follow-Up</label>
                        <input type="datetime-local" name="next_follow_up_at" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 dark:border-slate-600 bg-slate-50 dark:bg-slate-900">
                    </div>
                </div>
                <input type="hidden" name="status" value="FOLLOW_UP">
                <div>
                    <label class="block text-xs font-bold mb-1">Notes</label>
                    <textarea name="notes" rows="2" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 dark:border-slate-600 bg-slate-50 dark:bg-slate-900"></textarea>
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="newInquiryOpen = false" class="px-4 py-2 text-xs font-semibold rounded-xl border">Cancel</button>
                    <button type="submit" class="px-5 py-2 text-xs font-bold text-white bg-blue-600 rounded-xl">Save Inquiry</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Log Follow-Up Modal -->
    <div x-show="followUpOpen" style="display: none;" class="fixed inset-0 z-[100] flex items-center justify-center p-4 bg-slate-900/75 backdrop-blur-sm">
        <div @click.away="followUpOpen = false" class="w-full max-w-md bg-white dark:bg-slate-800 rounded-2xl shadow-2xl overflow-hidden">
            <div class="px-6 py-4 bg-slate-900 text-white flex justify-between items-center">
                <h4 class="font-bold text-sm">Log Follow-Up: <span x-text="activeInquiryName"></span></h4>
                <button type="button" @click="followUpOpen = false" class="text-slate-400 hover:text-white"><i class="fa-solid fa-xmark"></i></button>
            </div>
            <form method="POST" :action="`${ '{{ $followUpRoutePrefix }}' }/${activeInquiryId}/follow-up`" class="p-6 space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-bold mb-1">Status</label>
                    <select name="status" x-model="activeStatus" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 dark:border-slate-600 bg-slate-50 dark:bg-slate-900">
                        <option value="HOT">HOT</option>
                        <option value="FOLLOW_UP">FOLLOW_UP</option>
                        <option value="CONVERTED">CONVERTED</option>
                        <option value="CLOSED">CLOSED</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold mb-1">Next Follow-Up Date/Time</label>
                    <input type="datetime-local" name="next_follow_up_at" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 dark:border-slate-600 bg-slate-50 dark:bg-slate-900">
                </div>
                <div>
                    <label class="block text-xs font-bold mb-1">Remarks *</label>
                    <textarea name="remarks" rows="3" required class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 dark:border-slate-600 bg-slate-50 dark:bg-slate-900"></textarea>
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="followUpOpen = false" class="px-4 py-2 text-xs font-semibold rounded-xl border">Cancel</button>
                    <button type="submit" class="px-5 py-2 text-xs font-bold text-white bg-indigo-600 rounded-xl">Save Follow-Up</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
