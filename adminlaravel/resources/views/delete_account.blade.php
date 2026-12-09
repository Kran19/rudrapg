<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Account &amp; Data Deletion Request - Rudra PG by Emperor Smart Solutions</title>
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('favicon.png') }}">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('apple-touch-icon.png') }}">
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; }
    </style>
</head>
<body class="bg-slate-50 text-slate-800 antialiased min-h-screen flex flex-col justify-between">
    <!-- Header -->
    <header class="bg-white border-b border-slate-200 sticky top-0 z-50 shadow-xs">
        <div class="max-w-4xl mx-auto px-6 py-4 flex items-center justify-between gap-4">
            <a href="{{ url('/') }}" class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-blue-600 flex items-center justify-center text-white shadow-md shadow-blue-500/20 font-extrabold text-lg">
                    R
                </div>
                <div>
                    <h1 class="text-base font-bold text-slate-900 leading-tight">Rudra PG</h1>
                    <p class="text-xs text-slate-500">Operated by Emperor Smart Solutions</p>
                </div>
            </a>
            <div class="flex items-center gap-2">
                <a href="{{ url('/privacy-policy') }}" class="text-xs font-semibold text-blue-600 hover:text-blue-700 bg-blue-50 px-3.5 py-2 rounded-xl transition-colors">
                    Privacy Policy &rarr;
                </a>
            </div>
        </div>
    </header>

    <!-- Main Content Container -->
    <main class="max-w-4xl mx-auto px-6 py-10 flex-1 w-full">
        <div class="bg-white p-8 md:p-12 rounded-3xl border border-slate-200 shadow-sm">
            <div class="border-b border-slate-100 pb-6 mb-8">
                <span class="text-[11px] font-extrabold text-rose-600 bg-rose-50 uppercase px-3 py-1 rounded-full tracking-wider">User Rights &amp; Data Control</span>
                <h2 class="text-3xl font-extrabold text-slate-900 mt-3">Account &amp; Data Deletion Request</h2>
                <p class="text-xs text-slate-500 mt-1">
                    App: <strong>Rudra PG</strong> (<code class="bg-slate-100 px-1.5 py-0.5 rounded">com.emperorsmartsolutions.rudrapg</code>) &bull; Developer: <strong>Emperor Smart Solutions</strong> &bull; Last Updated: November 22, 2026
                </p>
            </div>

            @if (session('deletion_success'))
                <div class="mb-8 p-5 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-900 text-sm flex items-start gap-3">
                    <i class="fa-solid fa-circle-check text-emerald-600 text-lg mt-0.5"></i>
                    <div>
                        <p class="font-bold">Deletion Request Submitted</p>
                        <p class="text-xs mt-1 leading-relaxed">{{ session('deletion_success') }}</p>
                    </div>
                </div>
            @endif

            @if ($errors->any())
                <div class="mb-8 p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-xs space-y-1">
                    @foreach ($errors->all() as $error)
                        <div class="flex items-center gap-2">
                            <i class="fa-solid fa-circle-exclamation"></i>
                            <span>{{ $error }}</span>
                        </div>
                    @endforeach
                </div>
            @endif

            <div class="space-y-8 text-sm leading-relaxed text-slate-600">
                <!-- Overview -->
                <section>
                    <p>
                        <strong>Emperor Smart Solutions</strong> and <strong>Rudra Group PG</strong> provide past, current, and prospective residents full control to request permanent deletion of their <strong>Rudra PG</strong> app account and associated personal data directly inside the app or online using the form below.
                    </p>
                </section>

                <!-- Interactive Web Deletion Form -->
                <section class="bg-slate-50 border border-slate-200 rounded-2xl p-6">
                    <h3 class="text-base font-bold text-slate-900 mb-1 flex items-center gap-2">
                        <i class="fa-solid fa-paper-plane text-rose-600"></i> Submit Online Account Deletion Request
                    </h3>
                    <p class="text-xs text-slate-500 mb-5">
                        If you no longer have the Rudra PG app installed, submit your details below to initiate verified account and data deletion.
                    </p>
                    <form method="POST" action="{{ route('delete_account.submit') }}" class="space-y-4">
                        @csrf
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label for="full_name" class="block text-xs font-bold text-slate-700 mb-1">Full Name *</label>
                                <input type="text" id="full_name" name="full_name" value="{{ old('full_name') }}" required
                                       placeholder="Enter your registered full name"
                                       class="w-full px-3.5 py-2.5 bg-white border border-slate-300 rounded-xl text-sm text-slate-900 focus:outline-none focus:ring-2 focus:ring-blue-500">
                            </div>
                            <div>
                                <label for="phone" class="block text-xs font-bold text-slate-700 mb-1">Registered Mobile Number *</label>
                                <input type="tel" id="phone" name="phone" value="{{ old('phone') }}" required
                                       placeholder="10-digit mobile number"
                                       class="w-full px-3.5 py-2.5 bg-white border border-slate-300 rounded-xl text-sm text-slate-900 focus:outline-none focus:ring-2 focus:ring-blue-500">
                            </div>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label for="email" class="block text-xs font-bold text-slate-700 mb-1">Email Address (Optional)</label>
                                <input type="email" id="email" name="email" value="{{ old('email') }}"
                                       placeholder="name@example.com"
                                       class="w-full px-3.5 py-2.5 bg-white border border-slate-300 rounded-xl text-sm text-slate-900 focus:outline-none focus:ring-2 focus:ring-blue-500">
                            </div>
                            <div>
                                <label for="branch_name" class="block text-xs font-bold text-slate-700 mb-1">PG Branch (Optional)</label>
                                <input type="text" id="branch_name" name="branch_name" value="{{ old('branch_name') }}"
                                       placeholder="e.g. Naroda, Odhav, Vastral"
                                       class="w-full px-3.5 py-2.5 bg-white border border-slate-300 rounded-xl text-sm text-slate-900 focus:outline-none focus:ring-2 focus:ring-blue-500">
                            </div>
                        </div>
                        <div>
                            <label for="reason" class="block text-xs font-bold text-slate-700 mb-1">Additional Notes / Reason (Optional)</label>
                            <textarea id="reason" name="reason" rows="2"
                                      placeholder="e.g. Vacated PG / No longer using the app"
                                      class="w-full px-3.5 py-2.5 bg-white border border-slate-300 rounded-xl text-sm text-slate-900 focus:outline-none focus:ring-2 focus:ring-blue-500">{{ old('reason') }}</textarea>
                        </div>
                        <button type="submit"
                                class="inline-flex items-center justify-center gap-2 px-5 py-2.5 bg-rose-600 hover:bg-rose-700 text-white font-bold text-xs rounded-xl shadow-sm transition-colors">
                            <i class="fa-solid fa-trash-can"></i> Request Permanent Account &amp; Data Deletion
                        </button>
                    </form>
                </section>

                <!-- Alternative Deletion Methods -->
                <section class="bg-slate-50 border border-slate-200 rounded-2xl p-6">
                    <h3 class="text-base font-bold text-slate-900 mb-4 flex items-center gap-2">
                        <i class="fa-solid fa-circle-question text-blue-600"></i> Other Ways to Request Account Deletion
                    </h3>

                    <div class="space-y-4">
                        <div class="flex items-start gap-3">
                            <div class="w-7 h-7 rounded-full bg-blue-600 text-white font-bold flex items-center justify-center text-xs flex-shrink-0 mt-0.5">1</div>
                            <div>
                                <h4 class="font-bold text-slate-900">Directly Inside the Rudra PG Mobile App (Instant)</h4>
                                <p class="text-xs text-slate-600 mt-0.5">
                                    Open the <strong>Rudra PG</strong> resident app &rarr; Go to <strong>Profile &rarr; App Settings &amp; Policy</strong> &rarr; Select <strong>Delete Resident Account</strong> &rarr; Confirm. Active login sessions and API tokens are revoked immediately.
                                </p>
                            </div>
                        </div>

                        <div class="flex items-start gap-3">
                            <div class="w-7 h-7 rounded-full bg-blue-600 text-white font-bold flex items-center justify-center text-xs flex-shrink-0 mt-0.5">2</div>
                            <div>
                                <h4 class="font-bold text-slate-900">Via Email to Emperor Smart Solutions</h4>
                                <p class="text-xs text-slate-600 mt-0.5">
                                    Send an email with your Full Name, Registered Mobile Number, and Branch Name to:
                                </p>
                                <div class="mt-2 inline-block bg-white border border-slate-200 rounded-xl px-4 py-2 font-mono text-xs text-blue-700 font-semibold">
                                    <a href="mailto:emperorsmartsolutions@gmail.com?subject=Rudra%20PG%20Account%20Deletion%20Request">emperorsmartsolutions@gmail.com</a>
                                </div>
                            </div>
                        </div>
                    </div>
                </section>

                <!-- What Data is Deleted vs Retained -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <!-- Deleted -->
                    <div class="bg-rose-50/60 border border-rose-200 rounded-2xl p-5">
                        <h4 class="font-bold text-rose-950 flex items-center gap-2 mb-2">
                            <i class="fa-solid fa-trash-can text-rose-600"></i> Data Permanently Deleted
                        </h4>
                        <ul class="text-xs space-y-2 text-rose-900 list-disc list-inside">
                            <li><strong>Account &amp; Login Credentials:</strong> Registered mobile login, hashed password, and all Sanctum API session tokens.</li>
                            <li><strong>Identity &amp; KYC Files:</strong> Uploaded Aadhaar card images, secondary ID (PAN / Election Card / Driving License) images, and profile photo.</li>
                            <li><strong>Personal Profile Details:</strong> Permanent address, emergency contact numbers, and parent/guardian details.</li>
                            <li><strong>App Support Tickets:</strong> Maintenance tickets, descriptions, and resolution remarks.</li>
                        </ul>
                    </div>

                    <!-- Retained -->
                    <div class="bg-amber-50/60 border border-amber-200 rounded-2xl p-5">
                        <h4 class="font-bold text-amber-950 flex items-center gap-2 mb-2">
                            <i class="fa-solid fa-shield text-amber-600"></i> Data Retained for Legal Compliance
                        </h4>
                        <ul class="text-xs space-y-2 text-amber-900 list-disc list-inside">
                            <li><strong>Financial &amp; Tax Records:</strong> Completed rent receipts, security deposit refund settlements, and utility invoices retained strictly for Indian accounting/tax audit compliance (up to 7 years where legally required).</li>
                            <li><strong>Statutory Tenant Registers:</strong> Mandatory police verification entry logs previously submitted to local authorities under Indian law.</li>
                        </ul>
                    </div>
                </div>

                <!-- Processing Timeframe -->
                <section>
                    <h3 class="text-base font-bold text-slate-900 mb-2 flex items-center gap-2">
                        <i class="fa-solid fa-clock text-blue-600"></i> Processing Timeframe
                    </h3>
                    <p class="text-xs text-slate-600">
                        In-app deletions revoke all active sessions immediately. Web and email deletion requests are verified and permanently completed within <strong>7 business days</strong>.
                    </p>
                </section>

                <!-- Support Details -->
                <section class="border-t border-slate-100 pt-6">
                    <h3 class="text-base font-bold text-slate-900 mb-2 flex items-center gap-2">
                        <i class="fa-solid fa-headset text-blue-600"></i> Data Protection Contact
                    </h3>
                    <div class="mt-2 p-4 bg-slate-100 rounded-xl text-xs space-y-1">
                        <p><strong>Emperor Smart Solutions</strong> &mdash; Rudra PG Administration &amp; Compliance</p>
                        <p>Email: <a href="mailto:emperorsmartsolutions@gmail.com" class="text-blue-600 font-semibold">emperorsmartsolutions@gmail.com</a></p>
                        <p>Location: Ahmedabad, Gujarat, India</p>
                    </div>
                </section>
            </div>
        </div>
    </main>

    <!-- Footer -->
    <footer class="bg-white border-t border-slate-200 py-6 text-center text-xs text-slate-500">
        <div class="max-w-4xl mx-auto px-6 flex flex-col sm:flex-row items-center justify-between gap-2">
            <p>&copy; {{ date('Y') }} Emperor Smart Solutions &bull; Rudra Group PG. All rights reserved.</p>
            <div class="flex items-center gap-4">
                <a href="{{ url('/privacy-policy') }}" class="hover:text-blue-600 underline font-medium">Privacy Policy</a>
                <a href="{{ url('/terms') }}" class="hover:text-blue-600 underline font-medium">Terms of Stay</a>
                <a href="{{ url('/delete-account') }}" class="hover:text-rose-600 underline font-medium">Delete Account</a>
            </div>
        </div>
    </footer>
</body>
</html>
