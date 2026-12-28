@extends($layout)

@section('title', 'Terms & Conditions - Rudra Group PG')
@section('page_title', 'Terms & Conditions (English / Hindi / Gujarati)')

@section('content')
<div x-data="{ activeTab: 'en' }" class="max-w-5xl mx-auto">
    @if(session('success'))
        <div class="mb-5 p-4 rounded-xl bg-emerald-50 dark:bg-emerald-950/60 border border-emerald-200 dark:border-emerald-800 text-emerald-700 dark:text-emerald-300 text-sm font-semibold flex items-center gap-2">
            <i class="fa-solid fa-circle-check"></i> {{ session('success') }}
        </div>
    @endif

    @if($errors->any())
        <div class="mb-5 p-4 rounded-xl bg-rose-50 dark:bg-rose-950/60 border border-rose-200 dark:border-rose-800 text-rose-700 dark:text-rose-300 text-sm font-semibold">
            {{ $errors->first() }}
        </div>
    @endif

    <div class="bg-white dark:bg-slate-800 rounded-2xl shadow-sm border border-slate-200 dark:border-slate-700 overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-200 dark:border-slate-700 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h3 class="text-base font-bold text-slate-900 dark:text-slate-100">Manage PG Terms & Conditions</h3>
                <p class="text-xs text-slate-500 dark:text-slate-400">Edit the rules in English, Hindi, and Gujarati. Changes sync live to the Student App.</p>
            </div>
            <div class="flex items-center gap-2 bg-slate-100 dark:bg-slate-900 p-1 rounded-xl">
                <button type="button" @click="activeTab = 'en'"
                        :class="activeTab === 'en' ? 'bg-blue-600 text-white shadow-sm' : 'text-slate-600 dark:text-slate-300 hover:bg-slate-200/60 dark:hover:bg-slate-800'"
                        class="px-3.5 py-1.5 rounded-lg text-xs font-bold transition-all cursor-pointer">
                    English
                </button>
                <button type="button" @click="activeTab = 'hi'"
                        :class="activeTab === 'hi' ? 'bg-blue-600 text-white shadow-sm' : 'text-slate-600 dark:text-slate-300 hover:bg-slate-200/60 dark:hover:bg-slate-800'"
                        class="px-3.5 py-1.5 rounded-lg text-xs font-bold transition-all cursor-pointer">
                    हिंदी (Hindi)
                </button>
                <button type="button" @click="activeTab = 'gu'"
                        :class="activeTab === 'gu' ? 'bg-blue-600 text-white shadow-sm' : 'text-slate-600 dark:text-slate-300 hover:bg-slate-200/60 dark:hover:bg-slate-800'"
                        class="px-3.5 py-1.5 rounded-lg text-xs font-bold transition-all cursor-pointer">
                    ગુજરાતી (Gujarati)
                </button>
            </div>
        </div>

        <form method="POST" action="{{ $updateRoute }}" class="p-6 space-y-5">
            @csrf

            <!-- English -->
            <div x-show="activeTab === 'en'" class="space-y-4">
                <div>
                    <label class="block text-xs font-bold text-slate-600 dark:text-slate-300 mb-1.5">English Title</label>
                    <input type="text" name="en_title" value="{{ old('en_title', $terms['en']->title ?? 'Terms and Conditions') }}" required
                           class="w-full px-3.5 py-2.5 text-sm rounded-xl border border-slate-200 dark:border-slate-600 bg-slate-50 dark:bg-slate-900 text-slate-800 dark:text-slate-100">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-600 dark:text-slate-300 mb-1.5">English Content</label>
                    <textarea name="en_content" rows="18" required
                              class="w-full px-3.5 py-2.5 text-sm rounded-xl border border-slate-200 dark:border-slate-600 bg-slate-50 dark:bg-slate-900 text-slate-800 dark:text-slate-100 font-mono leading-relaxed">{{ old('en_content', $terms['en']->content ?? '') }}</textarea>
                </div>
            </div>

            <!-- Hindi -->
            <div x-show="activeTab === 'hi'" style="display: none;" class="space-y-4">
                <div>
                    <label class="block text-xs font-bold text-slate-600 dark:text-slate-300 mb-1.5">Hindi Title (हिंदी शीर्षक)</label>
                    <input type="text" name="hi_title" value="{{ old('hi_title', $terms['hi']->title ?? 'पीजी के नियम एवं शर्तें') }}" required
                           class="w-full px-3.5 py-2.5 text-sm rounded-xl border border-slate-200 dark:border-slate-600 bg-slate-50 dark:bg-slate-900 text-slate-800 dark:text-slate-100">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-600 dark:text-slate-300 mb-1.5">Hindi Content (हिंदी नियम)</label>
                    <textarea name="hi_content" rows="18" required
                              class="w-full px-3.5 py-2.5 text-sm rounded-xl border border-slate-200 dark:border-slate-600 bg-slate-50 dark:bg-slate-900 text-slate-800 dark:text-slate-100 leading-relaxed">{{ old('hi_content', $terms['hi']->content ?? '') }}</textarea>
                </div>
            </div>

            <!-- Gujarati -->
            <div x-show="activeTab === 'gu'" style="display: none;" class="space-y-4">
                <div>
                    <label class="block text-xs font-bold text-slate-600 dark:text-slate-300 mb-1.5">Gujarati Title (ગુજરાતી શીર્ષક)</label>
                    <input type="text" name="gu_title" value="{{ old('gu_title', $terms['gu']->title ?? 'પીજીના નિયમો અને શરતો') }}" required
                           class="w-full px-3.5 py-2.5 text-sm rounded-xl border border-slate-200 dark:border-slate-600 bg-slate-50 dark:bg-slate-900 text-slate-800 dark:text-slate-100">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-600 dark:text-slate-300 mb-1.5">Gujarati Content (ગુજરાતી નિયમો)</label>
                    <textarea name="gu_content" rows="18" required
                              class="w-full px-3.5 py-2.5 text-sm rounded-xl border border-slate-200 dark:border-slate-600 bg-slate-50 dark:bg-slate-900 text-slate-800 dark:text-slate-100 leading-relaxed">{{ old('gu_content', $terms['gu']->content ?? '') }}</textarea>
                </div>
            </div>

            <div class="flex justify-end pt-3 border-t border-slate-100 dark:border-slate-700">
                <button type="submit" class="px-6 py-2.5 text-xs font-bold text-white bg-blue-600 hover:bg-blue-700 rounded-xl shadow-md shadow-blue-600/25 transition-all flex items-center gap-2 cursor-pointer">
                    <i class="fa-solid fa-floppy-disk"></i> Save All 3 Languages
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
