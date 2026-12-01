<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Privacy Policy - Rajesh Jewellery</title>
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
                <a href="{{ route('terms') }}" class="text-amber-700 hover:text-amber-900 font-medium transition-colors">
                    Terms &amp; Conditions
                </a>
            </nav>
        </div>
    </header>

    {{-- Main Content --}}
    <main class="max-w-4xl mx-auto px-6 py-12">
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-8 md:p-12">

            <h2 class="text-3xl font-bold text-gray-900 mb-2">Privacy Policy</h2>
            <p class="text-sm text-gray-500 mb-8">Last updated: {{ \Carbon\Carbon::now()->format('F d, Y') }}</p>

            <div class="prose prose-gray max-w-none space-y-8 text-gray-700 leading-relaxed">

                {{-- Introduction --}}
                <section>
                    <h3 class="text-xl font-semibold text-gray-900 mb-3">1. Introduction</h3>
                    <p>
                        Welcome to <strong>Rajesh Jewellery</strong>, operated by <strong>La Sirene Exim PVT LTD</strong>
                        ("we", "us", or "our"). We are committed to protecting your personal information and your right to
                        privacy. This Privacy Policy explains how we collect, use, disclose, and safeguard your information
                        when you use our application, including our push notification services.
                    </p>
                    <p class="mt-3">
                        Please read this policy carefully. If you disagree with its terms, please discontinue use of our
                        application.
                    </p>
                </section>

                {{-- Information We Collect --}}
                <section>
                    <h3 class="text-xl font-semibold text-gray-900 mb-3">2. Information We Collect</h3>
                    <p>We may collect the following categories of information:</p>
                    <ul class="list-disc list-inside mt-3 space-y-2 pl-4">
                        <li><strong>Account Information:</strong> Name, mobile number, and login credentials used to
                            access the application.</li>
                        <li><strong>Work Order &amp; Order Data:</strong> Details of jewellery work orders, design codes,
                            craftsman assignments, and production records you create or manage within the app.</li>
                        <li><strong>Device &amp; Notification Tokens:</strong> When you opt in to push notifications, we
                            collect your device token or push notification identifier to deliver alerts and updates to
                            your device.</li>
                        <li><strong>Usage Data:</strong> Log data, session activity, page views, and interaction patterns
                            within the application, used to improve system performance and security.</li>
                        <li><strong>Technical Data:</strong> IP address, browser type, operating system, and device
                            information for security and troubleshooting purposes.</li>
                    </ul>
                </section>

                {{-- Push Notifications --}}
                <section>
                    <h3 class="text-xl font-semibold text-gray-900 mb-3">3. Push Notifications</h3>
                    <p>
                        Our application may send push notifications to keep you informed about work order updates,
                        order status changes, craftsman assignments, and other relevant operational activities.
                    </p>
                    <ul class="list-disc list-inside mt-3 space-y-2 pl-4">
                        <li>Push notifications are delivered only to users who have granted permission on their device.</li>
                        <li>You may withdraw consent at any time by adjusting your device notification settings or by
                            contacting us.</li>
                        <li>We use push notification tokens solely to deliver relevant operational alerts and do not use
                            them for marketing purposes without your explicit consent.</li>
                        <li>Notification tokens are stored securely and are not shared with third parties except the
                            platform provider (e.g., Firebase Cloud Messaging / Apple Push Notification Service) required
                            to deliver notifications.</li>
                    </ul>
                </section>

                {{-- How We Use Information --}}
                <section>
                    <h3 class="text-xl font-semibold text-gray-900 mb-3">4. How We Use Your Information</h3>
                    <p>We use the information we collect to:</p>
                    <ul class="list-disc list-inside mt-3 space-y-2 pl-4">
                        <li>Provide, operate, and maintain the Rajesh Jewellery application and its features.</li>
                        <li>Send push notifications about work orders, order updates, and production activities.</li>
                        <li>Authenticate users and maintain account security.</li>
                        <li>Monitor and analyse usage to improve application performance.</li>
                        <li>Comply with legal obligations and enforce our Terms &amp; Conditions.</li>
                        <li>Respond to your inquiries and provide customer support.</li>
                    </ul>
                </section>

                {{-- Data Sharing --}}
                <section>
                    <h3 class="text-xl font-semibold text-gray-900 mb-3">5. Sharing of Information</h3>
                    <p>
                        We do not sell, trade, or rent your personal information to third parties. We may share your
                        information only in the following limited circumstances:
                    </p>
                    <ul class="list-disc list-inside mt-3 space-y-2 pl-4">
                        <li><strong>Service Providers:</strong> Trusted third-party vendors who assist us in operating
                            the application (e.g., push notification platforms, hosting providers), bound by
                            confidentiality agreements.</li>
                        <li><strong>Legal Requirements:</strong> When required by law, court order, or governmental
                            authority.</li>
                        <li><strong>Business Transfers:</strong> In the event of a merger, acquisition, or sale of
                            assets, your information may be transferred as part of that transaction.</li>
                    </ul>
                </section>

                {{-- Data Security --}}
                <section>
                    <h3 class="text-xl font-semibold text-gray-900 mb-3">6. Data Security</h3>
                    <p>
                        We implement appropriate technical and organisational security measures to protect your personal
                        information against unauthorised access, alteration, disclosure, or destruction. These include
                        encrypted communications, access controls, and regular security reviews. However, no method of
                        transmission over the internet is 100% secure, and we cannot guarantee absolute security.
                    </p>
                </section>

                {{-- Data Retention --}}
                <section>
                    <h3 class="text-xl font-semibold text-gray-900 mb-3">7. Data Retention</h3>
                    <p>
                        We retain your personal information for as long as necessary to fulfil the purposes outlined in
                        this Privacy Policy, unless a longer retention period is required by law. When your data is no
                        longer needed, we will securely delete or anonymise it.
                    </p>
                </section>

                {{-- Your Rights --}}
                <section>
                    <h3 class="text-xl font-semibold text-gray-900 mb-3">8. Your Rights</h3>
                    <p>Depending on applicable law, you may have the right to:</p>
                    <ul class="list-disc list-inside mt-3 space-y-2 pl-4">
                        <li>Access the personal information we hold about you.</li>
                        <li>Request correction of inaccurate or incomplete information.</li>
                        <li>Request deletion of your personal information.</li>
                        <li>Withdraw consent for push notifications at any time.</li>
                        <li>Object to or restrict processing of your personal information.</li>
                    </ul>
                    <p class="mt-3">
                        To exercise any of these rights, please contact us using the details below.
                    </p>
                </section>

                {{-- Children's Privacy --}}
                <section>
                    <h3 class="text-xl font-semibold text-gray-900 mb-3">9. Children's Privacy</h3>
                    <p>
                        Our application is intended for business use by adults. We do not knowingly collect personal
                        information from children under the age of 18. If we become aware that a child has provided us
                        with personal information, we will promptly delete it.
                    </p>
                </section>

                {{-- Changes to Policy --}}
                <section>
                    <h3 class="text-xl font-semibold text-gray-900 mb-3">10. Changes to This Privacy Policy</h3>
                    <p>
                        We may update this Privacy Policy from time to time. Any changes will be posted on this page
                        with an updated revision date. We encourage you to review this policy periodically. Continued
                        use of the application after changes are posted constitutes your acceptance of the revised policy.
                    </p>
                </section>

                {{-- Contact --}}
                <section>
                    <h3 class="text-xl font-semibold text-gray-900 mb-3">11. Contact Us</h3>
                    <p>
                        If you have any questions, concerns, or requests regarding this Privacy Policy, please contact us:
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
                <a href="{{ route('privacy') }}" class="text-amber-700 font-medium">Privacy Policy</a>
                <a href="{{ route('terms') }}" class="hover:text-amber-700 transition-colors">Terms &amp; Conditions</a>
            </div>
        </div>
    </footer>

</body>
</html>
