@extends('layouts.app')

@section('title', 'Privacy Policy - BandhanHub Matrimony')
@section('meta_description', 'Read the BandhanHub Privacy Policy to understand how we safeguard your personal details, photos, contact visibility, and matrimonial profile data.')
@section('meta_keywords', 'BandhanHub privacy policy, matrimony data protection, photo privacy controls, Sai Group privacy')

@section('styles')
<style>
    .privacy-card {
        background: #ffffff;
        border: 1px solid rgba(200, 155, 60, 0.18);
        border-radius: 1rem;
        transition: all 0.3s ease;
    }
    .privacy-card:hover {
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
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
            </svg>
            Your Privacy & Safety Are Our Highest Priority
        </div>
        <h1 class="font-serif text-4xl sm:text-5xl lg:text-6xl font-bold text-maroon mb-6 leading-tight">
            Privacy Policy
        </h1>
        <p class="text-gray-600 max-w-3xl mx-auto text-lg leading-relaxed mb-6">
            At BandhanHub, we understand that finding a life partner requires complete trust and confidentiality. 
            This Privacy Policy outlines how we collect, protect, and handle your personal information.
        </p>
        <p class="text-sm text-gold font-medium">
            Effective Date: September 28, 2026 | Last Updated: September 28, 2026
        </p>
    </div>
</section>

<!-- Key Privacy Highlights Banner -->
<section class="py-10 bg-maroon text-white">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="grid grid-cols-1 md:grid-cols-4 gap-6 text-center md:text-left">
            <div class="flex items-center gap-4 bg-white/5 p-4 rounded-xl border border-white/10">
                <div class="w-12 h-12 rounded-lg bg-gold/20 flex items-center justify-center text-gold flex-shrink-0">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                </div>
                <div>
                    <h4 class="font-bold text-base text-gold">100% Verified Profiles</h4>
                    <p class="text-xs text-gray-300">Government ID & Mobile Verified</p>
                </div>
            </div>
            <div class="flex items-center gap-4 bg-white/5 p-4 rounded-xl border border-white/10">
                <div class="w-12 h-12 rounded-lg bg-gold/20 flex items-center justify-center text-gold flex-shrink-0">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                </div>
                <div>
                    <h4 class="font-bold text-base text-gold">Photo Privacy</h4>
                    <p class="text-xs text-gray-300">Control who can view photos</p>
                </div>
            </div>
            <div class="flex items-center gap-4 bg-white/5 p-4 rounded-xl border border-white/10">
                <div class="w-12 h-12 rounded-lg bg-gold/20 flex items-center justify-center text-gold flex-shrink-0">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/></svg>
                </div>
                <div>
                    <h4 class="font-bold text-base text-gold">Protected Contact</h4>
                    <p class="text-xs text-gray-300">Shared only upon mutual interest</p>
                </div>
            </div>
            <div class="flex items-center gap-4 bg-white/5 p-4 rounded-xl border border-white/10">
                <div class="w-12 h-12 rounded-lg bg-gold/20 flex items-center justify-center text-gold flex-shrink-0">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </div>
                <div>
                    <h4 class="font-bold text-base text-gold">No Data Selling</h4>
                    <p class="text-xs text-gray-300">We never trade your personal data</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Main Privacy Content -->
<section class="py-16 bg-cream">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="grid grid-cols-1 lg:grid-cols-4 gap-10">
            
            <!-- Table of Contents Sidebar -->
            <div class="lg:col-span-1">
                <div class="sticky top-28 bg-white p-6 rounded-2xl border border-gold/20 shadow-sm">
                    <h3 class="font-serif text-lg font-bold text-maroon mb-4 pb-3 border-b border-gold/20 flex items-center gap-2">
                        <svg class="w-5 h-5 text-gold" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h7"/></svg>
                        Quick Navigation
                    </h3>
                    <nav class="space-y-3 text-sm font-medium text-gray-600">
                        <a href="#info-collect" class="block toc-link">1. Information We Collect</a>
                        <a href="#how-use" class="block toc-link">2. How We Use Your Data</a>
                        <a href="#privacy-controls" class="block toc-link">3. Profile & Photo Privacy Controls</a>
                        <a href="#info-sharing" class="block toc-link">4. Information Sharing & Security</a>
                        <a href="#cookies" class="block toc-link">5. Cookies & Tracking</a>
                        <a href="#retention-deletion" class="block toc-link">6. Data Retention & Account Deletion</a>
                        <a href="#user-rights" class="block toc-link">7. Your Privacy Rights</a>
                        <a href="#policy-changes" class="block toc-link">8. Policy Updates</a>
                        <a href="#child-safety" class="block toc-link">9. Child Safety Standards (CSAE)</a>
                        <a href="#contact-grievance" class="block toc-link">10. Grievance & Safety Contact</a>
                    </nav>
                </div>
            </div>

            <!-- Detailed Content -->
            <div class="lg:col-span-3 space-y-8">

                <!-- Section 1 -->
                <div id="info-collect" class="privacy-card p-6 sm:p-8">
                    <div class="flex items-center gap-3 mb-4">
                        <span class="w-8 h-8 rounded-full bg-maroon text-white font-bold flex items-center justify-center text-sm">1</span>
                        <h2 class="font-serif text-2xl font-bold text-maroon">Information We Collect</h2>
                    </div>
                    <p class="text-gray-700 leading-relaxed mb-4">
                        To deliver an authentic, reliable, and personalized matrimonial matchmaking experience, BandhanHub collects personal details provided directly by you during registration and profile creation.
                    </p>
                    <ul class="space-y-3 text-gray-600 text-sm list-disc pl-5">
                        <li><strong>Personal Identification:</strong> Full Name, Gender, Date of Birth, Marital Status, Religion, Caste/Community, Mother Tongue.</li>
                        <li><strong>Contact Information:</strong> Valid Mobile Phone Number, Email Address, Emergency Contact Details.</li>
                        <li><strong>Profile & Lifestyle Details:</strong> Height, Weight, Education, Occupation, Annual Income, Dietary Preferences, Family Background, Horoscope Details.</li>
                        <li><strong>Verification Documents:</strong> Government-issued Photo ID (Aadhaar, Passport, Driving License, Voter ID) uploaded voluntarily for profile verification badge.</li>
                        <li><strong>Photos & Media:</strong> Photographs uploaded by you for your matrimonial profile showcase.</li>
                        <li><strong>Technical & Usage Data:</strong> Device IP Address, Browser Type, Operating System, Access Logs, and interaction metrics.</li>
                    </ul>
                </div>

                <!-- Section 2 -->
                <div id="how-use" class="privacy-card p-6 sm:p-8">
                    <div class="flex items-center gap-3 mb-4">
                        <span class="w-8 h-8 rounded-full bg-maroon text-white font-bold flex items-center justify-center text-sm">2</span>
                        <h2 class="font-serif text-2xl font-bold text-maroon">How We Use Your Information</h2>
                    </div>
                    <p class="text-gray-700 leading-relaxed mb-4">
                        Your information is strictly utilized to facilitate matrimonial matchmaking and maintain a safe platform ecosystem:
                    </p>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm text-gray-700">
                        <div class="p-4 rounded-lg bg-cream border border-gold/10">
                            <h4 class="font-bold text-maroon mb-1">Matchmaking Algorithm</h4>
                            <p class="text-xs text-gray-600">To calculate compatibility scores and present relevant partner recommendations based on your preferences.</p>
                        </div>
                        <div class="p-4 rounded-lg bg-cream border border-gold/10">
                            <h4 class="font-bold text-maroon mb-1">Communication & Alerts</h4>
                            <p class="text-xs text-gray-600">To send SMS/WhatsApp/Email alerts for match notifications, interest requests, and security OTPs.</p>
                        </div>
                        <div class="p-4 rounded-lg bg-cream border border-gold/10">
                            <h4 class="font-bold text-maroon mb-1">Verification & Safety</h4>
                            <p class="text-xs text-gray-600">To verify profile authenticity, detect fraudulent activity, and enforce platform security policies.</p>
                        </div>
                        <div class="p-4 rounded-lg bg-cream border border-gold/10">
                            <h4 class="font-bold text-maroon mb-1">Customer Support</h4>
                            <p class="text-xs text-gray-600">To respond to queries, helpdesk tickets, and assist with subscription or account management.</p>
                        </div>
                    </div>
                </div>

                <!-- Section 3 -->
                <div id="privacy-controls" class="privacy-card p-6 sm:p-8">
                    <div class="flex items-center gap-3 mb-4">
                        <span class="w-8 h-8 rounded-full bg-maroon text-white font-bold flex items-center justify-center text-sm">3</span>
                        <h2 class="font-serif text-2xl font-bold text-maroon">Profile & Photo Privacy Controls</h2>
                    </div>
                    <p class="text-gray-700 leading-relaxed mb-4">
                        BandhanHub provides granular privacy controls so you retain total authority over who views your personal details:
                    </p>
                    <ul class="space-y-3 text-gray-600 text-sm list-disc pl-5">
                        <li><strong>Photo Visibility:</strong> Choose between <em>"Visible to All Registered Members"</em>, <em>"Visible Only to Accepted Interests"</em>, or <em>"Protected by Passcode"</em>.</li>
                        <li><strong>Phone Number Confidentiality:</strong> Your phone number is hidden by default and only disclosed when you explicitly accept a connection request or grant permission.</li>
                        <li><strong>Profile Searchability:</strong> Option to temporarily hide your profile from search results while keeping active conversations open.</li>
                        <li><strong>Block & Report:</strong> Instant ability to block any user or report inappropriate behavior directly to our moderation team.</li>
                    </ul>
                </div>

                <!-- Section 4 -->
                <div id="info-sharing" class="privacy-card p-6 sm:p-8">
                    <div class="flex items-center gap-3 mb-4">
                        <span class="w-8 h-8 rounded-full bg-maroon text-white font-bold flex items-center justify-center text-sm">4</span>
                        <h2 class="font-serif text-2xl font-bold text-maroon">Information Sharing & Security</h2>
                    </div>
                    <p class="text-gray-700 leading-relaxed mb-4">
                        <strong>We DO NOT sell, rent, or trade your personal information to third-party advertisers or marketing companies.</strong>
                    </p>
                    <p class="text-gray-700 leading-relaxed text-sm mb-3">
                        Your information is disclosed only under the following limited circumstances:
                    </p>
                    <ul class="space-y-2 text-gray-600 text-sm list-disc pl-5">
                        <li><strong>With Other Members:</strong> Basic matrimonial profile information as part of regular search and matchmaking functionality.</li>
                        <li><strong>Trusted Service Providers:</strong> Secure payment gateways (e.g. Razorpay), SMS service providers, and cloud hosting infrastructure operating under strict NDA.</li>
                        <li><strong>Legal Requirements:</strong> When mandated by applicable Indian laws, court orders, law enforcement requests, or to protect the safety of users.</li>
                    </ul>
                </div>

                <!-- Section 5 -->
                <div id="cookies" class="privacy-card p-6 sm:p-8">
                    <div class="flex items-center gap-3 mb-4">
                        <span class="w-8 h-8 rounded-full bg-maroon text-white font-bold flex items-center justify-center text-sm">5</span>
                        <h2 class="font-serif text-2xl font-bold text-maroon">Cookies & Tracking Technologies</h2>
                    </div>
                    <p class="text-gray-700 leading-relaxed text-sm">
                        BandhanHub uses session cookies and security tokens to recognize you upon login, maintain secure active sessions, remember user preferences, and analyze anonymized traffic performance. You may disable cookies in your browser settings, though certain interactive features of the portal may be restricted.
                    </p>
                </div>

                <!-- Section 6 -->
                <div id="retention-deletion" class="privacy-card p-6 sm:p-8">
                    <div class="flex items-center gap-3 mb-4">
                        <span class="w-8 h-8 rounded-full bg-maroon text-white font-bold flex items-center justify-center text-sm">6</span>
                        <h2 class="font-serif text-2xl font-bold text-maroon">Data Retention & Account Deletion</h2>
                    </div>
                    <p class="text-gray-700 leading-relaxed text-sm mb-4">
                        We retain your profile data as long as your account remains active or as needed to deliver our services. 
                    </p>
                    <p class="text-gray-700 leading-relaxed text-sm">
                        <strong>Delete Account Right:</strong> You can delete your account at any time from your Account Settings page or by submitting a support ticket. Upon account deletion, your profile is permanently purged from active search indexes and public view, except where record retention is legally required for compliance or tax auditing.
                    </p>
                </div>

                <!-- Section 7 -->
                <div id="user-rights" class="privacy-card p-6 sm:p-8">
                    <div class="flex items-center gap-3 mb-4">
                        <span class="w-8 h-8 rounded-full bg-maroon text-white font-bold flex items-center justify-center text-sm">7</span>
                        <h2 class="font-serif text-2xl font-bold text-maroon">Your Rights</h2>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 text-sm text-gray-700">
                        <div class="p-4 rounded-xl bg-white border border-gold/20 text-center">
                            <h4 class="font-bold text-maroon mb-1">Right to Access</h4>
                            <p class="text-xs text-gray-600">Review all personal information stored in your account at any time.</p>
                        </div>
                        <div class="p-4 rounded-xl bg-white border border-gold/20 text-center">
                            <h4 class="font-bold text-maroon mb-1">Right to Rectify</h4>
                            <p class="text-xs text-gray-600">Edit and update any inaccurate or outdated information via Profile Edit.</p>
                        </div>
                        <div class="p-4 rounded-xl bg-white border border-gold/20 text-center">
                            <h4 class="font-bold text-maroon mb-1">Right to Withdraw</h4>
                            <p class="text-xs text-gray-600">Withdraw consent for promotional messages or photo display anytime.</p>
                        </div>
                    </div>
                </div>

                <!-- Section 8 -->
                <div id="policy-changes" class="privacy-card p-6 sm:p-8">
                    <div class="flex items-center gap-3 mb-4">
                        <span class="w-8 h-8 rounded-full bg-maroon text-white font-bold flex items-center justify-center text-sm">8</span>
                        <h2 class="font-serif text-2xl font-bold text-maroon">Policy Updates</h2>
                    </div>
                    <p class="text-gray-700 leading-relaxed text-sm">
                        BandhanHub reserves the right to modify this Privacy Policy from time to time. Any material changes will be announced on our website homepage, via email notification, or within the mobile application. Continued use of BandhanHub after changes take effect signifies acceptance of the revised policy.
                    </p>
                </div>

                <!-- Section 9: Child Safety Standards -->
                <div id="child-safety" class="privacy-card p-6 sm:p-8">
                    <div class="flex items-center gap-3 mb-4">
                        <span class="w-8 h-8 rounded-full bg-maroon text-white font-bold flex items-center justify-center text-sm">9</span>
                        <h2 class="font-serif text-2xl font-bold text-maroon">Child Safety Standards & Prohibition of CSAE</h2>
                    </div>
                    <p class="text-gray-700 leading-relaxed text-sm mb-3">
                        <strong>BandhanHub - Matrimony</strong>, operated by developer <strong>SAYYAD AMIR ISHRAT</strong> (BandhanHub / Sai Group), is strictly an adult-only (18+) matrimonial platform. Individuals under 18 years of age are not permitted to register or use our services.
                    </p>
                    <p class="text-gray-700 leading-relaxed text-sm mb-4">
                        We enforce a strict zero-tolerance policy against <strong>Child Sexual Abuse and Exploitation (CSAE)</strong> and <strong>Child Sexual Abuse Material (CSAM)</strong>. Any account or content violating this policy is immediately terminated and reported to appropriate law enforcement authorities in compliance with applicable laws (including India's POCSO Act, 2012 and IT Act, 2000).
                    </p>
                    <a href="{{ route('child-safety') }}" class="inline-flex items-center gap-2 text-sm font-bold text-maroon hover:text-gold transition-colors">
                        Read Full Child Safety Standards →
                    </a>
                </div>

                <!-- Section 10: Grievance Officer & Contact -->
                <div id="contact-grievance" class="bg-gradient-to-r from-maroon to-[#5c0a1a] text-white p-8 rounded-2xl shadow-lg relative overflow-hidden">
                    <div class="relative z-10">
                        <h2 class="font-serif text-2xl font-bold text-gold mb-3">Grievance Officer, Child Safety & Privacy Inquiries</h2>
                        <p class="text-gray-200 text-sm mb-6 max-w-2xl">
                            In accordance with Information Technology Act 2000, rules made thereunder, and Google Play Child Safety Standards for <strong>BandhanHub - Matrimony</strong>, the contact details of the Developer & Grievance / Child Safety Officer are provided below:
                        </p>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 text-sm">
                            <div class="bg-white/10 p-4 rounded-xl border border-white/10">
                                <h4 class="font-bold text-gold mb-1">Grievance & Child Safety Officer</h4>
                                <p class="text-white font-semibold">SAYYAD AMIR ISHRAT</p>
                                <p class="text-gray-300">Privacy, Trust & Safety Cell</p>
                                <p class="text-gray-300">BandhanHub - Matrimony (Powered by Sai Group)</p>
                            </div>
                            <div class="bg-white/10 p-4 rounded-xl border border-white/10">
                                <h4 class="font-bold text-gold mb-1">Contact Details</h4>
                                <p class="text-gray-200">Email: <a href="mailto:info@bandhanhub.in" class="text-white underline">info@bandhanhub.in</a></p>
                                <p class="text-gray-200 mt-1">Phone: <a href="tel:+919118045094" class="text-white underline">+91 9118045094</a></p>
                                <p class="text-gray-300 text-xs mt-1">Response Time: Within 24-48 Hours</p>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </div>
</section>
@endsection
