@extends('layouts.app')

@section('title', 'Child Safety Standards - BandhanHub')
@section('meta_description', 'BandhanHub enforces strict 18+ age verification and a zero-tolerance Child Sexual Abuse and Exploitation (CSAE) safety policy.')
@section('meta_keywords', 'BandhanHub child safety standards, CSAE policy, 18+ age verification, safe matrimony platform')

@section('styles')
<style>
    .safety-card {
        background: #ffffff;
        border: 1px solid rgba(200, 155, 60, 0.18);
        border-radius: 1rem;
        transition: all 0.3s ease;
    }
    .safety-card:hover {
        border-color: rgba(200, 155, 60, 0.4);
        box-shadow: 0 10px 30px rgba(141, 19, 41, 0.06);
    }
    .toc-link {
        transition: all 0.2s ease;
    }
    .toc-link:hover {
        color: #8d1329;
        padding-left: 0.5rem;
    }
</style>
@endsection

@section('content')
<!-- Hero Section -->
<section class="relative bg-gradient-to-b from-[#FFFDF9] via-[#FFF9F2] to-[#FFF5EC] pt-24 lg:pt-28 pb-16 overflow-hidden">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10 text-center">
        <div class="inline-flex items-center gap-2 px-4 py-2 rounded-full bg-gold/10 text-gold text-sm font-medium mb-6">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
            </svg>
            Zero-Tolerance Policy Against Child Sexual Abuse and Exploitation (CSAE)
        </div>
        <h1 class="font-serif text-4xl sm:text-5xl lg:text-6xl font-bold text-maroon mb-6 leading-tight">
            Child Safety Standards
        </h1>
        <p class="text-gray-600 max-w-3xl mx-auto text-lg leading-relaxed mb-4">
            Published Child Safety Standards for <strong>BandhanHub - Matrimony</strong>,
            developed and operated by <strong>SAYYAD AMIR ISHRAT</strong> (BandhanHub / Sai Group).
        </p>
        <p class="text-gray-600 max-w-3xl mx-auto text-base leading-relaxed mb-6">
            We maintain an absolute, zero-tolerance stance against Child Sexual Abuse and Exploitation (CSAE) and Child Sexual Abuse Material (CSAM).
        </p>
        <p class="text-sm text-gold font-medium">
            Effective Date: December 11, 2026 | Last Updated: December 11, 2026
        </p>
    </div>
</section>

<!-- Key Child Safety Highlights Banner -->
<section class="py-10 bg-maroon text-white">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="grid grid-cols-1 md:grid-cols-4 gap-6 text-center md:text-left">
            <div class="flex items-center gap-4 bg-white/5 p-4 rounded-xl border border-white/10">
                <div class="w-12 h-12 rounded-lg bg-gold/20 flex items-center justify-center text-gold flex-shrink-0">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/></svg>
                </div>
                <div>
                    <h4 class="font-bold text-base text-gold">Zero CSAE / CSAM</h4>
                    <p class="text-xs text-gray-300">Strict zero-tolerance policy</p>
                </div>
            </div>
            <div class="flex items-center gap-4 bg-white/5 p-4 rounded-xl border border-white/10">
                <div class="w-12 h-12 rounded-lg bg-gold/20 flex items-center justify-center text-gold flex-shrink-0">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                </div>
                <div>
                    <h4 class="font-bold text-base text-gold">Adults Only (18+)</h4>
                    <p class="text-xs text-gray-300">Strictly no minors permitted</p>
                </div>
            </div>
            <div class="flex items-center gap-4 bg-white/5 p-4 rounded-xl border border-white/10">
                <div class="w-12 h-12 rounded-lg bg-gold/20 flex items-center justify-center text-gold flex-shrink-0">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                </div>
                <div>
                    <h4 class="font-bold text-base text-gold">In-App Reporting</h4>
                    <p class="text-xs text-gray-300">Instant block & report tools</p>
                </div>
            </div>
            <div class="flex items-center gap-4 bg-white/5 p-4 rounded-xl border border-white/10">
                <div class="w-12 h-12 rounded-lg bg-gold/20 flex items-center justify-center text-gold flex-shrink-0">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 6l3 1m0 0l-3 9a5.002 5.002 0 006.001 0M6 7l3 9M6 7l6-2m6 2l3-1m-3 1l-3 9a5.002 5.002 0 006.001 0M18 7l3 9m-3-9l-6-2m0-2v2m0 16V5m0 16H9m3 0h3"/></svg>
                </div>
                <div>
                    <h4 class="font-bold text-base text-gold">Legal Compliance</h4>
                    <p class="text-xs text-gray-300">POCSO, IT Act & Law Enforcement</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Main Content -->
<section class="py-16 bg-cream">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="grid grid-cols-1 lg:grid-cols-4 gap-10">

            <!-- Sidebar Navigation -->
            <div class="lg:col-span-1">
                <div class="sticky top-28 bg-white p-6 rounded-2xl border border-gold/20 shadow-sm">
                    <h3 class="font-serif text-lg font-bold text-maroon mb-4 pb-3 border-b border-gold/20 flex items-center gap-2">
                        <svg class="w-5 h-5 text-gold" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h7"/></svg>
                        Quick Navigation
                    </h3>
                    <nav class="space-y-3 text-sm font-medium text-gray-600">
                        <a href="#scope" class="block toc-link">1. App & Developer Scope</a>
                        <a href="#csae-prohibition" class="block toc-link">2. Explicit Prohibition of CSAE</a>
                        <a href="#age-eligibility" class="block toc-link">3. Strict 18+ Adult-Only Policy</a>
                        <a href="#in-app-reporting" class="block toc-link">4. In-App Reporting & Feedback</a>
                        <a href="#csam-handling" class="block toc-link">5. Addressing CSAM & Enforcement</a>
                        <a href="#legal-compliance" class="block toc-link">6. Child Safety Laws Compliance</a>
                        <a href="#safety-contact" class="block toc-link">7. Child Safety Contact</a>
                    </nav>
                </div>
            </div>

            <!-- Detailed Content -->
            <div class="lg:col-span-3 space-y-8">

                <!-- Section 1 -->
                <div id="scope" class="safety-card p-6 sm:p-8">
                    <div class="flex items-center gap-3 mb-4">
                        <span class="w-8 h-8 rounded-full bg-maroon text-white font-bold flex items-center justify-center text-sm">1</span>
                        <h2 class="font-serif text-2xl font-bold text-maroon">Application & Developer Scope</h2>
                    </div>
                    <p class="text-gray-700 leading-relaxed text-sm mb-4">
                        These Child Safety Standards apply globally to <strong>BandhanHub - Matrimony</strong> (our Android mobile application and web portal at <a href="{{ url('/') }}" class="text-maroon font-semibold hover:underline">bandhanhub.in</a>), published and managed by developer <strong>SAYYAD AMIR ISHRAT</strong>.
                    </p>
                    <p class="text-gray-700 leading-relaxed text-sm">
                        BandhanHub is a lawful, adult matrimonial matchmaking platform built exclusively for individuals and families seeking serious marriage alliances. Protecting children and preventing any form of child exploitation is a core, non-negotiable obligation across our entire platform.
                    </p>
                </div>

                <!-- Section 2 -->
                <div id="csae-prohibition" class="safety-card p-6 sm:p-8">
                    <div class="flex items-center gap-3 mb-4">
                        <span class="w-8 h-8 rounded-full bg-maroon text-white font-bold flex items-center justify-center text-sm">2</span>
                        <h2 class="font-serif text-2xl font-bold text-maroon">Explicit Prohibition of CSAE & CSAM</h2>
                    </div>
                    <p class="text-gray-700 leading-relaxed text-sm mb-4">
                        <strong>BandhanHub - Matrimony</strong> and <strong>SAYYAD AMIR ISHRAT</strong> strictly prohibit all forms of <strong>Child Sexual Abuse and Exploitation (CSAE)</strong> and <strong>Child Sexual Abuse Material (CSAM)</strong>. Any user, account, message, photo, or behavior linked to CSAE is strictly banned.
                    </p>
                    <div class="space-y-3 text-sm text-gray-700">
                        <div class="p-4 rounded-lg bg-red-50 border border-red-100 flex items-start gap-3">
                            <svg class="w-5 h-5 text-red-600 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                            <div>
                                <strong>Zero Tolerance for CSAM:</strong> Uploading, storing, requesting, sharing, or distributing any imagery, video, text, or media depicting or promoting Child Sexual Abuse Material (CSAM) is strictly forbidden.
                            </div>
                        </div>
                        <div class="p-4 rounded-lg bg-red-50 border border-red-100 flex items-start gap-3">
                            <svg class="w-5 h-5 text-red-600 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                            <div>
                                <strong>Prohibition of Grooming, Trafficking & Exploitation:</strong> Using BandhanHub to solicit, groom, coerce, traffic, or sexually exploit any minor (anyone under 18 years of age) or facilitate child marriage is strictly prohibited.
                            </div>
                        </div>
                        <div class="p-4 rounded-lg bg-red-50 border border-red-100 flex items-start gap-3">
                            <svg class="w-5 h-5 text-red-600 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                            <div>
                                <strong>No Minor Profiles or Minor Media:</strong> Creating profiles for individuals under 18 years of age or uploading photographs of minors in inappropriate or exploitative contexts is strictly prohibited.
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Section 3 -->
                <div id="age-eligibility" class="safety-card p-6 sm:p-8">
                    <div class="flex items-center gap-3 mb-4">
                        <span class="w-8 h-8 rounded-full bg-maroon text-white font-bold flex items-center justify-center text-sm">3</span>
                        <h2 class="font-serif text-2xl font-bold text-maroon">Strict Adult-Only Eligibility & Verification</h2>
                    </div>
                    <ul class="space-y-3 text-gray-600 text-sm list-disc pl-5">
                        <li><strong>Minimum Age Requirement:</strong> BandhanHub is strictly restricted to adults. No person under <strong>18 years of age</strong> may register, maintain a profile, or use the application. Furthermore, in accordance with Indian marriage law, female registrants must be at least 18 years old and male registrants must be at least 21 years old.</li>
                        <li><strong>Date of Birth & Identity Verification:</strong> Registration enforces mandatory Date of Birth validation, mobile OTP authentication, and supports Government ID verification to prevent underage access and impersonation.</li>
                        <li><strong>Immediate Underage Removal:</strong> Any account discovered or reported to belong to a minor is immediately suspended and permanently removed from the platform.</li>
                    </ul>
                </div>

                <!-- Section 4 -->
                <div id="in-app-reporting" class="safety-card p-6 sm:p-8">
                    <div class="flex items-center gap-3 mb-4">
                        <span class="w-8 h-8 rounded-full bg-maroon text-white font-bold flex items-center justify-center text-sm">4</span>
                        <h2 class="font-serif text-2xl font-bold text-maroon">In-App User Feedback, Blocking & Reporting Mechanisms</h2>
                    </div>
                    <p class="text-gray-700 leading-relaxed text-sm mb-4">
                        BandhanHub provides built-in, easy-to-access safety tools inside the mobile app and website so users can report child safety concerns, suspicious behavior, or policy violations immediately:
                    </p>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm text-gray-700">
                        <div class="p-4 rounded-lg bg-cream border border-gold/10">
                            <h4 class="font-bold text-maroon mb-1">Report & Block on Profiles & Chats</h4>
                            <p class="text-xs text-gray-600">Every user profile and chat conversation includes direct <strong>Report User</strong> and <strong>Block User</strong> actions that immediately sever contact and notify our moderation queue.</p>
                        </div>
                        <div class="p-4 rounded-lg bg-cream border border-gold/10">
                            <h4 class="font-bold text-maroon mb-1">In-App Help & Support / Ticket System</h4>
                            <p class="text-xs text-gray-600">Users can submit urgent safety feedback or complaints directly via the app's <strong>Help & Support</strong> screen or by contacting our dedicated Child Safety Officer.</p>
                        </div>
                    </div>
                </div>

                <!-- Section 5 -->
                <div id="csam-handling" class="safety-card p-6 sm:p-8">
                    <div class="flex items-center gap-3 mb-4">
                        <span class="w-8 h-8 rounded-full bg-maroon text-white font-bold flex items-center justify-center text-sm">5</span>
                        <h2 class="font-serif text-2xl font-bold text-maroon">Method for Addressing CSAM & Enforcement</h2>
                    </div>
                    <p class="text-gray-700 leading-relaxed text-sm mb-4">
                        Upon receiving any report, flag, or detection of suspected CSAM or CSAE on <strong>BandhanHub - Matrimony</strong>, our Trust & Safety team executes the following mandatory protocol:
                    </p>
                    <ul class="space-y-3 text-gray-600 text-sm list-disc pl-5">
                        <li><strong>Immediate Triage & Account Suspension:</strong> Reported profiles, messages, and media are placed under immediate administrative suspension pending urgent review.</li>
                        <li><strong>Permanent Content & Account Removal:</strong> Confirmed violations result in immediate, permanent account termination and deletion of offending material from public access, along with device/number blacklisting to prevent re-registration.</li>
                        <li><strong>Evidence Preservation & Authority Reporting:</strong> Relevant technical logs and evidence are securely preserved as required by law and reported promptly to competent law enforcement and child protection authorities, including India's National Cyber Crime Reporting Portal (<a href="https://cybercrime.gov.in" target="_blank" rel="noopener noreferrer" class="text-maroon font-semibold hover:underline">cybercrime.gov.in</a>) and the National Center for Missing & Exploited Children (NCMEC), where applicable.</li>
                    </ul>
                </div>

                <!-- Section 6 -->
                <div id="legal-compliance" class="safety-card p-6 sm:p-8">
                    <div class="flex items-center gap-3 mb-4">
                        <span class="w-8 h-8 rounded-full bg-maroon text-white font-bold flex items-center justify-center text-sm">6</span>
                        <h2 class="font-serif text-2xl font-bold text-maroon">Compliance with Applicable Child Safety Laws</h2>
                    </div>
                    <p class="text-gray-700 leading-relaxed text-sm mb-3">
                        <strong>BandhanHub - Matrimony</strong> and developer <strong>SAYYAD AMIR ISHRAT</strong> comply with all applicable local, national, and international child safety laws and platform standards, including:
                    </p>
                    <ul class="space-y-2 text-gray-600 text-sm list-disc pl-5">
                        <li>The Protection of Children from Sexual Offences (POCSO) Act, 2012 (India).</li>
                        <li>The Information Technology Act, 2000 and Information Technology (Intermediary Guidelines and Digital Media Ethics Code) Rules, 2021.</li>
                        <li>The Prohibition of Child Marriage Act, 2006.</li>
                        <li>Google Play's Child Safety Standards Policy against CSAE and CSAM.</li>
                    </ul>
                    <div class="mt-5 pt-4 border-t border-gold/15 flex flex-wrap gap-4 text-xs">
                        <a href="{{ route('privacy') }}" class="text-maroon font-semibold hover:underline">View Privacy Policy →</a>
                        <a href="{{ route('terms') }}" class="text-maroon font-semibold hover:underline">View Terms and Conditions →</a>
                    </div>
                </div>

                <!-- Section 7: Designated Child Safety Contact -->
                <div id="safety-contact" class="bg-gradient-to-r from-maroon to-[#5c0a1a] text-white p-8 rounded-2xl shadow-lg relative overflow-hidden">
                    <div class="relative z-10">
                        <h2 class="font-serif text-2xl font-bold text-gold mb-3">Child Safety Point of Contact</h2>
                        <p class="text-gray-200 text-sm mb-6 max-w-2xl">
                            If you encounter any suspected CSAE, CSAM, underage user, or child safety concern on <strong>BandhanHub - Matrimony</strong>, please contact our designated Child Safety Officer immediately. All child safety reports are treated with highest priority.
                        </p>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 text-sm">
                            <div class="bg-white/10 p-4 rounded-xl border border-white/10">
                                <h4 class="font-bold text-gold mb-1">Child Safety Officer / Developer</h4>
                                <p class="text-white font-semibold">SAYYAD AMIR ISHRAT</p>
                                <p class="text-gray-300">BandhanHub - Matrimony</p>
                                <p class="text-gray-300">Trust & Safety / Grievance Cell</p>
                            </div>
                            <div class="bg-white/10 p-4 rounded-xl border border-white/10">
                                <h4 class="font-bold text-gold mb-1">Direct Contact Channels</h4>
                                <p class="text-gray-200">
                                    Email: <a href="mailto:info@bandhanhub.in" class="text-white font-semibold underline">info@bandhanhub.in</a>
                                </p>
                                <p class="text-gray-200 mt-1">
                                    Phone: <a href="tel:+919118045094" class="text-white font-semibold underline">+91 9118045094</a>
                                </p>
                                <p class="text-gray-300 text-xs mt-2">Priority Response: Within 24 Hours</p>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </div>
</section>
@endsection
