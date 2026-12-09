<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Privacy Policy - Rudra PG by Emperor Smart Solutions</title>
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
                <a href="{{ url('/delete-account') }}" class="text-xs font-semibold text-rose-600 hover:text-rose-700 bg-rose-50 px-3 py-2 rounded-xl transition-colors">
                    Delete Account
                </a>
                <a href="{{ url('/login') }}" class="text-xs font-semibold text-blue-600 hover:text-blue-700 bg-blue-50 px-3.5 py-2 rounded-xl transition-colors">
                    Admin Portal &rarr;
                </a>
            </div>
        </div>
    </header>

    <!-- Main Content Container -->
    <main class="max-w-4xl mx-auto px-6 py-10 flex-1 w-full">
        <div class="bg-white p-8 md:p-12 rounded-3xl border border-slate-200 shadow-sm">
            <div class="border-b border-slate-100 pb-6 mb-8">
                <span class="text-[11px] font-extrabold text-blue-600 bg-blue-50 uppercase px-3 py-1 rounded-full tracking-wider">Google Play &amp; Legal Compliance</span>
                <h2 class="text-3xl font-extrabold text-slate-900 mt-3">Privacy Policy</h2>
                <p class="text-xs text-slate-500 mt-1">
                    App: <strong>Rudra PG</strong> (<code class="bg-slate-100 px-1.5 py-0.5 rounded">com.emperorsmartsolutions.rudrapg</code>) &bull; Developer: <strong>Emperor Smart Solutions</strong> &bull; Effective Date: January 1, 2026 &bull; Last Updated: November 22, 2026
                </p>
            </div>

            <div class="space-y-8 text-sm leading-relaxed text-slate-600">
                <!-- Section 1 -->
                <section>
                    <h3 class="text-base font-bold text-slate-900 mb-2 flex items-center gap-2">
                        <i class="fa-solid fa-shield-halved text-blue-600"></i> 1. Introduction &amp; Developer Identity
                    </h3>
                    <p>
                        This Privacy Policy explains how <strong>Emperor Smart Solutions</strong> (India), the developer and operator of the <strong>Rudra PG</strong> mobile application (<code class="text-xs bg-slate-100 px-1 rounded">com.emperorsmartsolutions.rudrapg</code>) and web portal (<a href="https://rudrapg.emperorsmartsolutions.com" class="text-blue-600 underline">https://rudrapg.emperorsmartsolutions.com</a>), collects, uses, stores, and protects personal information on behalf of <strong>Rudra Group PG</strong> paying guest accommodations and student hostels in India.
                    </p>
                </section>

                <!-- Section 2 -->
                <section>
                    <h3 class="text-base font-bold text-slate-900 mb-2 flex items-center gap-2">
                        <i class="fa-solid fa-id-card text-blue-600"></i> 2. Information We Collect
                    </h3>
                    <p class="mb-3">When residents register for accommodation or use the Rudra PG application, we collect only the data strictly required for hostel stay operations and Indian statutory tenant verification:</p>
                    <ul class="list-disc list-inside space-y-1.5 pl-2 text-slate-700">
                        <li><strong>Personal Identification:</strong> Full legal name, mobile phone number, email address, passport-style profile photograph, and permanent residential address.</li>
                        <li><strong>Government Identity &amp; KYC Documents:</strong> Aadhaar number, secondary government ID number (PAN, Election Card, or Driving License — optional), and identity document images uploaded voluntarily during resident onboarding for mandatory PG verification and local police tenant register compliance.</li>
                        <li><strong>Emergency Guardian Details:</strong> Parent or guardian full name and phone number for emergency contact.</li>
                        <li><strong>Stay &amp; Room Allocation Data:</strong> Assigned PG branch, room number, bed code, joining date, monthly rent, and security deposit ledger.</li>
                        <li><strong>Electricity Sub-Meter Records:</strong> Monthly sub-meter readings (kWh) and meter photographs submitted for transparent utility billing.</li>
                        <li><strong>Payment Proof Records:</strong> UPI UTR transaction reference numbers, payment receipts, and screenshots uploaded to verify offline/UPI rent or deposit transfers.</li>
                        <li><strong>Support &amp; Maintenance Tickets:</strong> Issue category (plumbing, electrical, Wi-Fi, cleaning), description, and resolution status.</li>
                    </ul>
                </section>

                <!-- Section 3: Device Permissions -->
                <section class="bg-blue-50/60 border border-blue-200 rounded-2xl p-5">
                    <h3 class="text-base font-bold text-slate-900 mb-2 flex items-center gap-2">
                        <i class="fa-solid fa-camera text-blue-600"></i> 3. Device Permissions &amp; Camera Usage Disclosure
                    </h3>
                    <p class="mb-2 text-slate-700">
                        The Rudra PG app requests only minimal permissions required for core resident features:
                    </p>
                    <ul class="list-disc list-inside space-y-1.5 pl-2 text-slate-700">
                        <li><strong>Camera (<code class="text-xs bg-white px-1 rounded">android.permission.CAMERA</code>):</strong> Used strictly in the foreground when you scan an official Rudra PG branch reception QR standee to start registration, capture a photo of your room's electricity sub-meter, or photograph identity/payment proof documents. The app never records video/audio in the background and never accesses the camera without your active tap or on-screen QR viewfinder.</li>
                        <li><strong>Internet &amp; Network State:</strong> Used to securely synchronize your resident profile, rent ledger, electricity readings, notices, and support tickets with our HTTPS API server.</li>
                    </ul>
                </section>

                <!-- Section 4 -->
                <section>
                    <h3 class="text-base font-bold text-slate-900 mb-2 flex items-center gap-2">
                        <i class="fa-solid fa-gear text-blue-600"></i> 4. How We Use Your Information
                    </h3>
                    <ul class="list-disc list-inside space-y-1.5 pl-2 text-slate-700">
                        <li>Verifying branch onboarding via reception QR codes and managing resident admission.</li>
                        <li>Completing KYC audits, room and bed allocation, and statutory tenant register compliance.</li>
                        <li>Maintaining transparent monthly rent ledgers, security deposit records, and pro-rata electricity bills.</li>
                        <li>Responding to resident maintenance requests, password assistance requests, and branch notices.</li>
                        <li>Contacting nominated parents or guardians strictly in emergencies.</li>
                    </ul>
                </section>

                <!-- Section 5 -->
                <section>
                    <h3 class="text-base font-bold text-slate-900 mb-2 flex items-center gap-2">
                        <i class="fa-solid fa-lock text-blue-600"></i> 5. Data Security &amp; Encryption
                    </h3>
                    <p>
                        All network traffic between the Rudra PG mobile/web application and our servers is encrypted in transit using <strong>HTTPS / TLS</strong>. Passwords are stored using strong one-way cryptographic hashing (bcrypt), and API sessions are authenticated via revocable Bearer tokens (Laravel Sanctum). Uploaded KYC identity documents and payment proofs are stored in access-controlled private server storage and served exclusively to authenticated residents (own documents) or authorized branch administrators via role-based access control (RBAC).
                    </p>
                </section>

                <!-- Section 6 -->
                <section>
                    <h3 class="text-base font-bold text-slate-900 mb-2 flex items-center gap-2">
                        <i class="fa-solid fa-handshake-slash text-blue-600"></i> 6. Third-Party Sharing &amp; Advertising
                    </h3>
                    <p>
                        Rudra PG contains <strong>no third-party advertising SDKs</strong> and we <strong>never sell, rent, or trade</strong> resident personal data to marketers, analytics brokers, or third parties. Information is disclosed solely to authorized Rudra Group PG branch administrators managing your stay, or to Indian law enforcement / municipal authorities when strictly required by applicable law.
                    </p>
                </section>

                <!-- Section 7 -->
                <section>
                    <h3 class="text-base font-bold text-slate-900 mb-2 flex items-center gap-2">
                        <i class="fa-solid fa-children text-blue-600"></i> 7. Audience &amp; Children's Privacy
                    </h3>
                    <p>
                        Rudra PG is intended for adult college students and working professionals (18 years and older) residing in paying guest accommodations. We do not knowingly collect personal data from children under 13 years of age.
                    </p>
                </section>

                <!-- Section 8 -->
                <section class="bg-rose-50/70 border border-rose-200 rounded-2xl p-5 text-rose-900">
                    <h3 class="text-base font-bold mb-2 flex items-center gap-2 text-rose-950">
                        <i class="fa-solid fa-user-xmark text-rose-600"></i> 8. Account Deletion &amp; Data Retention Rights
                    </h3>
                    <p class="mb-2 text-xs leading-relaxed">
                        Residents may request deletion of their Rudra PG account and associated personal data at any time through any of the following methods:
                    </p>
                    <ul class="list-disc list-inside pl-2 space-y-1 text-xs text-rose-800">
                        <li><strong>Inside the Mobile App:</strong> Open <em>Profile &rarr; App Settings &amp; Policy &rarr; Delete Resident Account</em> and confirm. Active session tokens are revoked immediately.</li>
                        <li><strong>Via Our Web Deletion Portal:</strong> Submit a request anytime at <a href="{{ url('/delete-account') }}" class="font-bold underline">https://rudrapg.emperorsmartsolutions.com/delete-account</a>.</li>
                        <li><strong>Via Email:</strong> Email <a href="mailto:emperorsmartsolutions@gmail.com?subject=Rudra%20PG%20Account%20Deletion%20Request" class="font-bold underline">emperorsmartsolutions@gmail.com</a> with your Full Name and Registered Mobile Number.</li>
                    </ul>
                    <p class="pt-2 text-xs text-rose-800">
                        Upon verification, account credentials, profile details, and uploaded KYC images are deleted or anonymized within <strong>7 business days</strong>. Statutory financial receipts and legally mandated police tenant verification logs are retained only for the period required under Indian law.
                    </p>
                </section>

                <!-- Section 9 -->
                <section>
                    <h3 class="text-base font-bold text-slate-900 mb-2 flex items-center gap-2">
                        <i class="fa-solid fa-phone text-blue-600"></i> 9. Contact Us
                    </h3>
                    <p>For privacy inquiries, data access requests, or policy questions, contact our Data Protection Office:</p>
                    <div class="mt-3 p-4 bg-slate-100 rounded-xl text-xs space-y-1">
                        <p><strong>Emperor Smart Solutions</strong> (Developer of Rudra PG)</p>
                        <p>Email: <a href="mailto:emperorsmartsolutions@gmail.com" class="text-blue-600 font-semibold">emperorsmartsolutions@gmail.com</a></p>
                        <p>Website: <a href="https://rudrapg.emperorsmartsolutions.com" class="text-blue-600 font-semibold">https://rudrapg.emperorsmartsolutions.com</a></p>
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
