<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Terms &amp; Conditions - Rajesh Jewellery</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50 text-gray-800 font-sans">

    {{-- Header --}}
    <header class="bg-white border-b border-gray-200 shadow-sm">
        <div class="max-w-4xl mx-auto px-6 py-5 flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-bold text-amber-700 tracking-wide">Rajesh Jewellery</h1>
                <p class="text-xs text-gray-500 mt-0.5">by La Sirene Exim PVT LTD</p>
            </div>
            <nav class="flex items-center gap-4 text-sm">
                <a href="{{ route('privacy') }}" class="text-amber-700 hover:text-amber-900 font-medium transition-colors">
                    Privacy Policy
                </a>
            </nav>
        </div>
    </header>

    {{-- Main Content --}}
    <main class="max-w-4xl mx-auto px-6 py-12">
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-8 md:p-12">

            <h2 class="text-3xl font-bold text-gray-900 mb-2">Terms &amp; Conditions</h2>
            <p class="text-sm text-gray-500 mb-8">Last updated: {{ \Carbon\Carbon::now()->format('F d, Y') }}</p>

            <div class="prose prose-gray max-w-none space-y-8 text-gray-700 leading-relaxed">

                {{-- Introduction --}}
                <section>
                    <h3 class="text-xl font-semibold text-gray-900 mb-3">1. Acceptance of Terms</h3>
                    <p>
                        By accessing or using the <strong>Rajesh Jewellery</strong> application ("Application"), operated
                        by <strong>La Sirene Exim PVT LTD</strong> ("Company", "we", "us", or "our"), you agree to be
                        bound by these Terms &amp; Conditions ("Terms"). If you do not agree to these Terms, you must
                        immediately cease using the Application.
                    </p>
                    <p class="mt-3">
                        These Terms apply to all users of the Application, including administrators, craftsmen, and any
                        other authorised personnel.
                    </p>
                </section>

                {{-- Use of Application --}}
                <section>
                    <h3 class="text-xl font-semibold text-gray-900 mb-3">2. Use of the Application</h3>
                    <p>The Application is provided exclusively for authorised business operations of Rajesh Jewellery. You agree to:</p>
                    <ul class="list-disc list-inside mt-3 space-y-2 pl-4">
                        <li>Use the Application only for its intended purpose — managing jewellery work orders, craftsman
                            assignments, design codes, and related production activities.</li>
                        <li>Maintain the confidentiality of your login credentials and not share them with any
                            unauthorised person.</li>
                        <li>Notify us immediately of any unauthorised use of your account.</li>
                        <li>Provide accurate, complete, and current information when using the Application.</li>
                        <li>Comply with all applicable laws and regulations in your use of the Application.</li>
                    </ul>
                </section>

                {{-- Push Notifications --}}
                <section>
                    <h3 class="text-xl font-semibold text-gray-900 mb-3">3. Push Notifications</h3>
                    <p>
                        The Application may deliver push notifications to your registered device to inform you of
                        important events, including but not limited to work order updates, order status changes,
                        craftsman allocation, and approval requests.
                    </p>
                    <ul class="list-disc list-inside mt-3 space-y-2 pl-4">
                        <li>By enabling push notifications, you consent to receiving these communications on your device.</li>
                        <li>You may opt out of push notifications at any time through your device settings. Opting out
                            may affect your ability to receive timely operational updates.</li>
                        <li>We are not responsible for delays or failures in push notification delivery caused by
                            third-party notification platforms, network conditions, or device settings.</li>
                        <li>Push notifications are operational in nature and are not used for unsolicited marketing
                            without your explicit prior consent.</li>
                    </ul>
                </section>

                {{-- User Accounts --}}
                <section>
                    <h3 class="text-xl font-semibold text-gray-900 mb-3">4. User Accounts &amp; Responsibilities</h3>
                    <p>
                        Access to the Application is granted by authorised administrators only. You are responsible for:
                    </p>
                    <ul class="list-disc list-inside mt-3 space-y-2 pl-4">
                        <li>All activities that occur under your account.</li>
                        <li>Keeping your password and account information secure and confidential.</li>
                        <li>Logging out of your session after each use on shared devices.</li>
                        <li>Promptly reporting any suspected security breach to the support team.</li>
                    </ul>
                    <p class="mt-3">
                        We reserve the right to suspend or terminate accounts found to be in violation of these Terms
                        or for any activity that may harm the Application, other users, or the Company.
                    </p>
                </section>

                {{-- Intellectual Property --}}
                <section>
                    <h3 class="text-xl font-semibold text-gray-900 mb-3">5. Intellectual Property</h3>
                    <p>
                        All content, features, and functionality of the Application — including but not limited to
                        text, graphics, logos, icons, and software — are the exclusive property of
                        <strong>La Sirene Exim PVT LTD</strong> and are protected by applicable intellectual property
                        laws. You may not reproduce, distribute, modify, or create derivative works without our
                        express written permission.
                    </p>
                </section>

                {{-- Data and Privacy --}}
                <section>
                    <h3 class="text-xl font-semibold text-gray-900 mb-3">6. Data &amp; Privacy</h3>
                    <p>
                        Your use of the Application is also governed by our
                        <a href="{{ route('privacy') }}" class="text-amber-700 hover:text-amber-900 font-medium underline">
                            Privacy Policy
                        </a>, which is incorporated into these Terms by reference. By using the Application, you
                        consent to our collection, use, and processing of your information as described in the
                        Privacy Policy.
                    </p>
                </section>

                {{-- Prohibited Activities --}}
                <section>
                    <h3 class="text-xl font-semibold text-gray-900 mb-3">7. Prohibited Activities</h3>
                    <p>You must not:</p>
                    <ul class="list-disc list-inside mt-3 space-y-2 pl-4">
                        <li>Attempt to gain unauthorised access to any part of the Application or its related systems.</li>
                        <li>Use the Application to transmit harmful, unlawful, defamatory, or objectionable content.</li>
                        <li>Interfere with or disrupt the integrity or performance of the Application.</li>
                        <li>Reverse-engineer, decompile, or disassemble any component of the Application.</li>
                        <li>Use automated tools, bots, or scripts to access or scrape the Application without written
                            authorisation.</li>
                        <li>Use the Application for any purpose that violates applicable Indian or international laws.</li>
                    </ul>
                </section>

                {{-- Disclaimers --}}
                <section>
                    <h3 class="text-xl font-semibold text-gray-900 mb-3">8. Disclaimers</h3>
                    <p>
                        The Application is provided on an "as is" and "as available" basis. While we strive to
                        maintain continuous availability and accuracy, we make no warranties — express or implied —
                        regarding the uninterrupted availability, error-free operation, or fitness for a particular
                        purpose of the Application.
                    </p>
                    <p class="mt-3">
                        We shall not be liable for any indirect, incidental, special, consequential, or punitive
                        damages arising from your use of or inability to use the Application.
                    </p>
                </section>

                {{-- Limitation of Liability --}}
                <section>
                    <h3 class="text-xl font-semibold text-gray-900 mb-3">9. Limitation of Liability</h3>
                    <p>
                        To the maximum extent permitted by law, La Sirene Exim PVT LTD's total liability for any
                        claim arising from or relating to these Terms or your use of the Application shall not exceed
                        the amount paid by you (if any) for use of the Application in the twelve (12) months
                        preceding the claim.
                    </p>
                </section>

                {{-- Governing Law --}}
                <section>
                    <h3 class="text-xl font-semibold text-gray-900 mb-3">10. Governing Law</h3>
                    <p>
                        These Terms shall be governed by and construed in accordance with the laws of India.
                        Any disputes arising under or in connection with these Terms shall be subject to the
                        exclusive jurisdiction of the courts located in India.
                    </p>
                </section>

                {{-- Changes to Terms --}}
                <section>
                    <h3 class="text-xl font-semibold text-gray-900 mb-3">11. Changes to These Terms</h3>
                    <p>
                        We reserve the right to modify these Terms at any time. Changes will be effective
                        immediately upon posting on this page. Your continued use of the Application after any
                        changes constitutes your acceptance of the updated Terms. We encourage you to review
                        these Terms periodically.
                    </p>
                </section>

                {{-- Contact --}}
                <section>
                    <h3 class="text-xl font-semibold text-gray-900 mb-3">12. Contact Us</h3>
                    <p>
                        If you have any questions about these Terms &amp; Conditions, please reach out to our support team:
                    </p>
                    <div class="mt-4 bg-amber-50 border border-amber-200 rounded-xl p-6 space-y-3">
                        <div class="flex items-start gap-3">
                            <svg class="w-5 h-5 text-amber-600 mt-0.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                            </svg>
                            <div>
                                <p class="text-sm font-semibold text-gray-800">Company</p>
                                <p class="text-sm text-gray-600">La Sirene Exim PVT LTD</p>
                            </div>
                        </div>
                        <div class="flex items-start gap-3">
                            <svg class="w-5 h-5 text-amber-600 mt-0.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                            </svg>
                            <div>
                                <p class="text-sm font-semibold text-gray-800">Support Email</p>
                                <a href="mailto:bhushanbjain@gmail.com"
                                    class="text-sm text-amber-700 hover:text-amber-900 font-medium">
                                    bhushanbjain@gmail.com
                                </a>
                            </div>
                        </div>
                        <div class="flex items-start gap-3">
                            <svg class="w-5 h-5 text-amber-600 mt-0.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/>
                            </svg>
                            <div>
                                <p class="text-sm font-semibold text-gray-800">Support Mobile</p>
                                <a href="tel:+919840785986"
                                    class="text-sm text-amber-700 hover:text-amber-900 font-medium">
                                    +91 98407 85986
                                </a>
                            </div>
                        </div>
                    </div>
                </section>

            </div>
        </div>
    </main>

    {{-- Footer --}}
    <footer class="border-t border-gray-200 bg-white mt-12">
        <div class="max-w-4xl mx-auto px-6 py-6 flex flex-col sm:flex-row items-center justify-between gap-3 text-sm text-gray-500">
            <p>&copy; {{ date('Y') }} La Sirene Exim PVT LTD. All rights reserved.</p>
            <div class="flex items-center gap-4">
                <a href="{{ route('privacy') }}" class="hover:text-amber-700 transition-colors">Privacy Policy</a>
                <a href="{{ route('terms') }}" class="text-amber-700 font-medium">Terms &amp; Conditions</a>
            </div>
        </div>
    </footer>

</body>
</html>
