@extends('layouts.admin')

@section('title', 'Student Directory - Rudra Group PG')
@section('page_title', 'Branch Student Directory')

@section('content')
<div x-data="{
        addStudentModalOpen: false,
        addSaving: false,
        search: '',
        page: 1,
        perPage: 15,
        addForm: {
            full_name: '',
            phone: '',
            email: '',
            password: '',
            branch_id: '{{ $branches->first()?->id ?? '' }}',
            room_id: '',
            bed_id: '',
            joining_date: new Date().toISOString().slice(0, 10),
            stay_type: 'MONTHLY',
            daily_rate: 0,
            monthly_rent: 0,
            security_deposit: 0
        }
     }" class="space-y-6">

    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h3 class="text-lg font-bold text-slate-900 dark:text-slate-100">Branch Student Directory</h3>
            <p class="text-xs text-slate-500 dark:text-slate-400">All active and pending students in your assigned branch(es).</p>
        </div>
        <div class="flex items-center gap-2.5">
            <input type="text" x-model="search" @input="page = 1" placeholder="Search name, phone, room..."
                   class="px-3.5 py-2 text-xs rounded-xl border border-slate-200 dark:border-slate-600 bg-white dark:bg-slate-800 w-56">
            <button type="button" @click="addStudentModalOpen = true" class="bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold px-4 py-2.5 rounded-xl shadow-sm flex items-center gap-2 cursor-pointer">
                <i class="fa-solid fa-user-plus"></i> Add Student
            </button>
        </div>
    </div>

    <div class="bg-white dark:bg-slate-800 rounded-2xl shadow-sm border border-slate-200 dark:border-slate-700 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-900 text-white text-xs uppercase tracking-wider">
                        <th class="px-4 py-3">Student</th>
                        <th class="px-4 py-3">Branch</th>
                        <th class="px-4 py-3">Room / Bed</th>
                        <th class="px-4 py-3">Stay Type</th>
                        <th class="px-4 py-3 text-right">Rent Due</th>
                        <th class="px-4 py-3">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-700 text-xs">
                    @forelse($students as $idx => $s)
                        <tr class="hover:bg-slate-50 dark:hover:bg-slate-700/40"
                            x-show="(search === '' || '{{ strtolower($s->full_name . ' ' . $s->phone . ' ' . ($s->room->room_number ?? '') . ' ' . ($s->branch->name ?? '')) }}'.includes(search.toLowerCase())) && ({{ $idx }} >= (page - 1) * perPage && {{ $idx }} < page * perPage)">
                            <td class="px-4 py-3">
                                <div class="font-bold text-slate-900 dark:text-slate-100">{{ $s->full_name }}</div>
                                <div class="text-slate-500">{{ $s->phone }} • {{ $s->app_reference }}</div>
                            </td>
                            <td class="px-4 py-3 font-semibold">{{ $s->branch->name ?? '-' }}</td>
                            <td class="px-4 py-3">
                                @if($s->room && $s->bed)
                                    Room {{ $s->room->room_number }} ({{ $s->bed->bed_code }})
                                @else
                                    <span class="text-amber-600 font-semibold">Unassigned</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 font-semibold">{{ $s->stay_type ?? 'MONTHLY' }}</td>
                            <td class="px-4 py-3 text-right font-bold">₹{{ number_format($s->rent_balance_due ?? 0, 0) }}</td>
                            <td class="px-4 py-3">
                                <span class="px-2.5 py-1 rounded-full font-bold text-[11px] {{ $s->status === 'ACTIVE' ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700' }}">
                                    {{ $s->status }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-4 py-8 text-center text-slate-400">No students found in your branch.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="px-6 py-3 border-t border-slate-100 dark:border-slate-700 flex items-center justify-between text-xs text-slate-500">
            <span>Page <strong x-text="page"></strong> of <strong>{{ max(1, ceil($students->count() / 15)) }}</strong></span>
            <div class="flex gap-2">
                <button type="button" @click="if(page > 1) page--" :disabled="page <= 1" class="px-3 py-1 rounded-lg border disabled:opacity-40 cursor-pointer">Prev</button>
                <button type="button" @click="if(page < {{ max(1, ceil($students->count() / 15)) }}) page++" :disabled="page >= {{ max(1, ceil($students->count() / 15)) }}" class="px-3 py-1 rounded-lg border disabled:opacity-40 cursor-pointer">Next</button>
            </div>
        </div>
    </div>

    <!-- Add New Student Modal -->
    <div x-show="addStudentModalOpen" style="display: none;" class="fixed inset-0 z-[100] flex items-center justify-center p-4 bg-slate-900/75 backdrop-blur-sm overflow-y-auto">
        <div @click.away="addStudentModalOpen = false" class="relative w-full max-w-2xl bg-white dark:bg-slate-800 rounded-2xl shadow-2xl border border-slate-200 dark:border-slate-700 overflow-hidden my-8">
            <div class="px-6 py-4 bg-slate-900 text-white flex items-center justify-between">
                <h4 class="font-bold text-sm">Add New Student</h4>
                <button type="button" @click="addStudentModalOpen = false" class="text-slate-400 hover:text-white"><i class="fa-solid fa-xmark"></i></button>
            </div>
            <form @submit.prevent="
                addSaving = true;
                fetch('{{ route('sub_admin.students.store') }}', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content },
                    body: JSON.stringify(addForm)
                })
                .then(async r => { const d = await r.json(); if (!r.ok) throw new Error(d.errors ? Object.values(d.errors)[0][0] : (d.message || 'Failed')); return d; })
                .then(d => { if (typeof toastr !== 'undefined') toastr.success(d.message || 'Student added!'); addStudentModalOpen = false; setTimeout(() => window.location.reload(), 600); })
                .catch(e => { if (typeof toastr !== 'undefined') toastr.error(e.message); else alert(e.message); })
                .finally(() => { addSaving = false; });
            " class="p-6 space-y-4">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold mb-1">Full Name *</label>
                        <input type="text" x-model="addForm.full_name" required class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 dark:border-slate-600 bg-slate-50 dark:bg-slate-900">
                    </div>
                    <div>
                        <label class="block text-xs font-bold mb-1">Phone Number *</label>
                        <input type="text" x-model="addForm.phone" required class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 dark:border-slate-600 bg-slate-50 dark:bg-slate-900">
                    </div>
                    <div>
                        <label class="block text-xs font-bold mb-1">Email (Optional)</label>
                        <input type="email" x-model="addForm.email" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 dark:border-slate-600 bg-slate-50 dark:bg-slate-900">
                    </div>
                    <div>
                        <label class="block text-xs font-bold mb-1">Password (Default: Rudra@123)</label>
                        <input type="text" x-model="addForm.password" placeholder="Leave blank for Rudra@123" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 dark:border-slate-600 bg-slate-50 dark:bg-slate-900">
                    </div>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-bold mb-1">Stay / Billing Type</label>
                        <select x-model="addForm.stay_type" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 dark:border-slate-600 bg-slate-50 dark:bg-slate-900">
                            <option value="MONTHLY">Monthly</option>
                            <option value="FIFTEEN_DAYS">15 Days</option>
                            <option value="DAILY">Daily</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold mb-1">Rent (₹)</label>
                        <input type="number" min="0" x-model="addForm.monthly_rent" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 dark:border-slate-600 bg-slate-50 dark:bg-slate-900">
                    </div>
                    <div>
                        <label class="block text-xs font-bold mb-1">Deposit (₹)</label>
                        <input type="number" min="0" x-model="addForm.security_deposit" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 dark:border-slate-600 bg-slate-50 dark:bg-slate-900">
                    </div>
                </div>
                <div class="flex justify-end gap-3 pt-3 border-t">
                    <button type="button" @click="addStudentModalOpen = false" class="px-4 py-2 text-xs font-semibold rounded-xl border">Cancel</button>
                    <button type="submit" :disabled="addSaving" class="px-6 py-2 text-xs font-bold text-white bg-blue-600 hover:bg-blue-700 rounded-xl">
                        <span x-text="addSaving ? 'Adding...' : 'Add Student'"></span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
