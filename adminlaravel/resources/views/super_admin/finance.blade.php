@extends('layouts.admin')

@section('title', 'Financial & Revenue Hub - Rudra Group PG')
@section('page_title', 'Consolidated Financial & Revenue Hub')

@section('content')
<div x-data="{ 
         editTxModalOpen: false, 
         proofModalOpen: false,
         editForm: { id: '', tx_reference: '', student_name: '', amount_val: 0, raw_date: '', payment_mode: '', utr: '', status: '' },
         proofData: { image: '', utr: '', amount: '', date: '', status: '', verified_at: '' }
     }"
     @open-edit-tx-modal.window="editForm = { ...$event.detail }; editTxModalOpen = true"
     @close-edit-tx-modal.window="editTxModalOpen = false"
     @open-proof-modal.window="proofData = { ...$event.detail }; proofModalOpen = true"
     @close-proof-modal.window="proofModalOpen = false">

<!-- Financial Summary Cards -->
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-5 mb-8">
    <div class="bg-white dark:bg-slate-800 rounded-2xl p-6 border-l-4 border-l-emerald-500 border-t border-r border-b border-slate-200 dark:border-slate-700 shadow-xs">
        <p class="text-xs font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Total Monthly Collections</p>
        <h3 class="text-2xl font-extrabold text-emerald-600 dark:text-emerald-400 mt-2">{{ $financeSummary['total_collections_this_month'] }}</h3>
    </div>
    <div class="bg-white dark:bg-slate-800 rounded-2xl p-6 border-l-4 border-l-amber-500 border-t border-r border-b border-slate-200 dark:border-slate-700 shadow-xs">
        <p class="text-xs font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Total Cash in Hand</p>
        <h3 class="text-2xl font-extrabold text-amber-600 dark:text-amber-400 mt-2">{{ $financeSummary['total_cash_in_hand'] ?? '₹0' }}</h3>
    </div>
    <div class="bg-white dark:bg-slate-800 rounded-2xl p-6 border-l-4 border-l-rose-500 border-t border-r border-b border-slate-200 dark:border-slate-700 shadow-xs">
        <p class="text-xs font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Pending Rent Dues</p>
        <h3 class="text-2xl font-extrabold text-rose-600 dark:text-rose-400 mt-2">{{ $financeSummary['pending_rent_dues'] }}</h3>
    </div>
    <div class="bg-white dark:bg-slate-800 rounded-2xl p-6 border-l-4 border-l-blue-500 border-t border-r border-b border-slate-200 dark:border-slate-700 shadow-xs">
        <p class="text-xs font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Security Deposits Held</p>
        <h3 class="text-2xl font-extrabold text-blue-600 dark:text-blue-400 mt-2">{{ $financeSummary['total_security_deposits_held'] }}</h3>
    </div>
    <div class="bg-white dark:bg-slate-800 rounded-2xl p-6 border-l-4 border-l-cyan-500 border-t border-r border-b border-slate-200 dark:border-slate-700 shadow-xs">
        <p class="text-xs font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Electricity Collections</p>
        <h3 class="text-2xl font-extrabold text-cyan-600 dark:text-cyan-400 mt-2">{{ $financeSummary['electricity_collections'] }}</h3>
    </div>
</div>

<!-- Sub-Admin Manager Cash Collection Breakdown -->
<div class="bg-white dark:bg-slate-800 p-6 rounded-2xl border border-slate-200 dark:border-slate-700 shadow-xs mb-8">
    <div class="flex items-center justify-between gap-4 mb-4">
        <div>
            <h3 class="text-base font-bold text-slate-900 dark:text-slate-100 flex items-center gap-2">
                <i class="fa-solid fa-hand-holding-dollar text-amber-600"></i> Sub-Admin Manager Cash Holdings Breakdown
            </h3>
            <p class="text-xs text-slate-500 dark:text-slate-400">Track physical cash collected by each branch sub-admin manager.</p>
        </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        @foreach($managerCashLedger as $manager)
            <div class="bg-slate-50 dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-700 p-5 space-y-4">
                <div class="flex items-center justify-between border-b border-slate-200 dark:border-slate-700 pb-3">
                    <div>
                        <h4 class="font-bold text-sm text-slate-900 dark:text-slate-100 flex items-center gap-2">
                            <i class="fa-solid fa-user-shield text-blue-600"></i> {{ $manager['manager_name'] }}
                        </h4>
                        <p class="text-xs text-slate-500 dark:text-slate-400">{{ $manager['branch_name'] }} • {{ $manager['manager_email'] }}</p>
                    </div>
                    <div class="text-right">
                        <span class="text-xs font-bold text-slate-500 dark:text-slate-400 uppercase block">Total Cash Held</span>
                        <span class="text-lg font-extrabold text-emerald-600 dark:text-emerald-400">{{ $manager['total_cash_collected'] }}</span>
                    </div>
                </div>

                <div>
                    <h5 class="text-xs font-bold text-slate-700 dark:text-slate-300 uppercase mb-2">Itemized Cash Receipts</h5>
                    @if(count($manager['recent_cash_entries']) > 0)
                        <div class="overflow-x-auto">
                            <table class="w-full text-xs text-left">
                                <thead class="bg-slate-200/60 dark:bg-slate-700 text-slate-700 dark:text-slate-300 font-bold uppercase">
                                    <tr>
                                        <th class="p-2">Date & Time</th>
                                        <th class="p-2">Resident</th>
                                        <th class="p-2">Amount</th>
                                        <th class="p-2">Reference</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-200 dark:divide-slate-700">
                                    @foreach($manager['recent_cash_entries'] as $entry)
                                        <tr class="hover:bg-slate-100 dark:hover:bg-slate-800">
                                            <td class="p-2 text-slate-600 dark:text-slate-400">{{ $entry['date'] }}</td>
                                            <td class="p-2 font-semibold text-slate-900 dark:text-slate-100">{{ $entry['student'] }}</td>
                                            <td class="p-2 font-bold text-emerald-600 dark:text-emerald-400">{{ $entry['amount'] }}</td>
                                            <td class="p-2 font-mono text-[10px] text-slate-500 dark:text-slate-400">{{ $entry['utr'] }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <p class="text-xs text-slate-400 dark:text-slate-500 italic">No cash receipts recorded yet for this manager.</p>
                    @endif
                </div>
            </div>
        @endforeach
    </div>
</div>

<!-- Tabulator Financial Ledger Table -->
<div class="bg-white dark:bg-slate-800 p-6 rounded-2xl border border-slate-200 dark:border-slate-700 shadow-xs mb-8 overflow-x-auto">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-4">
        <h3 class="text-base font-bold text-slate-900 dark:text-slate-100 flex items-center gap-2">
            <i class="fa-solid fa-receipt text-blue-600"></i> Master Transaction Ledger (Tabulator.js)
        </h3>
        <button id="export-finance-csv" class="border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-700 text-xs font-semibold px-4 py-2.5 rounded-xl transition-all flex items-center gap-2">
            <i class="fa-solid fa-file-csv"></i> Export Ledger CSV
        </button>
    </div>
    <div class="grid grid-cols-2 sm:grid-cols-5 gap-2.5 mb-4">
        <input type="text" id="fin-search" placeholder="Search student, txn, UTR..." class="px-3 py-2 text-xs rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-900 text-slate-800 dark:text-slate-100">
        <input type="text" id="fin-from" placeholder="From Date" class="px-3 py-2 text-xs rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-900 text-slate-800 dark:text-slate-100 cursor-pointer">
        <input type="text" id="fin-to" placeholder="To Date" class="px-3 py-2 text-xs rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-900 text-slate-800 dark:text-slate-100 cursor-pointer">
        <select id="fin-mode" class="px-3 py-2 text-xs rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-900 text-slate-800 dark:text-slate-100">
            <option value="">All Modes</option>
            <option value="UPI">UPI</option>
            <option value="CASH">CASH</option>
        </select>
        <button type="button" id="fin-clear" class="px-3 py-2 text-xs font-bold rounded-xl border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-700 cursor-pointer">
            Clear Filters
        </button>
    </div>
    <div id="finance-table"></div>
    
    <!-- Pure Tailwind Modal: Edit Transaction -->
    <div x-show="editTxModalOpen" 
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm z-50 flex items-center justify-center p-4"
         style="display: none;">
        
        <div @click.away="editTxModalOpen = false" 
             class="bg-white dark:bg-slate-800 rounded-2xl shadow-2xl border border-slate-100 dark:border-slate-700 w-full max-w-md overflow-hidden transform transition-all">
            <div class="bg-slate-900 text-white p-5 flex items-center justify-between">
                <h4 class="font-bold text-base flex items-center gap-2">
                    <i class="fa-solid fa-wallet text-amber-400"></i> Edit Transaction: <span x-text="editForm.tx_reference"></span>
                </h4>
                <button @click="editTxModalOpen = false" class="text-slate-400 hover:text-white">
                    <i class="fa-solid fa-xmark text-lg"></i>
                </button>
            </div>
            
            <form id="edit-tx-form" class="p-6 space-y-4">
                @csrf
                <input type="hidden" name="id" x-model="editForm.id">
                <div>
                    <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase mb-1">Resident Student</label>
                    <input type="text" readonly x-model="editForm.student_name" class="w-full px-3.5 py-2.5 bg-slate-100 dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-slate-500 dark:text-slate-400 rounded-xl text-sm cursor-not-allowed">
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase mb-1">Transaction Amount (₹)</label>
                        <input type="number" name="amount" required x-model="editForm.amount_val" class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-xl text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none text-slate-900 dark:text-slate-100">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase mb-1">Payment Date</label>
                        <input type="date" name="due_date" x-model="editForm.raw_date" class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-xl text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none text-slate-900 dark:text-slate-100">
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase mb-1">Payment Mode</label>
                        <select name="payment_mode" required x-model="editForm.payment_mode" class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-xl text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none text-slate-900 dark:text-slate-100">
                            <option value="CASH">CASH</option>
                            <option value="UPI">UPI</option>
                            <option value="CHECK">CHECK</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase mb-1">UTR / Ref No</label>
                        <input type="text" name="utr" x-model="editForm.utr" class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-xl text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none text-slate-900 dark:text-slate-100">
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase mb-1">Verification Status</label>
                    <select name="status" required x-model="editForm.status" class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-xl text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none text-slate-900 dark:text-slate-100">
                        <option value="PENDING">PENDING</option>
                        <option value="PAID">PAID</option>
                        <option value="VERIFIED">VERIFIED</option>
                    </select>
                </div>

                <div class="flex items-center justify-between pt-4 border-t border-slate-100 dark:border-slate-700">
                    <button type="button" @click="deleteTransaction(editForm.id)" class="px-4 py-2 text-sm font-semibold text-white bg-rose-600 hover:bg-rose-700 rounded-xl shadow-md flex items-center gap-1.5"><i class="fa-solid fa-trash"></i> Delete Entry</button>
                    <div class="flex items-center gap-3">
                        <button type="button" @click="editTxModalOpen = false" class="px-4 py-2 text-sm font-semibold text-slate-600 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-700 rounded-xl">Cancel</button>
                        <button type="submit" class="px-5 py-2 text-sm font-semibold text-white bg-blue-600 hover:bg-blue-700 rounded-xl shadow-md">Save Changes</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Alpine.js Payment Proof Lightbox Modal -->
    <div x-show="proofModalOpen" 
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm z-50 flex items-center justify-center p-4"
         style="display: none;">
        
        <div @click.away="proofModalOpen = false" 
             class="bg-white dark:bg-slate-800 rounded-2xl shadow-2xl border border-slate-100 dark:border-slate-700 w-full max-w-lg overflow-hidden transform transition-all">
            
            <div class="bg-slate-900 text-white p-5 flex items-center justify-between border-b border-slate-800">
                <h4 class="font-bold text-base flex items-center gap-2">
                    <i class="fa-solid fa-receipt text-blue-400"></i> Payment Proof Details
                </h4>
                <div class="flex items-center gap-2">
                    <template x-if="proofData.image">
                        <a :href="proofData.image" target="_blank" rel="noopener noreferrer" class="px-3 py-1 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-xs font-bold transition-all flex items-center gap-1.5 shadow-sm">
                            <i class="fa-solid fa-arrow-up-right-from-square text-[10px]"></i> Open Original
                        </a>
                    </template>
                    <button @click="proofModalOpen = false" class="text-slate-400 hover:text-white p-1">
                        <i class="fa-solid fa-xmark text-lg"></i>
                    </button>
                </div>
            </div>

            <div class="p-6 space-y-4">
                <!-- Screenshot Box -->
                <div class="bg-slate-100 dark:bg-slate-900 rounded-xl overflow-hidden border border-slate-200 dark:border-slate-800 h-64 flex items-center justify-center relative">
                    <template x-if="proofData.image">
                        <img :src="proofData.image" class="w-full h-full object-contain cursor-zoom-in" @click="window.open(proofData.image, '_blank', 'noopener,noreferrer')" title="Click to view full image in a new tab">
                    </template>
                    <template x-if="!proofData.image">
                        <div class="text-slate-400 dark:text-slate-500 text-xs flex flex-col items-center gap-2">
                            <i class="fa-solid fa-image-portrait text-3xl"></i>
                            <span>No Screenshot Uploaded</span>
                        </div>
                    </template>
                </div>

                <!-- Info Table -->
                <div class="bg-slate-50 dark:bg-slate-900 p-4 rounded-xl border border-slate-200 dark:border-slate-850 text-xs space-y-2.5">
                    <div class="flex justify-between">
                        <span class="text-slate-500 dark:text-slate-400 font-semibold">Transaction ID:</span>
                        <span class="font-bold text-slate-900 dark:text-white font-mono" x-text="proofData.utr"></span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-slate-500 dark:text-slate-400 font-semibold">Amount:</span>
                        <span class="font-extrabold text-emerald-600 dark:text-emerald-400 text-sm" x-text="proofData.amount"></span>
                    </div>
                    <div class="flex justify-between border-t border-slate-200 dark:border-slate-800 pt-2.5">
                        <span class="text-slate-500 dark:text-slate-400 font-semibold">Paid Date:</span>
                        <span class="font-semibold text-slate-800 dark:text-slate-200" x-text="proofData.date"></span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-slate-500 dark:text-slate-400 font-semibold">Verified At:</span>
                        <span class="font-semibold text-slate-800 dark:text-slate-200" x-text="proofData.verified_at"></span>
                    </div>
                    <div class="flex justify-between border-t border-slate-200 dark:border-slate-800 pt-2.5 items-center">
                        <span class="text-slate-500 dark:text-slate-400 font-semibold">Verification Status:</span>
                        <div>
                            <template x-if="proofData.status === 'Verified' || proofData.status === 'VERIFIED' || proofData.status === 'PAID'">
                                <span class="bg-emerald-100 text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-400 text-[10px] font-bold px-2.5 py-1 rounded-full flex items-center gap-1">✓ Verified</span>
                            </template>
                            <template x-if="proofData.status === 'Pending' || proofData.status === 'PENDING'">
                                <span class="bg-amber-100 text-amber-700 dark:bg-amber-900/40 dark:text-amber-400 text-[10px] font-bold px-2.5 py-1 rounded-full flex items-center gap-1">🟡 Pending</span>
                            </template>
                            <template x-if="proofData.status === 'Rejected' || proofData.status === 'REJECTED'">
                                <span class="bg-rose-100 text-rose-700 dark:bg-rose-900/40 dark:text-rose-400 text-[10px] font-bold px-2.5 py-1 rounded-full flex items-center gap-1">🔴 Rejected</span>
                            </template>
                        </div>
                    </div>
                </div>

                <!-- Action Button -->
                <div class="flex justify-end pt-2">
                    <button type="button" @click="proofModalOpen = false" class="px-5 py-2 text-sm font-semibold text-white bg-slate-900 hover:bg-slate-850 dark:bg-slate-700 dark:hover:bg-slate-600 rounded-xl transition-all shadow-md">Close</button>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
    var txData = @json($transactions);

    var table = new Tabulator("#finance-table", {
        data: txData,
        layout: "fitColumns",
        pagination: "local",
        paginationSize: 10,
        paginationSizeSelector: [10, 20, 50, 100],
        paginationCounter: "rows",

        placeholder: "No Financial Transactions Found",
        columns: [
            {title: "Txn No.", field: "tx_reference", minWidth: 140, formatter: function(cell){
                return "<code class='bg-slate-100 dark:bg-slate-800 text-slate-800 dark:text-slate-200 px-2 py-0.5 rounded text-xs font-mono'>" + escHtml(cell.getValue()) + "</code>";
            }},
            {title: "Student Name", field: "student_name", minWidth: 140, formatter: function(cell){
                return "<strong class='text-slate-900 dark:text-slate-100'>" + escHtml(cell.getValue()) + "</strong>";
            }},
            {title: "Branch", field: "branch_name", minWidth: 130},
            {title: "Payment For", field: "payment_type", minWidth: 120, formatter: function(cell){
                var type = String(cell.getValue() || '');
                if(type.includes('Rent')) return '<span class="bg-blue-600 text-white text-[10px] font-bold px-2 py-0.5 rounded-md">' + escHtml(type) + '</span>';
                if(type.includes('Deposit')) return '<span class="bg-purple-600 text-white text-[10px] font-bold px-2 py-0.5 rounded-md">' + escHtml(type) + '</span>';
                return '<span class="bg-cyan-600 text-white text-[10px] font-bold px-2 py-0.5 rounded-md">' + escHtml(type) + '</span>';
            }},
            {title: "Amount", field: "amount", minWidth: 100, formatter: function(cell){
                return "<strong class='text-slate-900 dark:text-slate-100'>" + escHtml(cell.getValue()) + "</strong>";
            }},
            {title: "Payment Mode", field: "payment_mode", minWidth: 110, formatter: function(cell){
                return "<span class='font-semibold text-xs text-slate-700 dark:text-slate-300'>" + escHtml(cell.getValue()) + "</span>";
            }},
            {title: "Ref / UTR No.", field: "utr", minWidth: 140, formatter: function(cell){
                var row = cell.getRow().getData();
                var utr = escHtml(row.utr || 'N/A');
                if (row.proof_image) {
                    return '<div class="flex items-center gap-1.5 font-mono text-xs"><span class="truncate">' + utr + '</span><button type="button" class="text-blue-600 hover:text-blue-800 dark:text-blue-400 p-0.5 view-proof-btn" title="View Uploaded Payment Proof"><i class="fa-solid fa-eye text-xs"></i></button></div>';
                }
                return "<span class='font-mono text-xs text-slate-800 dark:text-slate-200'>" + utr + "</span>";
            }, cellClick: function(e, cell){
                var data = cell.getRow().getData();
                if (data.proof_image && (e.target.classList.contains('view-proof-btn') || e.target.closest('.view-proof-btn'))) {
                    window.dispatchEvent(new CustomEvent('open-proof-modal', { detail: {
                        image: data.proof_image,
                        utr: data.utr,
                        amount: data.amount,
                        date: data.date,
                        status: data.status,
                        verified_at: data.verified_at
                    }}));
                }
            }},
            {title: "Proof Receipt", field: "proof_image", minWidth: 130, formatter: function(cell){
                var url = cell.getValue();
                if(url) {
                    return '<button type="button" class="inline-flex items-center gap-1.5 px-2.5 py-1 text-xs font-bold text-blue-700 bg-blue-100 hover:bg-blue-200 dark:bg-blue-900/40 dark:text-blue-300 dark:hover:bg-blue-900/60 rounded-lg transition-colors view-proof-btn" title="View Uploaded Payment Proof"><i class="fa-solid fa-eye"></i> View Proof</button>';
                }
                return '<span class="text-slate-400 text-xs italic">No Proof</span>';
            }, cellClick: function(e, cell){
                var data = cell.getRow().getData();
                if (e.target.classList.contains('view-proof-btn') || e.target.closest('.view-proof-btn')) {
                    window.dispatchEvent(new CustomEvent('open-proof-modal', { detail: {
                        image: data.proof_image,
                        utr: data.utr,
                        amount: data.amount,
                        date: data.date,
                        status: data.status,
                        verified_at: data.verified_at
                    }}));
                }
            }},
            {title: "Paid Date", field: "date", minWidth: 110},
            {title: "Status", field: "status", minWidth: 120, formatter: function(cell){
                var status = cell.getValue();
                if(status === "Verified" || status === "VERIFIED" || status === "PAID") {
                    return '<span class="bg-emerald-100 text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-400 text-[11px] font-extrabold px-2.5 py-1 rounded-full cursor-pointer hover:bg-emerald-200 dark:hover:bg-emerald-900/60 transition-colors inline-block w-fit status-toggle-badge">🟢 Verified</span>';
                } else if(status === "Rejected" || status === "REJECTED") {
                    return '<span class="bg-rose-100 text-rose-700 dark:bg-rose-900/40 dark:text-rose-400 text-[11px] font-extrabold px-2.5 py-1 rounded-full cursor-pointer hover:bg-rose-200 dark:hover:bg-rose-900/60 transition-colors inline-block w-fit status-toggle-badge">🔴 Rejected</span>';
                } else {
                    return '<span class="bg-amber-100 text-amber-700 dark:bg-amber-900/40 dark:text-amber-400 text-[11px] font-extrabold px-2.5 py-1 rounded-full cursor-pointer hover:bg-amber-200 dark:hover:bg-amber-900/60 transition-colors inline-block w-fit status-toggle-badge">🟡 Pending</span>';
                }
            }, cellClick: function(e, cell){
                if (e.target.classList.contains('status-toggle-badge') || e.target.closest('.status-toggle-badge')) {
                    var data = cell.getRow().getData();
                    toggleTransactionStatus(data.id, cell);
                }
            }},
            {title: "Verified At", field: "verified_at", minWidth: 140},
            {title: "Actions", field: "id", minWidth: 160, hozAlign: "center", formatter: function(cell){
                var row = cell.getRow().getData();
                var html = '<div class="inline-flex items-center gap-2 whitespace-nowrap py-1">';
                if (row.proof_image) {
                    html += '<button type="button" class="w-8 h-8 inline-flex items-center justify-center bg-blue-100 hover:bg-blue-200 text-blue-700 dark:bg-blue-900/50 dark:text-blue-300 dark:hover:bg-blue-900/70 rounded-xl shadow-xs transition-all cursor-pointer view-proof-btn shrink-0" title="View Uploaded Payment Proof Receipt"><i class="fa-solid fa-eye text-xs"></i></button>';
                }
                html += '<button type="button" class="bg-amber-500 hover:bg-amber-600 text-slate-900 text-xs font-semibold px-2.5 py-1.5 rounded-xl shadow-xs inline-flex items-center gap-1 transition-all cursor-pointer edit-tx-btn shrink-0"><i class="fa-solid fa-pen-to-square"></i> Edit</button>';
                html += '</div>';
                return html;
            }, cellClick: function(e, cell){
                var data = cell.getRow().getData();
                if (e.target.classList.contains('view-proof-btn') || e.target.closest('.view-proof-btn')) {
                    if (data.proof_image) {
                        window.dispatchEvent(new CustomEvent('open-proof-modal', { detail: {
                            image: data.proof_image,
                            utr: data.utr,
                            amount: data.amount,
                            date: data.date,
                            status: data.status,
                            verified_at: data.verified_at
                        }}));
                    }
                } else if (e.target.classList.contains('edit-tx-btn') || e.target.closest('.edit-tx-btn')) {
                    var editData = {
                        id: data.id,
                        tx_reference: data.tx_reference,
                        student_name: data.student_name,
                        amount_val: data.amount_val,
                        raw_date: data.raw_date,
                        payment_mode: data.payment_mode,
                        utr: data.payment_mode === 'CASH' ? '' : data.utr,
                        status: data.status
                    };
                    window.dispatchEvent(new CustomEvent('open-edit-tx-modal', { detail: editData }));
                }
            }},
        ]
    });

    document.getElementById("export-finance-csv").addEventListener("click", function(){
        safeCsvDownload(table, "financial_ledger.csv");
    });

    function applyFinanceFilters() {
        var q = (document.getElementById("fin-search").value || "").toLowerCase().trim();
        var from = document.getElementById("fin-from").value;
        var to = document.getElementById("fin-to").value;
        var mode = (document.getElementById("fin-mode").value || "").toUpperCase();

        table.setFilter(function(data) {
            if (q) {
                var hay = ((data.student_name || "") + " " + (data.tx_reference || "") + " " + (data.utr_number || "") + " " + (data.branch_name || "")).toLowerCase();
                if (!hay.includes(q)) return false;
            }
            if (mode && String(data.payment_mode || "").toUpperCase() !== mode) return false;
            if (from || to) {
                var rawDate = data.raw_date || data.raw_payment_date || data.payment_date || data.date || "";
                var parsed = rawDate ? new Date(rawDate) : null;
                if (parsed && !isNaN(parsed.getTime())) {
                    var iso = parsed.toISOString().slice(0, 10);
                    if (from && iso < from) return false;
                    if (to && iso > to) return false;
                }
            }
            return true;
        });
    }

    ["fin-search", "fin-from", "fin-to", "fin-mode"].forEach(function(id) {
        var el = document.getElementById(id);
        if (el) el.addEventListener(id === "fin-search" ? "input" : "change", applyFinanceFilters);
    });
    document.getElementById("fin-clear").addEventListener("click", function() {
        document.getElementById("fin-search").value = "";
        if (window._finFromPicker) window._finFromPicker.clear(); else document.getElementById("fin-from").value = "";
        if (window._finToPicker) window._finToPicker.clear(); else document.getElementById("fin-to").value = "";
        document.getElementById("fin-mode").value = "";
        table.clearFilter();
    });

    document.getElementById("edit-tx-form").addEventListener("submit", function(e){
        e.preventDefault();
        var formData = new FormData(this);
        var id = this.querySelector('input[name="id"]').value;

        fetch(appUrl("super-admin/finance/" + id + "/update"), {
            method: "POST",
            headers: {
                "X-CSRF-TOKEN": "{{ csrf_token() }}",
                "Accept": "application/json"
            },
            body: formData
        })
        .then(res => res.json())
        .then(data => {
            if (data.status === "success") {
                toastr.success(data.message);
                window.dispatchEvent(new CustomEvent('close-edit-tx-modal'));
                setTimeout(() => window.location.reload(), 1000);
            } else {
                toastr.error(data.message || "Failed to update transaction.");
            }
        })
        .catch(err => {
            toastr.error("An error occurred during submission.");
        });
    });

    function toggleTransactionStatus(id, cell) {
        toastr.info("Updating transaction status...", "", { timeOut: 500 });
        fetch(appUrl("super-admin/finance/" + id + "/toggle-status"), {
            method: "POST",
            headers: {
                "X-CSRF-TOKEN": "{{ csrf_token() }}",
                "Accept": "application/json",
                "Content-Type": "application/json"
            }
        })
        .then(res => res.json())
        .then(data => {
            if (data.status === "success") {
                toastr.success(data.message);
                
                // Update the local cell and the complete row dataset dynamically without reloading
                cell.setValue(data.new_status);
                var rowData = cell.getRow().getData();
                rowData.status = data.new_status;
                rowData.verified_at = data.verified_at;
                cell.getRow().update(rowData);
            } else {
                toastr.error(data.message || "Failed to toggle status.");
            }
        })
        .catch(err => {
            toastr.error("An error occurred during submission.");
        });
    }

    function deleteTransaction(id) {
        Swal.fire({
            title: 'Delete Financial Transaction?',
            text: 'This will permanently remove this transaction from the financial ledger.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#EF4444',
            confirmButtonText: 'Yes, Delete Transaction'
        }).then((result) => {
            if (result.isConfirmed) {
                fetch(appUrl("super-admin/finance/" + id), {
                    method: "DELETE",
                    headers: {
                        "X-CSRF-TOKEN": "{{ csrf_token() }}",
                        "Accept": "application/json"
                    }
                })
                .then(res => res.json())
                .then(data => {
                    if (data.status === "success") {
                        toastr.success(data.message);
                        window.dispatchEvent(new CustomEvent('close-edit-tx-modal'));
                        setTimeout(() => window.location.reload(), 1000);
                    } else {
                        toastr.error(data.message || "Failed to delete transaction.");
                    }
                })
                .catch(err => {
                    toastr.error("An error occurred during deletion.");
                });
            }
        });
    }
</script>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/flatpickr/4.6.13/flatpickr.min.css">
<script src="https://cdnjs.cloudflare.com/ajax/libs/flatpickr/4.6.13/flatpickr.min.js"></script>
<script>
document.addEventListener("DOMContentLoaded", function() {
    if (typeof flatpickr === "undefined") return;
    window._finFromPicker = flatpickr("#fin-from", { dateFormat: "Y-m-d", altInput: true, altFormat: "d M Y", maxDate: "today", disableMobile: true, onChange: function() { if (typeof applyFinanceFilters === "function") applyFinanceFilters(); } });
    window._finToPicker = flatpickr("#fin-to", { dateFormat: "Y-m-d", altInput: true, altFormat: "d M Y", maxDate: "today", disableMobile: true, onChange: function() { if (typeof applyFinanceFilters === "function") applyFinanceFilters(); } });
});
</script>
@endsection
