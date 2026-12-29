@extends('layouts.admin')

@section('title', 'Student Verification Desk - ' . (isset($activeBranch) && $activeBranch ? $activeBranch->name : 'Rudra Group PG'))
@section('page_title', 'Student Verification Desk' . (isset($activeBranch) && $activeBranch ? ' (' . $activeBranch->name . ')' : ''))

@section('content')
<div x-data="{ 
        verifyModalOpen: false, 
        activeStudent: {}, 
        selectedBedId: '', 
        availableBeds: (window.availableBedsData || []), 
        lightboxOpen: false, 
        lightboxSrc: '', 
        lightboxTitle: '', 
        isEditingRoom: false,
        isEditingAmounts: false,
        editRent: 0,
        editDeposit: 0,
        isSavingAmounts: false,
        addStudentModalOpen: false,
        addSaving: false,
        addForm: {
            full_name: '',
            phone: '',
            email: '',
            password: '',
            branch_id: '{{ isset($activeBranch) && $activeBranch ? $activeBranch->id : '' }}',
            bed_id: '',
            joining_date: new Date().toISOString().slice(0, 10),
            stay_type: 'MONTHLY',
            daily_rate: 0,
            monthly_rent: 0,
            security_deposit: 0,
            initial_meter_reading: 0,
            aadhaar_number: '',
            pan_number: '',
            parent_name: '',
            parent_phone: ''
        }
     }"
     @open-verify-modal.window="
        activeStudent = $event.detail; 
        selectedBedId = ''; 
        isEditingRoom = false; 
        isEditingAmounts = false;
        editRent = activeStudent.numeric_rent || 0;
        editDeposit = activeStudent.numeric_deposit || 0;
        verifyModalOpen = true;
     "
     @close-verify-modal.window="verifyModalOpen = false"
     @amounts-updated.window="isEditingAmounts = false; isSavingAmounts = false"
     @open-lightbox.window="lightboxSrc = $event.detail.src; lightboxTitle = $event.detail.title; lightboxOpen = true">
    <div class="flex justify-end mb-4">
        <button type="button" @click="addStudentModalOpen = true" class="bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold px-4 py-2.5 rounded-xl shadow-sm transition-all flex items-center gap-2 cursor-pointer">
            <i class="fa-solid fa-user-plus"></i> Add Student
        </button>
    </div>

    <!-- Add New Student Modal (Sub Admin) -->
    <div x-show="addStudentModalOpen" style="display: none;" class="fixed inset-0 z-[100] flex items-center justify-center p-4 bg-slate-900/75 backdrop-blur-sm overflow-y-auto">
        <div @click.away="addStudentModalOpen = false" class="relative w-full max-w-2xl bg-white dark:bg-slate-800 rounded-2xl shadow-2xl border border-slate-200 dark:border-slate-700 overflow-hidden my-8">
            <div class="px-6 py-4 bg-slate-900 text-white flex items-center justify-between">
                <h4 class="font-bold text-sm tracking-wide flex items-center gap-2">
                    <i class="fa-solid fa-user-plus text-blue-400"></i> Add New Student (Sub-Admin)
                </h4>
                <button type="button" @click="addStudentModalOpen = false" class="text-slate-400 hover:text-white p-1 rounded-lg"><i class="fa-solid fa-xmark text-lg"></i></button>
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
            " class="p-6 max-h-[80vh] overflow-y-auto space-y-4">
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
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 pt-2 border-t border-slate-100 dark:border-slate-700">
                    <div>
                        <label class="block text-xs font-bold mb-1">Available Bed (Optional)</label>
                        <select x-model="addForm.bed_id" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 dark:border-slate-600 bg-slate-50 dark:bg-slate-900">
                            <option value="">Select Bed</option>
                            <template x-for="bd in availableBeds" :key="bd.id">
                                <option :value="String(bd.id)" x-text="`Room ${bd.room_number} (${bd.bed_code}) - ₹${bd.rent}/mo`"></option>
                            </template>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold mb-1">Joining Date</label>
                        <input type="date" x-model="addForm.joining_date" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 dark:border-slate-600 bg-slate-50 dark:bg-slate-900">
                    </div>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4 pt-2 border-t border-slate-100 dark:border-slate-700">
                    <div>
                        <label class="block text-xs font-bold mb-1">Stay / Billing Type</label>
                        <select x-model="addForm.stay_type" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 dark:border-slate-600 bg-slate-50 dark:bg-slate-900">
                            <option value="MONTHLY">Monthly</option>
                            <option value="FIFTEEN_DAYS">15 Days</option>
                            <option value="DAILY">Daily</option>
                        </select>
                    </div>
                    <div x-show="addForm.stay_type === 'DAILY'">
                        <label class="block text-xs font-bold mb-1">Per-Day Rate (₹)</label>
                        <input type="number" min="0" x-model="addForm.daily_rate" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 dark:border-slate-600 bg-slate-50 dark:bg-slate-900">
                    </div>
                    <div>
                        <label class="block text-xs font-bold mb-1">Monthly / 15-Day Rent (₹)</label>
                        <input type="number" min="0" x-model="addForm.monthly_rent" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 dark:border-slate-600 bg-slate-50 dark:bg-slate-900">
                    </div>
                    <div>
                        <label class="block text-xs font-bold mb-1">Security Deposit (₹)</label>
                        <input type="number" min="0" x-model="addForm.security_deposit" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 dark:border-slate-600 bg-slate-50 dark:bg-slate-900">
                    </div>
                </div>
                <div class="flex justify-end gap-3 pt-4 border-t border-slate-100 dark:border-slate-700">
                    <button type="button" @click="addStudentModalOpen = false" class="px-4 py-2 text-xs font-semibold rounded-xl border">Cancel</button>
                    <button type="submit" :disabled="addSaving" class="px-6 py-2 text-xs font-bold text-white bg-blue-600 hover:bg-blue-700 rounded-xl">
                        <span x-text="addSaving ? 'Adding...' : 'Add Student'"></span>
                    </button>
                </div>
            </form>
        </div>
    </div>
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
        <div>
            <h3 class="text-lg font-bold text-slate-900 dark:text-slate-100">Student Booking Approval Queue</h3>
            <p class="text-xs text-slate-500 dark:text-slate-400">Verify student Aadhaar &amp; secondary ID (PAN / Election Card / DL) documents and offline payment proofs before bed allocation.</p>
        </div>
    </div>

    <!-- Tabulator Verification Table -->
        <div class="bg-white dark:bg-slate-800 p-6 rounded-2xl border border-slate-200 dark:border-slate-700 shadow-xs mb-8 overflow-x-auto">
        <div class="flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-3 mb-4">
            <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3 w-full sm:w-auto">
                <input type="text" id="verify-search" 
                       class="px-3.5 py-2 bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-xl text-sm w-full sm:w-72 focus:outline-none focus:ring-2 focus:ring-blue-500 text-slate-900 dark:text-slate-100" 
                       placeholder="🔍 Search applicant name, room...">
                <select id="verify-status-filter"
                        class="px-3.5 py-2 bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-xl text-xs font-semibold text-slate-700 dark:text-slate-200 focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <option value="">All Statuses</option>
                    <option value="PENDING">Pending / In Progress</option>
                    <option value="APPROVED">Complete & Active</option>
                    <option value="EXITED">Left PG (Exited)</option>
                    <option value="ARCHIVED">Archived / Deleted</option>
                    <option value="REJECTED">Rejected</option>
                </select>
            </div>
            <button id="export-verifications-csv" class="border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-700 text-xs font-semibold px-4 py-2.5 rounded-xl transition-all flex items-center justify-center gap-2">
                <i class="fa-solid fa-file-csv"></i> Export Queue CSV
            </button>
        </div>
        <div id="verifications-table"></div>
    </div>

    <!-- Pure Tailwind Modal: View Document Verification -->
    <div x-show="verifyModalOpen" 
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm z-50 flex items-center justify-center p-4">
        
        <div @click.away="if (!document.querySelector('.swal2-container') && !lightboxOpen) verifyModalOpen = false" 
             class="bg-white dark:bg-slate-800 rounded-2xl shadow-2xl border border-slate-100 dark:border-slate-700 w-full max-w-5xl max-h-[92vh] flex flex-col overflow-hidden transform transition-all">
            
            <div class="bg-slate-900 text-white p-5 flex items-center justify-between">
                <h4 class="font-bold text-base flex items-center gap-2">
                    <i class="fa-solid fa-user-shield text-blue-400"></i> Applicant Audit Desk: <span class="text-blue-300" x-text="activeStudent.student_name"></span>
                </h4>
                <button @click="verifyModalOpen = false" class="text-slate-400 hover:text-white">
                    <i class="fa-solid fa-xmark text-lg"></i>
                </button>
            </div>

            <!-- Rejected Banner (When Application is Rejected) -->
            <template x-if="activeStudent.is_rejected">
                <div class="px-6 py-3 bg-rose-50 dark:bg-rose-950/60 border-b border-rose-200 dark:border-rose-900 flex flex-wrap items-center justify-between gap-2 text-xs">
                    <div class="flex items-center gap-2 text-rose-700 dark:text-rose-300 font-bold">
                        <i class="fa-solid fa-circle-xmark text-base text-rose-600 dark:text-rose-400"></i>
                        <span>Application Rejected</span>
                        <span x-show="activeStudent.rejection_reason" class="font-normal text-rose-600 dark:text-rose-300" x-text="'— ' + activeStudent.rejection_reason"></span>
                    </div>
                    <span x-show="activeStudent.processed_at" class="text-[11px] font-medium text-rose-500 dark:text-rose-400" x-text="'Rejected on: ' + activeStudent.processed_at"></span>
                </div>
            </template>

            <!-- Archived / Soft-Deleted Banner -->
            <template x-if="activeStudent.is_student_deleted && !activeStudent.is_rejected">
                <div class="px-6 py-3 bg-amber-50 dark:bg-amber-950/60 border-b border-amber-200 dark:border-amber-900 flex flex-wrap items-center justify-between gap-2 text-xs">
                    <div class="flex items-center gap-2 text-amber-800 dark:text-amber-200 font-bold">
                        <i class="fa-solid fa-box-archive text-base text-amber-600 dark:text-amber-400"></i>
                        <span>Resident Profile Archived (Soft-Deleted)</span>
                        <span class="font-normal text-amber-700 dark:text-amber-300">— All contact, KYC, and payment data is preserved. Restore the profile to resume verification.</span>
                    </div>
                    <div class="flex items-center gap-2">
                        <span x-show="activeStudent.deleted_at" class="text-[11px] font-medium text-amber-600 dark:text-amber-400" x-text="'Archived on: ' + activeStudent.deleted_at"></span>
                        <button type="button" @click.stop="restoreDeletedStudent(activeStudent)" class="px-3 py-1 bg-amber-600 hover:bg-amber-700 text-white text-[11px] font-bold rounded-lg transition-colors cursor-pointer">
                            <i class="fa-solid fa-rotate-left mr-1"></i> Restore Profile
                        </button>
                    </div>
                </div>
            </template>

            <!-- Sequential Step Progression Stepper Bar -->
            <div x-show="!activeStudent.is_rejected && !activeStudent.is_student_deleted" class="px-6 py-2.5 bg-slate-100 dark:bg-slate-900/90 border-b border-slate-200 dark:border-slate-800 flex items-center justify-between text-xs font-semibold">
                <div class="flex items-center gap-1.5" :class="activeStudent.is_kyc_approved ? 'text-emerald-600 dark:text-emerald-400' : 'text-blue-600 dark:text-blue-400'">
                    <i class="fa-solid" :class="activeStudent.is_kyc_approved ? 'fa-circle-check text-emerald-500' : 'fa-circle-dot text-blue-500'"></i>
                    <span>Step 1: KYC Audit</span>
                    <span class="text-[10px] px-1.5 py-0.2 rounded" :class="activeStudent.is_kyc_approved ? 'bg-emerald-100 text-emerald-700' : 'bg-blue-100 text-blue-700'" x-text="activeStudent.is_kyc_approved ? 'Approved' : 'Pending'"></span>
                </div>
                <i class="fa-solid fa-chevron-right text-slate-300 text-[10px]"></i>
                <div class="flex items-center gap-1.5" :class="activeStudent.is_bed_assigned ? 'text-emerald-600 dark:text-emerald-400' : (activeStudent.is_kyc_approved ? 'text-amber-600 dark:text-amber-400' : 'text-slate-400')">
                    <i class="fa-solid" :class="activeStudent.is_bed_assigned ? 'fa-circle-check text-emerald-500' : (activeStudent.is_kyc_approved ? 'fa-circle-dot text-amber-500' : 'fa-lock text-slate-400')"></i>
                    <span>Step 2: Room & Bed</span>
                    <span class="text-[10px] px-1.5 py-0.2 rounded" :class="activeStudent.is_bed_assigned ? 'bg-emerald-100 text-emerald-700' : (activeStudent.is_kyc_approved ? 'bg-amber-100 text-amber-800' : 'bg-slate-200 text-slate-500')" x-text="activeStudent.is_bed_assigned ? ('Room ' + activeStudent.room_number) : (activeStudent.is_kyc_approved ? 'Ready to Assign' : 'Locked')"></span>
                </div>
                <i class="fa-solid fa-chevron-right text-slate-300 text-[10px]"></i>
                <div class="flex items-center gap-1.5" :class="activeStudent.is_payment_done ? 'text-emerald-600 dark:text-emerald-400' : (activeStudent.is_bed_assigned ? 'text-purple-600 dark:text-purple-400' : 'text-slate-400')">
                    <i class="fa-solid" :class="activeStudent.is_payment_done ? 'fa-circle-check text-emerald-500' : (activeStudent.is_bed_assigned ? 'fa-circle-dot text-purple-500' : 'fa-lock text-slate-400')"></i>
                    <span>Step 3: Handover & Active</span>
                    <span class="text-[10px] px-1.5 py-0.2 rounded" :class="activeStudent.is_payment_done ? 'bg-emerald-100 text-emerald-700' : (activeStudent.is_bed_assigned ? 'bg-purple-100 text-purple-700' : 'bg-slate-200 text-slate-500')" x-text="activeStudent.is_payment_done ? 'Complete' : (activeStudent.is_bed_assigned ? 'Ready for Handover' : 'Locked')"></span>
                </div>
            </div>
            
            <div class="p-6 overflow-y-auto flex-1 grid grid-cols-1 md:grid-cols-12 gap-6">
                <!-- Left: Student Details & Bed Assignment -->
                <div class="md:col-span-5 space-y-4 border-r border-slate-100 dark:border-slate-700 pr-4">
                    <h5 class="text-xs font-bold text-blue-600 dark:text-blue-400 uppercase tracking-wider flex items-center gap-1.5">
                        <i class="fa-solid fa-id-card"></i> Personal & Contact Info
                    </h5>
                    
                    <div class="bg-slate-50 dark:bg-slate-900 p-3.5 rounded-xl border border-slate-200 dark:border-slate-700 space-y-2 text-xs">
                        <div class="flex justify-between">
                            <span class="text-slate-500 dark:text-slate-400 font-medium">Ref Code:</span>
                            <span class="font-mono font-bold text-slate-900 dark:text-slate-100" x-text="activeStudent.id"></span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-slate-500 dark:text-slate-400 font-medium">Phone:</span>
                            <span class="font-semibold text-slate-800 dark:text-slate-200" x-text="activeStudent.phone"></span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-slate-500 dark:text-slate-400 font-medium">Email:</span>
                            <span class="font-semibold text-slate-800 dark:text-slate-200" x-text="activeStudent.email"></span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-slate-500 dark:text-slate-400 font-medium">Aadhaar No:</span>
                            <span class="font-semibold text-slate-800 dark:text-slate-200" x-text="activeStudent.aadhaar"></span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-slate-500 dark:text-slate-400 font-medium" x-text="(activeStudent.secondary_id_label || 'PAN / Election Card / DL') + ' No:'"></span>
                            <span class="font-semibold text-slate-800 dark:text-slate-200" x-text="activeStudent.pan"></span>
                        </div>
                    </div>

                    <h5 class="text-xs font-bold text-blue-600 dark:text-blue-400 uppercase tracking-wider flex items-center gap-1.5 pt-1">
                        <i class="fa-solid fa-people-roof"></i> Parent & Address Info
                    </h5>
                    <div class="bg-slate-50 dark:bg-slate-900 p-3.5 rounded-xl border border-slate-200 dark:border-slate-700 space-y-2 text-xs">
                        <div class="flex justify-between">
                            <span class="text-slate-500 dark:text-slate-400 font-medium">Parent Name:</span>
                            <span class="font-semibold text-slate-800 dark:text-slate-200" x-text="activeStudent.parent_name"></span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-slate-500 dark:text-slate-400 font-medium">Parent Phone:</span>
                            <span class="font-semibold text-slate-800 dark:text-slate-200" x-text="activeStudent.parent_phone"></span>
                        </div>
                        <div>
                            <span class="text-slate-500 dark:text-slate-400 font-medium block mb-0.5">Permanent Address:</span>
                            <span class="font-normal text-slate-700 dark:text-slate-300 block leading-tight" x-text="activeStudent.address"></span>
                        </div>
                    </div>

                    <!-- Step 2 Room & Bed Allocation Section -->
                    <h5 class="text-xs font-bold text-blue-600 dark:text-blue-400 uppercase tracking-wider flex items-center gap-1.5 pt-1">
                        <i class="fa-solid fa-bed"></i> Step 2: Assign Room & Bed
                    </h5>

                    <!-- If KYC is not approved, show lock -->
                    <template x-if="!activeStudent.is_kyc_approved">
                        <div class="p-3.5 bg-slate-100 dark:bg-slate-900/60 rounded-xl border border-slate-200 dark:border-slate-800 text-center text-xs space-y-1.5">
                            <i class="fa-solid fa-lock text-slate-400 text-lg"></i>
                            <div class="font-bold text-slate-700 dark:text-slate-300">Room & Bed Allocation Locked</div>
                            <p class="text-slate-500 dark:text-slate-400 text-[11px]">Audit and approve Student KYC documents (Step 1) to unlock bed allocation.</p>
                        </div>
                    </template>

                    <!-- If KYC is approved, show allocation controls -->
                    <template x-if="activeStudent.is_kyc_approved">
                        <div class="bg-blue-50/60 dark:bg-blue-900/30 p-3.5 rounded-xl border border-blue-100 dark:border-blue-900 space-y-2 text-xs">
                            <div class="flex justify-between items-center mb-1">
                                <label class="block text-[11px] font-semibold text-slate-700 dark:text-slate-300">Room & Pricing Allocation:</label>
                                <div class="flex items-center gap-1.5">
                                    <button type="button" @click="isEditingRoom = !isEditingRoom" class="text-[10px] bg-blue-100 text-blue-700 dark:bg-blue-900/50 dark:text-blue-300 px-2 py-0.5 rounded font-bold hover:bg-blue-200 transition-colors">
                                        <i class="fa-solid fa-bed mr-1"></i> <span x-text="activeStudent.is_bed_assigned ? 'Change Bed' : 'Choose Bed'"></span>
                                    </button>
                                    <button type="button" @click="isEditingAmounts = !isEditingAmounts; if(isEditingAmounts){ editRent = activeStudent.numeric_rent || 0; editDeposit = activeStudent.numeric_deposit || 0; }" class="text-[10px] bg-amber-100 text-amber-800 dark:bg-amber-900/50 dark:text-amber-300 px-2 py-0.5 rounded font-bold hover:bg-amber-200 transition-colors flex items-center gap-1">
                                        <i class="fa-solid fa-pen-to-square"></i> <span x-text="isEditingAmounts ? 'Cancel' : 'Edit Rent & Deposit'"></span>
                                    </button>
                                </div>
                            </div>
                            <div x-show="isEditingRoom || !activeStudent.is_bed_assigned" class="space-y-1">
                                <select x-model="selectedBedId" 
                                        @change="
                                            const b = availableBeds.find(x => x.id == selectedBedId);
                                            if (b) {
                                                editRent = b.monthly_rent;
                                                editDeposit = b.security_deposit;
                                            }
                                        "
                                        class="w-full px-2.5 py-1.5 bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg text-xs font-medium focus:ring-2 focus:ring-blue-500 focus:outline-none dark:text-slate-100">
                                    <option value="">Select Bed from Available List</option>
                                    <template x-for="bed in availableBeds" :key="bed.id">
                                        <option :value="bed.id" x-text="bed.label"></option>
                                    </template>
                                </select>
                            </div>
                            <div class="flex justify-between pt-1">
                                <span class="text-slate-600 dark:text-slate-400">Allocated Spot:</span>
                                <span class="font-bold text-slate-900 dark:text-slate-100" x-text="(!activeStudent.room_number || activeStudent.room_number === 'Pending' || activeStudent.room_number === 'Unassigned') ? 'Room Not Assigned Yet' : 'Room ' + activeStudent.room_number + ' (' + activeStudent.bed_code + ')'"></span>
                            </div>
                            
                            <!-- Monthly Rent Display with Quick Edit Trigger -->
                            <div class="flex justify-between items-center py-0.5">
                                <span class="text-slate-600 dark:text-slate-400">Monthly Rent:</span>
                                <div class="flex items-center gap-1.5">
                                    <span class="font-bold text-blue-600 dark:text-blue-400" x-text="activeStudent.rent"></span>
                                    <button type="button" @click="isEditingAmounts = true; editRent = activeStudent.numeric_rent || 0; editDeposit = activeStudent.numeric_deposit || 0;" class="text-slate-400 hover:text-amber-600 dark:hover:text-amber-400 transition-colors text-xs p-0.5" title="Edit Monthly Rent & Deposit">
                                        <i class="fa-solid fa-pen-to-square"></i>
                                    </button>
                                </div>
                            </div>

                            <!-- Security Deposit Display with Quick Edit Trigger -->
                            <div class="flex justify-between items-center py-0.5">
                                <span class="text-slate-600 dark:text-slate-400">Security Deposit:</span>
                                <div class="flex items-center gap-1.5">
                                    <span class="font-bold text-slate-900 dark:text-slate-100" x-text="activeStudent.deposit"></span>
                                    <button type="button" @click="isEditingAmounts = true; editRent = activeStudent.numeric_rent || 0; editDeposit = activeStudent.numeric_deposit || 0;" class="text-slate-400 hover:text-amber-600 dark:hover:text-amber-400 transition-colors text-xs p-0.5" title="Edit Monthly Rent & Deposit">
                                        <i class="fa-solid fa-pen-to-square"></i>
                                    </button>
                                </div>
                            </div>

                            <!-- Inline Edit Rent & Security Deposit Box -->
                            <div x-show="isEditingAmounts" 
                                 x-transition
                                 class="p-3 bg-white dark:bg-slate-800 rounded-xl border border-amber-300 dark:border-amber-700/80 shadow-xs space-y-2.5 mt-2">
                                <div class="flex items-center justify-between border-b border-slate-100 dark:border-slate-700 pb-1.5">
                                    <span class="text-[11px] font-bold text-amber-700 dark:text-amber-400 flex items-center gap-1">
                                        <i class="fa-solid fa-pen-to-square"></i> Edit Rent & Deposit Amounts
                                    </span>
                                    <button type="button" @click="isEditingAmounts = false" class="text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 text-xs">
                                        <i class="fa-solid fa-xmark"></i>
                                    </button>
                                </div>
                                <div class="grid grid-cols-2 gap-2">
                                    <div>
                                        <label class="block text-[10px] font-bold uppercase text-slate-500 dark:text-slate-400 mb-0.5">Monthly Rent (₹)</label>
                                        <input type="number" x-model.number="editRent" min="0" step="100" class="w-full px-2.5 py-1.5 bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-lg text-xs font-bold text-blue-600 dark:text-blue-400 focus:ring-2 focus:ring-blue-500 focus:outline-none">
                                    </div>
                                    <div>
                                        <label class="block text-[10px] font-bold uppercase text-slate-500 dark:text-slate-400 mb-0.5">Security Deposit (₹)</label>
                                        <input type="number" x-model.number="editDeposit" min="0" step="100" class="w-full px-2.5 py-1.5 bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-lg text-xs font-bold text-emerald-600 dark:text-emerald-400 focus:ring-2 focus:ring-emerald-500 focus:outline-none">
                                    </div>
                                </div>
                                <div class="flex items-center justify-between pt-1">
                                    <span class="text-[10px] text-slate-500 dark:text-slate-400">
                                        Total: <strong class="text-slate-800 dark:text-slate-200 font-bold" x-text="'₹' + (Number(editRent || 0) + Number(editDeposit || 0)).toLocaleString('en-IN')"></strong>
                                    </span>
                                    <div class="flex items-center gap-1.5">
                                        <button type="button" @click="isEditingAmounts = false" class="px-2.5 py-1 text-[11px] font-semibold text-slate-600 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-700 rounded-lg transition-colors">
                                            Cancel
                                        </button>
                                        <button type="button" @click="isSavingAmounts = true; saveVerificationAmounts(activeStudent, editRent, editDeposit)" :disabled="isSavingAmounts" class="px-3 py-1 bg-amber-600 hover:bg-amber-700 text-white text-[11px] font-bold rounded-lg transition-colors shadow-xs flex items-center gap-1 disabled:opacity-50">
                                            <i class="fa-solid fa-check" x-show="!isSavingAmounts"></i>
                                            <i class="fa-solid fa-spinner fa-spin" x-show="isSavingAmounts"></i>
                                            <span x-text="isSavingAmounts ? 'Saving...' : 'Save Amounts'"></span>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </template>
                </div>

                <!-- Center/Right: Images Preview & Lightbox Triggers -->
                <div class="md:col-span-7 space-y-4">
                    <h5 class="text-xs font-bold text-blue-600 dark:text-blue-400 uppercase tracking-wider flex items-center justify-between">
                        <span class="flex items-center gap-1.5"><i class="fa-solid fa-images"></i> Step 1: KYC Document Attachments</span>
                        <span class="text-[10px] text-slate-400 font-normal"><i class="fa-solid fa-magnifying-glass-plus mr-0.5"></i> Click image to zoom</span>
                    </h5>
                    
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-[11px] font-bold text-slate-600 dark:text-slate-400 uppercase mb-1">Passport Profile Photo</label>
                            <div class="bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-xl p-1 text-center relative group cursor-pointer overflow-hidden"
                                 @click="activeStudent.profile_photo && $dispatch('open-lightbox', { src: activeStudent.profile_photo, title: 'Profile Photo - ' + activeStudent.student_name })">
                                <template x-if="activeStudent.profile_photo">
                                    <div class="relative">
                                        <img :src="activeStudent.profile_photo" 
                                             x-on:error="$event.target.src = 'https://images.unsplash.com/photo-1534528741775-53994a69daeb?auto=format&fit=crop&w=400&q=80'"
                                             class="w-full h-28 object-cover rounded-lg group-hover:scale-105 transition-all">
                                        <div class="absolute inset-0 bg-slate-950/40 opacity-0 group-hover:opacity-100 transition-opacity flex items-center justify-center text-white text-xs font-bold rounded-lg">
                                            <i class="fa-solid fa-magnifying-glass-plus mr-1"></i> Zoom
                                        </div>
                                    </div>
                                </template>
                                <template x-if="!activeStudent.profile_photo">
                                    <div class="h-28 flex flex-col items-center justify-center text-slate-400 text-xs">
                                        <i class="fa-solid fa-user-gear text-2xl mb-1"></i>
                                        <span>Not Uploaded</span>
                                    </div>
                                </template>
                            </div>
                        </div>

                        <div>
                            <label class="block text-[11px] font-bold text-slate-600 dark:text-slate-400 uppercase mb-1">Aadhaar Front Image</label>
                            <div class="bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-xl p-1 text-center relative group cursor-pointer overflow-hidden"
                                 @click="activeStudent.aadhaar_front && $dispatch('open-lightbox', { src: activeStudent.aadhaar_front, title: 'Aadhaar Front - ' + activeStudent.student_name })">
                                <template x-if="activeStudent.aadhaar_front">
                                    <div class="relative">
                                        <img :src="activeStudent.aadhaar_front" 
                                             x-on:error="$event.target.src = 'https://images.unsplash.com/photo-1589829545856-d10d557cf95f?auto=format&fit=crop&w=400&q=80'"
                                             class="w-full h-28 object-cover rounded-lg group-hover:scale-105 transition-all">
                                        <div class="absolute inset-0 bg-slate-950/40 opacity-0 group-hover:opacity-100 transition-opacity flex items-center justify-center text-white text-xs font-bold rounded-lg">
                                            <i class="fa-solid fa-magnifying-glass-plus mr-1"></i> Zoom
                                        </div>
                                    </div>
                                </template>
                                <template x-if="!activeStudent.aadhaar_front">
                                    <div class="h-28 flex flex-col items-center justify-center text-slate-400 text-xs">
                                        <i class="fa-solid fa-id-card text-2xl mb-1"></i>
                                        <span>Not Uploaded</span>
                                    </div>
                                </template>
                            </div>
                        </div>

                        <div>
                            <label class="block text-[11px] font-bold text-slate-600 dark:text-slate-400 uppercase mb-1">Aadhaar Back Image</label>
                            <div class="bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-xl p-1 text-center relative group cursor-pointer overflow-hidden"
                                 @click="activeStudent.aadhaar_back && $dispatch('open-lightbox', { src: activeStudent.aadhaar_back, title: 'Aadhaar Back - ' + activeStudent.student_name })">
                                <template x-if="activeStudent.aadhaar_back">
                                    <div class="relative">
                                        <img :src="activeStudent.aadhaar_back" 
                                             x-on:error="$event.target.src = 'https://images.unsplash.com/photo-1589829545856-d10d557cf95f?auto=format&fit=crop&w=400&q=80'"
                                             class="w-full h-28 object-cover rounded-lg group-hover:scale-105 transition-all">
                                        <div class="absolute inset-0 bg-slate-950/40 opacity-0 group-hover:opacity-100 transition-opacity flex items-center justify-center text-white text-xs font-bold rounded-lg">
                                            <i class="fa-solid fa-magnifying-glass-plus mr-1"></i> Zoom
                                        </div>
                                    </div>
                                </template>
                                <template x-if="!activeStudent.aadhaar_back">
                                    <div class="h-28 flex flex-col items-center justify-center text-slate-400 text-xs">
                                        <i class="fa-solid fa-id-card text-2xl mb-1"></i>
                                        <span>Not Uploaded</span>
                                    </div>
                                </template>
                            </div>
                        </div>

                        <div>
                            <label class="block text-[11px] font-bold text-slate-600 dark:text-slate-400 uppercase mb-1" x-text="(activeStudent.secondary_id_label || 'PAN / Election Card / DL') + ' Attachment'"></label>
                            <div class="bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-xl p-1 text-center relative group cursor-pointer overflow-hidden"
                                 @click="activeStudent.pan_card && $dispatch('open-lightbox', { src: activeStudent.pan_card, title: (activeStudent.secondary_id_label || 'Secondary ID') + ' - ' + activeStudent.student_name })">
                                <template x-if="activeStudent.pan_card">
                                    <div class="relative">
                                        <img :src="activeStudent.pan_card" 
                                             x-on:error="$event.target.src = 'https://images.unsplash.com/photo-1589829545856-d10d557cf95f?auto=format&fit=crop&w=400&q=80'"
                                             class="w-full h-28 object-cover rounded-lg group-hover:scale-105 transition-all">
                                        <div class="absolute inset-0 bg-slate-950/40 opacity-0 group-hover:opacity-100 transition-opacity flex items-center justify-center text-white text-xs font-bold rounded-lg">
                                            <i class="fa-solid fa-magnifying-glass-plus mr-1"></i> Zoom
                                        </div>
                                    </div>
                                </template>
                                <template x-if="!activeStudent.pan_card">
                                    <div class="h-28 flex flex-col items-center justify-center text-slate-400 text-xs">
                                        <i class="fa-solid fa-credit-card text-2xl mb-1"></i>
                                        <span>Not Uploaded</span>
                                    </div>
                                </template>
                            </div>
                        </div>

                        <!-- Initial Move-in Meter Reading & Photo -->
                        <div class="col-span-2">
                            <div class="flex items-center justify-between mb-1">
                                <label class="block text-[11px] font-bold text-slate-600 dark:text-slate-400 uppercase flex items-center gap-1.5">
                                    <i class="fa-solid fa-bolt text-amber-500"></i> Move-in Sub-Meter Photo & Baseline Reading
                                </label>
                                <span class="text-xs font-bold text-blue-600 dark:text-blue-400 bg-blue-50 dark:bg-blue-900/40 px-2 py-0.5 rounded-lg"
                                      x-text="'Baseline Reading: ' + (activeStudent.initial_meter_reading || 0) + ' kWh'"></span>
                            </div>
                            <div class="bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-xl p-2 text-center relative group cursor-pointer overflow-hidden"
                                 @click="activeStudent.initial_meter_photo && $dispatch('open-lightbox', { src: activeStudent.initial_meter_photo, title: 'Move-in Sub-Meter Photo (' + (activeStudent.initial_meter_reading || 0) + ' kWh) - ' + activeStudent.student_name })">
                                <template x-if="activeStudent.initial_meter_photo">
                                    <div class="relative">
                                        <img :src="activeStudent.initial_meter_photo" 
                                             x-on:error="$event.target.src = 'https://images.unsplash.com/photo-1558494949-ef010cbdcc31?auto=format&fit=crop&w=600&q=80'"
                                             class="w-full h-32 object-contain rounded-lg group-hover:scale-105 transition-all">
                                        <div class="absolute inset-0 bg-slate-950/40 opacity-0 group-hover:opacity-100 transition-opacity flex items-center justify-center text-white text-xs font-bold rounded-lg">
                                            <i class="fa-solid fa-magnifying-glass-plus mr-1"></i> Zoom Meter Photo
                                        </div>
                                    </div>
                                </template>
                                <template x-if="!activeStudent.initial_meter_photo">
                                    <div class="h-24 flex flex-col items-center justify-center text-slate-400 text-xs">
                                        <i class="fa-solid fa-bolt text-2xl mb-1 text-slate-300"></i>
                                        <span>No Meter Photo Uploaded at Registration</span>
                                    </div>
                                </template>
                            </div>
                        </div>
                    </div>

                    <!-- Step 3 Payment Proof Section -->
                    <div class="pt-2">
                        <label class="block text-[11px] font-bold text-blue-600 dark:text-blue-400 uppercase mb-1">
                            <i class="fa-solid fa-receipt mr-1"></i> Step 3: Payment Verification (Rent & Security Deposit)
                        </label>

                        <template x-if="!activeStudent.is_bed_assigned">
                            <div class="p-4 bg-slate-100 dark:bg-slate-900/60 rounded-xl border border-slate-200 dark:border-slate-800 text-center text-xs space-y-1">
                                <i class="fa-solid fa-lock text-slate-400 text-lg"></i>
                                <div class="font-bold text-slate-700 dark:text-slate-300">Payment Audit Locked</div>
                                <p class="text-slate-500 dark:text-slate-400 text-[11px]">Rent and Deposit will be calculated automatically once Step 2 (Bed Allocation) is completed.</p>
                            </div>
                        </template>

                        <template x-if="activeStudent.is_bed_assigned">
                            <div class="bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-xl p-3 text-center relative group overflow-hidden">
                                <template x-if="activeStudent.payment_proof">
                                    <div class="cursor-pointer" @click="$dispatch('open-lightbox', { src: activeStudent.payment_proof, title: 'Payment Receipt - ' + activeStudent.student_name })">
                                        <img :src="activeStudent.payment_proof" class="w-full h-36 object-contain rounded-lg group-hover:scale-105 transition-all">
                                        <div class="mt-1 text-[11px] text-blue-600 dark:text-blue-400 font-bold"><i class="fa-solid fa-magnifying-glass-plus mr-1"></i> Click to Zoom Payment Proof</div>
                                        <template x-if="activeStudent.payment_utr">
                                            <div class="mt-0.5 text-[11px] font-mono text-slate-700 dark:text-slate-300">UTR: <span class="font-bold" x-text="activeStudent.payment_utr"></span></div>
                                        </template>
                                    </div>
                                </template>
                                <template x-if="!activeStudent.payment_proof">
                                    <div class="p-3 bg-amber-50/60 dark:bg-amber-900/30 rounded-lg border border-amber-100 dark:border-amber-900 text-center">
                                        <i class="fa-solid fa-clock text-amber-500 text-lg mb-1"></i>
                                        <div class="text-xs font-bold text-amber-800 dark:text-amber-200" x-text="activeStudent.payment_status === 'VERIFIED' ? 'Payment Verified & Confirmed' : (activeStudent.payment_utr ? 'Payment Submitted (UTR: ' + activeStudent.payment_utr + ')' : 'Payment Upload Pending from Resident App')"></div>
                                        <p class="text-[11px] text-amber-600 dark:text-amber-400 mt-0.5" x-text="activeStudent.payment_utr ? 'UTR Reference Attached' : 'Resident has been notified to submit rent & deposit payment proof in app.'"></p>
                                    </div>
                                </template>
                            </div>
                        </template>
                    </div>
                </div>
            </div>

            <!-- Footer Actions with Sequential Step Triggers -->
            <div x-show="activeStudent" class="p-4 bg-slate-50 dark:bg-slate-900 border-t border-slate-100 dark:border-slate-800 flex flex-wrap items-center justify-between gap-3">
                <template x-if="activeStudent.is_rejected">
                    <div class="w-full flex items-center justify-between gap-3">
                        <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-rose-100 dark:bg-rose-950/60 text-rose-700 dark:text-rose-300 text-xs font-bold">
                            <i class="fa-solid fa-ban"></i> This application has been rejected
                        </span>
                        <button type="button" @click="verifyModalOpen = false"
                                class="px-4 py-2 text-xs font-bold text-slate-700 dark:text-slate-200 bg-slate-200 dark:bg-slate-800 hover:bg-slate-300 dark:hover:bg-slate-700 rounded-xl transition-colors cursor-pointer">
                            Close
                        </button>
                    </div>
                </template>

                <template x-if="activeStudent.is_student_deleted && !activeStudent.is_rejected">
                    <div class="w-full flex flex-wrap items-center justify-between gap-3">
                        <button type="button" @click.stop="rejectBooking(activeStudent)" 
                                class="px-4 py-2 text-xs font-bold text-rose-600 dark:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-900/30 border border-rose-200 dark:border-rose-900 rounded-xl transition-colors cursor-pointer">
                            <i class="fa-solid fa-xmark mr-1"></i> Reject Application
                        </button>
                        <div class="flex flex-wrap items-center gap-2">
                            <button type="button" @click.stop="restoreDeletedStudent(activeStudent)"
                                    class="px-4 py-2 text-xs font-bold bg-amber-600 hover:bg-amber-700 text-white rounded-xl transition-colors shadow-xs cursor-pointer">
                                <i class="fa-solid fa-rotate-left mr-1"></i> Restore Resident Profile
                            </button>
                            <button type="button" @click="verifyModalOpen = false"
                                    class="px-4 py-2 text-xs font-bold text-slate-700 dark:text-slate-200 bg-slate-200 dark:bg-slate-800 hover:bg-slate-300 dark:hover:bg-slate-700 rounded-xl transition-colors cursor-pointer">
                                Close
                            </button>
                        </div>
                    </div>
                </template>

                <template x-if="!activeStudent.is_rejected && !activeStudent.is_student_deleted">
                    <div class="w-full flex flex-wrap items-center justify-between gap-3">
                        <button type="button" @click.stop="rejectBooking(activeStudent)" 
                                class="px-4 py-2 text-xs font-bold text-rose-600 dark:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-900/30 border border-rose-200 dark:border-rose-900 rounded-xl transition-colors cursor-pointer">
                            <i class="fa-solid fa-xmark mr-1"></i> Reject Application
                        </button>
                        
                        <div class="flex flex-wrap items-center gap-2">
                            <!-- Step 1 Trigger -->
                            <button type="button" @click.stop="approveKycOnly(activeStudent)" 
                                    :disabled="activeStudent.is_kyc_approved"
                                    :class="activeStudent.is_kyc_approved ? 'bg-emerald-50 text-emerald-700 border-emerald-200 cursor-default dark:bg-emerald-900/30 dark:text-emerald-400' : 'bg-blue-50 dark:bg-blue-900/30 text-blue-700 dark:text-blue-400 hover:bg-blue-100 border-blue-200 cursor-pointer shadow-xs'"
                                    class="px-4 py-2 text-xs font-bold border rounded-xl transition-all">
                                <i class="fa-solid" :class="activeStudent.is_kyc_approved ? 'fa-check text-emerald-600' : 'fa-user-check text-blue-600'"></i>
                                <span x-text="activeStudent.is_kyc_approved ? 'Step 1: KYC Approved ✓' : 'Step 1: Approve Profile KYC'"></span>
                            </button>

                            <!-- Step 2 Trigger -->
                            <button type="button" @click.stop="assignBedOnly(activeStudent, selectedBedId, editRent, editDeposit)" 
                                    :disabled="!activeStudent.is_kyc_approved || (!selectedBedId && !activeStudent.is_bed_assigned)"
                                    :class="(!activeStudent.is_kyc_approved) ? 'bg-slate-200 dark:bg-slate-800 text-slate-400 cursor-not-allowed border border-slate-300 dark:border-slate-700' : (activeStudent.is_bed_assigned ? 'bg-amber-50 dark:bg-amber-900/30 text-amber-800 dark:text-amber-300 border border-amber-200 cursor-pointer' : (selectedBedId ? 'bg-amber-500 hover:bg-amber-600 text-white cursor-pointer shadow-sm' : 'bg-slate-200 dark:bg-slate-800 text-slate-400 cursor-not-allowed'))"
                                    class="px-4 py-2 text-xs font-bold rounded-xl transition-all">
                                <i class="fa-solid" :class="(!activeStudent.is_kyc_approved) ? 'fa-lock' : 'fa-bed'"></i>
                                <span x-text="(!activeStudent.is_kyc_approved) ? 'Step 2: Locked (KYC First)' : (activeStudent.is_bed_assigned ? ('Step 2: Assigned (Room ' + activeStudent.room_number + ')') : 'Step 2: Assign Room & Bed')"></span>
                            </button>

                            <!-- Step 3 Trigger -->
                            <button type="button" @click.stop="approveBooking(activeStudent, selectedBedId)" 
                                    :disabled="!activeStudent.is_bed_assigned"
                                    :class="(!activeStudent.is_bed_assigned) ? 'bg-slate-200 dark:bg-slate-800 text-slate-400 cursor-not-allowed border border-slate-300 dark:border-slate-700' : 'bg-emerald-600 hover:bg-emerald-700 text-white shadow-md cursor-pointer'"
                                    class="px-5 py-2 text-xs font-bold rounded-xl transition-all">
                                <i class="fa-solid" :class="(!activeStudent.is_bed_assigned) ? 'fa-lock' : 'fa-key'"></i>
                                <span x-text="(!activeStudent.is_bed_assigned) ? 'Step 3: Locked (Assign Bed First)' : 'Step 3: Approve & Key Handover'"></span>
                            </button>
                        </div>
                    </div>
                </template>
            </div>
        </div>
    </div>

    <!-- Fullscreen Image Lightbox Zoom Modal -->
    <div x-show="lightboxOpen" 
         x-transition
         class="fixed inset-0 bg-slate-950/90 backdrop-blur-md z-[60] flex flex-col items-center justify-center p-4">
        <div class="w-full max-w-4xl flex justify-between items-center text-white mb-3">
            <h3 class="text-sm font-bold flex items-center gap-2">
                <i class="fa-solid fa-magnifying-glass-plus text-blue-400"></i> <span x-text="lightboxTitle"></span>
            </h3>
            <button @click="lightboxOpen = false" class="px-3.5 py-1.5 bg-slate-800 hover:bg-slate-700 rounded-xl text-xs font-bold transition-all border border-slate-700">
                <i class="fa-solid fa-xmark mr-1"></i> Close Lightbox (Esc)
            </button>
        </div>
        <div class="relative max-w-4xl max-h-[85vh] flex items-center justify-center overflow-auto rounded-2xl border border-slate-800 bg-slate-900/50 p-2">
            <img :src="lightboxSrc" 
                 x-on:error="$event.target.src = 'https://images.unsplash.com/photo-1589829545856-d10d557cf95f?auto=format&fit=crop&w=800&q=80'"
                 class="max-w-full max-h-[80vh] object-contain rounded-xl shadow-2xl transition-transform hover:scale-125 cursor-zoom-in">
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
    window.availableBedsData = @json($availableBeds);
    var queueData = @json($queue);

    var table = new Tabulator("#verifications-table", {
        data: queueData,
        layout: "fitColumns",
        pagination: "local",
        paginationSize: 10,
        paginationSizeSelector: [10, 20, 50, 100],
        paginationCounter: "rows",

        placeholder: "No Booking Verification Requests Pending",
        columns: [
            {title: "Booking ID", field: "id", minWidth: 150, formatter: function(cell){
                return "<code class='bg-slate-100 dark:bg-slate-800 text-slate-800 dark:text-slate-200 px-2 py-0.5 rounded text-xs font-mono border border-slate-200 dark:border-slate-700'>" + escHtml(cell.getValue()) + "</code>";
            }},
            {title: "Student Name", field: "student_name", minWidth: 160, formatter: function(cell){
                var row = cell.getRow().getData();
                var nameHtml = "<strong class='text-slate-900 dark:text-slate-100'>" + escHtml(cell.getValue()) + "</strong>";
                if (row.is_student_deleted) {
                    nameHtml += " <span class='inline-block ml-1 px-1.5 py-0.5 text-[10px] font-bold rounded bg-amber-100 text-amber-800 dark:bg-amber-900/50 dark:text-amber-300'>Archived</span>";
                } else if (row.is_student_exited) {
                    nameHtml += " <span class='inline-block ml-1 px-1.5 py-0.5 text-[10px] font-bold rounded bg-slate-200 text-slate-700 dark:bg-slate-700 dark:text-slate-200'>Left PG</span>";
                }
                return nameHtml;
            }},
            {title: "Phone", field: "phone", minWidth: 130},
            {title: "Requested Bed", field: "bed_code", minWidth: 160, formatter: function(cell){
                var room = cell.getRow().getData().room_number;
                var bed = cell.getValue();
                if (!room || room === "Pending" || room === "Unassigned") {
                    return "<span class='text-amber-600 font-semibold text-xs'><i class='fa-solid fa-bed mr-1'></i> Pending Assignment</span>";
                }
                return "Room " + escHtml(room) + " (" + escHtml(bed) + ")";
            }},
            {title: "Rent", field: "rent", minWidth: 140, formatter: function(cell){
                var val = cell.getValue();
                if (!val || val === "Pending Room Allocation" || val === "₹0") {
                    return "<span class='text-slate-400 italic text-xs'>Pending Allocation</span>";
                }
                return "<strong class='text-slate-900 dark:text-slate-100'>" + escHtml(val) + "</strong>";
            }},
            {title: "Deposit", field: "deposit", minWidth: 140, formatter: function(cell){
                var val = cell.getValue();
                if (!val || val === "Pending Room Allocation" || val === "₹0") {
                    return "<span class='text-slate-400 italic text-xs'>Pending Allocation</span>";
                }
                return "<strong class='text-slate-900 dark:text-slate-100'>" + escHtml(val) + "</strong>";
            }},
            {title: "Date", field: "date", minWidth: 120},
            {title: "Status", field: "status", minWidth: 180, formatter: function(cell){
                var val = cell.getValue();
                var row = cell.getRow().getData();
                if (row.is_rejected || val === "REJECTED" || val === "Rejected") {
                    return '<span class="bg-rose-100 text-rose-700 dark:bg-rose-900/40 dark:text-rose-300 text-xs font-bold px-2.5 py-1 rounded-full"><i class="fa-solid fa-circle-xmark"></i> Rejected</span>';
                } else if (row.is_student_deleted || val === "ARCHIVED") {
                    return '<span class="bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300 text-xs font-bold px-2.5 py-1 rounded-full"><i class="fa-solid fa-box-archive"></i> Archived / Deleted</span>';
                } else if (row.is_student_exited || val === "EXITED") {
                    return '<span class="bg-slate-200 text-slate-700 dark:bg-slate-700 dark:text-slate-200 text-xs font-bold px-2.5 py-1 rounded-full"><i class="fa-solid fa-right-from-bracket"></i> Left PG (Exited)</span>';
                } else if (row.is_payment_done || val === "Approved" || val === "APPROVED") {
                    return '<span class="bg-emerald-100 text-emerald-700 text-xs font-bold px-2.5 py-1 rounded-full"><i class="fa-solid fa-circle-check"></i> Complete & Active</span>';
                } else if (row.is_payment_submitted) {
                    return '<span class="bg-purple-100 text-purple-700 text-xs font-bold px-2.5 py-1 rounded-full"><i class="fa-solid fa-receipt"></i> Step 3: Payment Auditing</span>';
                } else if (row.is_bed_assigned || val === "BED_ALLOCATED") {
                    return '<span class="bg-amber-100 text-amber-800 text-xs font-bold px-2.5 py-1 rounded-full"><i class="fa-solid fa-bed"></i> Step 3: Bed Set • Pay Rent</span>';
                } else if (row.is_kyc_approved || val === "KYC_APPROVED") {
                    return '<span class="bg-blue-100 text-blue-700 text-xs font-bold px-2.5 py-1 rounded-full"><i class="fa-solid fa-user-check"></i> Step 2: KYC Done • Pick Bed</span>';
                }
                return '<span class="bg-slate-100 text-slate-700 text-xs font-bold px-2.5 py-1 rounded-full"><i class="fa-solid fa-clock"></i> Step 1: KYC Pending</span>';
            }},
            {title: "Actions", field: "id", minWidth: 130, formatter: function(cell){
                return '<button class="bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold px-4 py-1.5 rounded-lg shadow-xs flex items-center gap-1 audit-btn"><i class="fa-solid fa-clipboard-check"></i> Audit</button>';
            }, cellClick: function(e, cell){
                var data = cell.getRow().getData();
                window.dispatchEvent(new CustomEvent('open-verify-modal', { detail: data }));
            }},
        ]
    });

    function applyVerificationFilters() {
        var searchVal = (document.getElementById("verify-search").value || "").toLowerCase().trim();
        var statusVal = document.getElementById("verify-status-filter").value;

        table.setFilter(function(data) {
            if (searchVal) {
                var hay = ((data.student_name || "") + " " + (data.room_number || "") + " " + (data.phone || "") + " " + (data.id || "")).toLowerCase();
                if (!hay.includes(searchVal)) return false;
            }
            if (statusVal === "REJECTED") {
                return !!(data.is_rejected || data.status === "REJECTED");
            } else if (statusVal === "ARCHIVED") {
                return !data.is_rejected && !!(data.is_student_deleted || data.status === "ARCHIVED");
            } else if (statusVal === "EXITED") {
                return !data.is_rejected && !data.is_student_deleted && !!(data.is_student_exited || data.status === "EXITED");
            } else if (statusVal === "APPROVED") {
                return !data.is_rejected && !data.is_student_deleted && !data.is_student_exited && !!(data.is_payment_done || data.status === "APPROVED" || data.status === "Approved");
            } else if (statusVal === "PENDING") {
                return !data.is_rejected && !data.is_student_deleted && !data.is_student_exited && !(data.is_payment_done || data.status === "APPROVED" || data.status === "Approved");
            }
            return true;
        });
    }

    document.getElementById("verify-search").addEventListener("input", applyVerificationFilters);
    document.getElementById("verify-status-filter").addEventListener("change", applyVerificationFilters);

    async function parseVerificationResponse(res) {
        if (res.status === 419) {
            throw new Error("Your session expired. Please refresh the page and try again.");
        }
        var text = await res.text();
        var data = null;
        try {
            data = text ? JSON.parse(text) : null;
        } catch (e) {
            data = null;
        }
        if (!res.ok) {
            throw new Error((data && data.message) ? data.message : ("Request failed with status " + res.status));
        }
        return data || {};
    }

    document.getElementById("export-verifications-csv").addEventListener("click", function(){
        safeCsvDownload(table, "verification_queue.csv");
    });

    function approveKycOnly(student) {
        Swal.fire({
            title: 'Approve Student KYC Profile?',
            text: "This will verify the student's personal info & documents. Room can be assigned next.",
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#2563EB',
            confirmButtonText: 'Yes, Approve KYC Profile'
        }).then((result) => {
            if (result.isConfirmed) {
                var targetId = student.db_id || student.id;
                fetch(appUrl("sub-admin/verifications/" + targetId + "/approve-kyc"), {
                    method: "POST",
                    headers: {
                        "X-CSRF-TOKEN": "{{ csrf_token() }}",
                        "Content-Type": "application/json",
                        "Accept": "application/json"
                    }
                })
                .then(res => res.json())
                .then(data => {
                    if (data.status === "success") {
                        toastr.success(data.message);
                        window.dispatchEvent(new CustomEvent('close-verify-modal'));
                        setTimeout(() => window.location.reload(), 1000);
                    } else {
                        toastr.error(data.message || "Failed to approve KYC profile.");
                    }
                })
                .catch(err => {
                    toastr.error("Failed to approve KYC profile.");
                });
            }
        });
    }

    function assignBedOnly(student, selectedBedId, customRent, customDeposit) {
        if (!selectedBedId) {
            toastr.warning("Please select a Room & Bed from the dropdown.");
            return;
        }
        Swal.fire({
            title: 'Assign Selected Room & Bed?',
            text: "This will allocate the selected bed and send payment notice to the resident app.",
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#D97706',
            confirmButtonText: 'Yes, Assign Bed'
        }).then((result) => {
            if (result.isConfirmed) {
                var targetId = student.db_id || student.id;
                var payload = { bed_id: selectedBedId };
                if (customRent !== undefined && customRent !== null && customRent !== '') {
                    payload.monthly_rent = parseFloat(customRent);
                }
                if (customDeposit !== undefined && customDeposit !== null && customDeposit !== '') {
                    payload.security_deposit = parseFloat(customDeposit);
                }
                fetch(appUrl("sub-admin/verifications/" + targetId + "/assign-bed"), {
                    method: "POST",
                    headers: {
                        "X-CSRF-TOKEN": "{{ csrf_token() }}",
                        "Content-Type": "application/json",
                        "Accept": "application/json"
                    },
                    body: JSON.stringify(payload)
                })
                .then(res => res.json())
                .then(data => {
                    if (data.status === "success") {
                        toastr.success(data.message);
                        window.dispatchEvent(new CustomEvent('close-verify-modal'));
                        setTimeout(() => window.location.reload(), 1000);
                    } else {
                        toastr.error(data.message || "Failed to assign bed.");
                    }
                })
                .catch(err => {
                    toastr.error("Failed to assign bed.");
                });
            }
        });
    }

    function saveVerificationAmounts(student, rent, deposit) {
        if (rent === undefined || rent === null || rent === '' || isNaN(rent) || rent < 0) {
            toastr.warning("Please enter a valid monthly rent amount.");
            window.dispatchEvent(new CustomEvent('amounts-updated'));
            return;
        }
        if (deposit === undefined || deposit === null || deposit === '' || isNaN(deposit) || deposit < 0) {
            toastr.warning("Please enter a valid security deposit amount.");
            window.dispatchEvent(new CustomEvent('amounts-updated'));
            return;
        }

        var targetId = student.db_id || student.id;
        var postData = {
            monthly_rent: parseFloat(rent),
            security_deposit: parseFloat(deposit)
        };

        fetch(appUrl("sub-admin/verifications/" + targetId + "/update-amounts"), {
            method: "POST",
            headers: {
                "X-CSRF-TOKEN": "{{ csrf_token() }}",
                "Content-Type": "application/json",
                "Accept": "application/json"
            },
            body: JSON.stringify(postData)
        })
        .then(res => res.json())
        .then(data => {
            window.dispatchEvent(new CustomEvent('amounts-updated'));
            if (data.status === "success") {
                toastr.success(data.message);
                // Live update modal object
                student.rent = data.formatted_rent;
                student.deposit = data.formatted_deposit;
                student.numeric_rent = data.monthly_rent;
                student.numeric_deposit = data.security_deposit;
                // Live update Tabulator row
                if (typeof table !== "undefined") {
                    table.updateData([{
                        id: student.id,
                        rent: data.formatted_rent,
                        deposit: data.formatted_deposit,
                        numeric_rent: data.monthly_rent,
                        numeric_deposit: data.security_deposit
                    }]);
                }
            } else {
                toastr.error(data.message || "Failed to update rent and deposit.");
            }
        })
        .catch(err => {
            window.dispatchEvent(new CustomEvent('amounts-updated'));
            toastr.error("Failed to update amounts.");
        });
    }

    function approveBooking(student, selectedBedId) {
        Swal.fire({
            title: 'Approve Payment & Hand Over Key?',
            text: "This will confirm full resident onboarding and key handover.",
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#16A34A',
            confirmButtonText: 'Yes, Complete Key Handover'
        }).then((result) => {
            if (result.isConfirmed) {
                var targetId = student.db_id || student.id;
                fetch(appUrl("sub-admin/verifications/" + targetId + "/approve"), {
                    method: "POST",
                    headers: {
                        "X-CSRF-TOKEN": "{{ csrf_token() }}",
                        "Content-Type": "application/json",
                        "Accept": "application/json"
                    },
                    body: JSON.stringify({ 
                        bed_id: selectedBedId || null
                    })
                })
                .then(res => res.json())
                .then(data => {
                    if (data.status === "success") {
                        toastr.success(data.message);
                        window.dispatchEvent(new CustomEvent('close-verify-modal'));
                        setTimeout(() => window.location.reload(), 1000);
                    } else {
                        toastr.error(data.message || "Failed to approve verification.");
                    }
                })
                .catch(err => {
                    toastr.error("Failed to approve verification.");
                });
            }
        });
    }

    function rejectBooking(student) {
        var targetId = student ? (student.db_id || student.id) : null;
        if (!targetId) {
            toastr.error("Unable to identify this application record. Please refresh and try again.");
            return;
        }

        Swal.fire({
            title: 'Reject Application?',
            text: 'Rejecting ' + (student.student_name || 'this applicant') + ' will cancel their onboarding and release any assigned bed back to Available.',
            input: 'textarea',
            inputLabel: 'Rejection Reason (Optional)',
            inputPlaceholder: 'e.g., Invalid KYC documents, duplicate entry, or cancelled booking...',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#DC2626',
            confirmButtonText: 'Yes, Reject Application',
            cancelButtonText: 'Cancel'
        }).then((result) => {
            if (result.isConfirmed) {
                fetch(appUrl("sub-admin/verifications/" + encodeURIComponent(targetId) + "/reject"), {
                    method: "POST",
                    headers: {
                        "X-CSRF-TOKEN": "{{ csrf_token() }}",
                        "Content-Type": "application/json",
                        "Accept": "application/json"
                    },
                    body: JSON.stringify({
                        rejection_reason: (result.value || '').trim()
                    })
                })
                .then(parseVerificationResponse)
                .then(data => {
                    if (data.status === "success") {
                        toastr.success(data.message || "Application rejected.");
                        window.dispatchEvent(new CustomEvent('close-verify-modal'));
                        setTimeout(() => window.location.reload(), 900);
                    } else {
                        toastr.error(data.message || "Failed to reject application.");
                    }
                })
                .catch(err => {
                    toastr.error(err.message || "Failed to reject application.");
                });
            }
        });
    }

    function restoreDeletedStudent(student) {
        var targetId = student ? (student.db_id || student.id) : null;
        if (!targetId) {
            toastr.error("Unable to identify this application record. Please refresh and try again.");
            return;
        }

        Swal.fire({
            title: 'Restore Resident Profile?',
            text: 'Restoring ' + (student.student_name || 'this resident') + ' will make their profile and login active again with all existing KYC and payment records intact.',
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#D97706',
            confirmButtonText: 'Yes, Restore Profile',
            cancelButtonText: 'Cancel'
        }).then((result) => {
            if (result.isConfirmed) {
                fetch(appUrl("sub-admin/verifications/" + encodeURIComponent(targetId) + "/restore"), {
                    method: "POST",
                    headers: {
                        "X-CSRF-TOKEN": "{{ csrf_token() }}",
                        "Content-Type": "application/json",
                        "Accept": "application/json"
                    }
                })
                .then(parseVerificationResponse)
                .then(data => {
                    if (data.status === "success") {
                        toastr.success(data.message || "Resident profile restored.");
                        window.dispatchEvent(new CustomEvent('close-verify-modal'));
                        setTimeout(() => window.location.reload(), 900);
                    } else {
                        toastr.error(data.message || "Failed to restore resident profile.");
                    }
                })
                .catch(err => {
                    toastr.error(err.message || "Failed to restore resident profile.");
                });
            }
        });
    }
</script>
@endsection
