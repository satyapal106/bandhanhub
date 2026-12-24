@extends('layouts.app')

@section('title', 'Terms & Conditions - BandhanHub Matrimony')
@section('meta_description', 'Review BandhanHub Terms and Conditions covering member eligibility (18+), verified profiles, acceptable conduct, privacy rules, and subscription policies.')
@section('meta_keywords', 'BandhanHub terms and conditions, matrimony user agreement, eligibility 18+, subscription terms')

@section('styles')
<style>
    .terms-card {
        background: #ffffff;
        border: 1px solid rgba(200, 155, 60, 0.18);
        border-radius: 1rem;
        transition: all 0.3s ease;
    }
    .terms-card:hover {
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
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
            Terms & Conditions Governing Use of BandhanHub
        </div>
        <h1 class="font-serif text-4xl sm:text-5xl lg:text-6xl font-bold text-maroon mb-6 leading-tight">
            Terms and Conditions
        </h1>
        <p class="text-gray-600 max-w-3xl mx-auto text-lg leading-relaxed mb-6">
            Welcome to <strong>BandhanHub - Matrimony</strong>, operated by <strong>SAYYAD AMIR ISHRAT</strong> (BandhanHub / Sai Group). By accessing, registering, or using our services, you agree to comply with and be bound by the following Terms and Conditions. Please read them carefully.
        </p>
        <p class="text-sm text-gold font-medium">
            Effective Date: September 28, 2026 | Powered by Sai Group
        </p>
    </div>
</section>

<!-- Key Terms Summary Bar -->
<section class="py-10 bg-maroon text-white">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="grid grid-cols-1 md:grid-cols-4 gap-6 text-center md:text-left">
            <div class="flex items-center gap-4 bg-white/5 p-4 rounded-xl border border-white/10">
                <div class="w-12 h-12 rounded-lg bg-gold/20 flex items-center justify-center text-gold flex-shrink-0">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                </div>
                <div>
                    <h4 class="font-bold text-base text-gold">Legal Marriage Age</h4>
                    <p class="text-xs text-gray-300">Minimum 18 (Women), 21 (Men)</p>
                </div>
            </div>
            <div class="flex items-center gap-4 bg-white/5 p-4 rounded-xl border border-white/10">
                <div class="w-12 h-12 rounded-lg bg-gold/20 flex items-center justify-center text-gold flex-shrink-0">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"/></svg>
                </div>
                <div>
                    <h4 class="font-bold text-base text-gold">Matrimonial Intent</h4>
                    <p class="text-xs text-gray-300">Strictly for Serious Alliance</p>
                </div>
            </div>
            <div class="flex items-center gap-4 bg-white/5 p-4 rounded-xl border border-white/10">
                <div class="w-12 h-12 rounded-lg bg-gold/20 flex items-center justify-center text-gold flex-shrink-0">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                </div>
                <div>
                    <h4 class="font-bold text-base text-gold">Zero Misuse</h4>
                    <p class="text-xs text-gray-300">Zero Tolerance for Fake Accounts</p>
                </div>
            </div>
            <div class="flex items-center gap-4 bg-white/5 p-4 rounded-xl border border-white/10">
                <div class="w-12 h-12 rounded-lg bg-gold/20 flex items-center justify-center text-gold flex-shrink-0">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z"/></svg>
                </div>
                <div>
                    <h4 class="font-bold text-base text-gold">Transparent Plans</h4>
                    <p class="text-xs text-gray-300">Clear Terms & Secure Payment</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Terms Main Content -->
<section class="py-16 bg-cream">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="grid grid-cols-1 lg:grid-cols-4 gap-10">
            
            <!-- Sidebar Navigation -->
            <div class="lg:col-span-1">
                <div class="sticky top-28 bg-white p-6 rounded-2xl border border-gold/20 shadow-sm">
                    <h3 class="font-serif text-lg font-bold text-maroon mb-4 pb-3 border-b border-gold/20 flex items-center gap-2">
                        <svg class="w-5 h-5 text-gold" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h7"/></svg>
                        Sections
                    </h3>
                    <nav class="space-y-3 text-sm font-medium text-gray-600">
                        <a href="#eligibility" class="block toc-link">1. Eligibility Criteria</a>
                        <a href="#account-security" class="block toc-link">2. Registration & Account</a>
                        <a href="#code-conduct" class="block toc-link">3. Code of Conduct</a>
                        <a href="#verification" class="block toc-link">4. Verification & Authenticity</a>
                        <a href="#membership-payments" class="block toc-link">5. Membership & Payments</a>
                        <a href="#intellectual-property" class="block toc-link">6. Content & Copyright</a>
                        <a href="#termination" class="block toc-link">7. Account Termination</a>
                        <a href="#disclaimer-liability" class="block toc-link">8. Disclaimer & Liability</a>
                        <a href="#governing-law" class="block toc-link">9. Governing Law</a>
                        <a href="#contact" class="block toc-link">10. Contact Us</a>
                    </nav>
                </div>
            </div>

            <!-- Content Area -->
            <div class="lg:col-span-3 space-y-8">

                <!-- Section 1 -->
                <div id="eligibility" class="terms-card p-6 sm:p-8">
                    <div class="flex items-center gap-3 mb-4">
                        <span class="w-8 h-8 rounded-full bg-maroon text-white font-bold flex items-center justify-center text-sm">1</span>
                        <h2 class="font-serif text-2xl font-bold text-maroon">Eligibility Criteria</h2>
                    </div>
                    <p class="text-gray-700 leading-relaxed mb-4 text-sm">
                        To register as a member of BandhanHub or use this platform, you must meet the following legal eligibility criteria under the laws of India:
                    </p>
                    <ul class="space-y-3 text-gray-600 text-sm list-disc pl-5">
                        <li><strong>Minimum Legal Marriage Age:</strong> Female members must be at least 18 years of age, and male members must be at least 21 years of age.</li>
                        <li><strong>Marital Status:</strong> You must be legally competent to enter into a matrimonial bond (Single, Divorced with legal decree, Widowed, or Annulled).</li>
                        <li><strong>Pure Matrimonial Intent:</strong> BandhanHub is exclusively a matrimonial portal designed to facilitate solemn marriage alliances. It is <strong>NOT</strong> a casual dating, friendship, or commercial networking site.</li>
                        <li><strong>Legal Authority:</strong> If registering on behalf of a son, daughter, sibling, or relative, you warrant that you have explicit authorization to create and manage their profile.</li>
                    </ul>
                </div>

                <!-- Section 2 -->
                <div id="account-security" class="terms-card p-6 sm:p-8">
                    <div class="flex items-center gap-3 mb-4">
                        <span class="w-8 h-8 rounded-full bg-maroon text-white font-bold flex items-center justify-center text-sm">2</span>
                        <h2 class="font-serif text-2xl font-bold text-maroon">Registration & Account Security</h2>
                    </div>
                    <p class="text-gray-700 leading-relaxed text-sm mb-4">
                        You agree to provide true, accurate, current, and complete information during registration.
                    </p>
                    <ul class="space-y-3 text-gray-600 text-sm list-disc pl-5">
                        <li><strong>Account Confidentiality:</strong> You are responsible for maintaining the confidentiality of your login credentials (email, mobile OTP, and password).</li>
                        <li><strong>Single Account:</strong> Members may only create one active profile. Multiple duplicate profiles for the same individual are strictly prohibited.</li>
                        <li><strong>Unauthorized Access:</strong> You agree to notify BandhanHub immediately of any unauthorized access or security breach of your account.</li>
                    </ul>
                </div>

                <!-- Section 3 -->
                <div id="code-conduct" class="terms-card p-6 sm:p-8">
                    <div class="flex items-center gap-3 mb-4">
                        <span class="w-8 h-8 rounded-full bg-maroon text-white font-bold flex items-center justify-center text-sm">3</span>
                        <h2 class="font-serif text-2xl font-bold text-maroon">Code of Conduct & Prohibited Activities</h2>
                    </div>
                    <p class="text-gray-700 leading-relaxed text-sm mb-4">
                        All users must maintain dignity, respect, and honesty. The following actions will result in immediate profile suspension and potential legal action:
                    </p>
                    <div class="space-y-3 text-sm text-gray-700">
                        <div class="p-4 rounded-lg bg-red-50 border border-red-100 flex items-start gap-3">
                            <svg class="w-5 h-5 text-red-600 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                            <div>
                                <strong>Financial Requests / Scams:</strong> Asking for money, financial assistance, bank transfers, or loan guarantees from other members is strictly banned.
                            </div>
                        </div>
                        <div class="p-4 rounded-lg bg-red-50 border border-red-100 flex items-start gap-3">
                            <svg class="w-5 h-5 text-red-600 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                            <div>
                                <strong>Abusive / Harassing Behavior:</strong> Sending obscene, defamatory, racially offensive, sexually explicit, or abusive messages.
                            </div>
                        </div>
                        <div class="p-4 rounded-lg bg-red-50 border border-red-100 flex items-start gap-3">
                            <svg class="w-5 h-5 text-red-600 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                            <div>
                                <strong>Commercial Exploitation:</strong> Using member profiles to promote businesses, send spam links, or solicit commercial services.
                            </div>
                        </div>
                        <div class="p-4 rounded-lg bg-red-50 border border-red-100 flex items-start gap-3">
                            <svg class="w-5 h-5 text-red-600 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                            <div>
                                <strong>Child Sexual Abuse & Exploitation (CSAE / CSAM):</strong> BandhanHub - Matrimony enforces a strict zero-tolerance policy against Child Sexual Abuse and Exploitation (CSAE), Child Sexual Abuse Material (CSAM), grooming, or underage accounts (under 18). Violators are permanently banned and reported to law enforcement. <a href="{{ route('child-safety') }}" class="text-red-700 font-bold underline">Read Child Safety Standards</a>.
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Section 4 -->
                <div id="verification" class="terms-card p-6 sm:p-8">
                    <div class="flex items-center gap-3 mb-4">
                        <span class="w-8 h-8 rounded-full bg-maroon text-white font-bold flex items-center justify-center text-sm">4</span>
                        <h2 class="font-serif text-2xl font-bold text-maroon">Verification & Profile Authenticity</h2>
                    </div>
                    <p class="text-gray-700 leading-relaxed text-sm mb-3">
                        BandhanHub strives to maintain a genuine matchmaking community through mobile OTP verification and optional Government ID verification badges.
                    </p>
                    <p class="text-gray-700 leading-relaxed text-sm">
                        However, members are advised to perform independent background checks, family references, and due diligence before finalizing any matrimonial alliance. BandhanHub is not responsible for misrepresentations made by members.
                    </p>
                </div>

                <!-- Section 5 -->
                <div id="membership-payments" class="terms-card p-6 sm:p-8">
                    <div class="flex items-center gap-3 mb-4">
                        <span class="w-8 h-8 rounded-full bg-maroon text-white font-bold flex items-center justify-center text-sm">5</span>
                        <h2 class="font-serif text-2xl font-bold text-maroon">Membership, Payments & Refunds</h2>
                    </div>
                    <ul class="space-y-3 text-gray-600 text-sm list-disc pl-5">
                        <li><strong>Paid Subscriptions:</strong> Premium features (direct contact view, messaging, priority listing) require subscription purchase.</li>
                        <li><strong>Secure Transactions:</strong> All payments are processed through encrypted payment gateways (e.g. Razorpay). BandhanHub does not store your credit/debit card PINs or netbanking passwords.</li>
                        <li><strong>Refund Policy:</strong> Subscriptions are non-refundable once activated or once contact information has been accessed. Refund requests due to technical billing errors are evaluated on a case-by-case basis within 7 days of transaction.</li>
                    </ul>
                </div>

                <!-- Section 6 -->
                <div id="intellectual-property" class="terms-card p-6 sm:p-8">
                    <div class="flex items-center gap-3 mb-4">
                        <span class="w-8 h-8 rounded-full bg-maroon text-white font-bold flex items-center justify-center text-sm">6</span>
                        <h2 class="font-serif text-2xl font-bold text-maroon">Content & Intellectual Property</h2>
                    </div>
                    <p class="text-gray-700 leading-relaxed text-sm mb-3">
                        All brand assets, logos, design elements, algorithms, and website code belong exclusively to BandhanHub / Sai Group.
                    </p>
                    <p class="text-gray-700 leading-relaxed text-sm">
                        By uploading photos or profile data, you grant BandhanHub a non-exclusive, worldwide license to display and host your content for matrimonial purposes as per your privacy settings.
                    </p>
                </div>

                <!-- Section 7 -->
                <div id="termination" class="terms-card p-6 sm:p-8">
                    <div class="flex items-center gap-3 mb-4">
                        <span class="w-8 h-8 rounded-full bg-maroon text-white font-bold flex items-center justify-center text-sm">7</span>
                        <h2 class="font-serif text-2xl font-bold text-maroon">Account Termination</h2>
                    </div>
                    <p class="text-gray-700 leading-relaxed text-sm">
                        BandhanHub reserves the right to suspend or terminate any profile without prior notice if found violating these Terms, engaging in fraudulent behavior, or receiving multiple verified complaints from other members.
                    </p>
                </div>

                <!-- Section 8 -->
                <div id="disclaimer-liability" class="terms-card p-6 sm:p-8">
                    <div class="flex items-center gap-3 mb-4">
                        <span class="w-8 h-8 rounded-full bg-maroon text-white font-bold flex items-center justify-center text-sm">8</span>
                        <h2 class="font-serif text-2xl font-bold text-maroon">Limitation of Liability</h2>
                    </div>
                    <p class="text-gray-700 leading-relaxed text-sm">
                        BandhanHub acts as an online intermediary platform for matchmaking. We do not guarantee marriage outcome or compatibility. Under no circumstances shall BandhanHub, Sai Group, or its directors be liable for any indirect, incidental, or consequential damages resulting from user interactions.
                    </p>
                </div>

                <!-- Section 9 -->
                <div id="governing-law" class="terms-card p-6 sm:p-8">
                    <div class="flex items-center gap-3 mb-4">
                        <span class="w-8 h-8 rounded-full bg-maroon text-white font-bold flex items-center justify-center text-sm">9</span>
                        <h2 class="font-serif text-2xl font-bold text-maroon">Governing Law & Dispute Resolution</h2>
                    </div>
                    <p class="text-gray-700 leading-relaxed text-sm">
                        These Terms and Conditions are governed by and construed in accordance with the laws of India. Any legal proceedings or disputes arising out of these terms shall be subject to the exclusive jurisdiction of the courts situated in Uttar Pradesh, India.
                    </p>
                </div>

                <!-- Section 10: Contact Us -->
                <div id="contact" class="bg-gradient-to-r from-maroon to-[#5c0a1a] text-white p-8 rounded-2xl shadow-lg">
                    <h2 class="font-serif text-2xl font-bold text-gold mb-3">Questions Regarding Our Terms or Child Safety?</h2>
                    <p class="text-gray-200 text-sm mb-6 max-w-2xl">
                        If you have any questions regarding our Terms and Conditions, or need to report a safety or CSAE concern for <strong>BandhanHub - Matrimony</strong>, please contact our team (Developer & Grievance Officer: <strong>SAYYAD AMIR ISHRAT</strong>):
                    </p>
                    <div class="flex flex-wrap gap-4 text-sm">
                        <a href="{{ route('contact') }}" class="px-6 py-3 rounded-xl bg-gold text-maroon font-bold hover:bg-white transition-all shadow-md">
                            Contact Support
                        </a>
                        <a href="mailto:info@bandhanhub.in" class="px-6 py-3 rounded-xl bg-white/10 border border-white/20 text-white font-bold hover:bg-white/20 transition-all">
                            Email: info@bandhanhub.in
                        </a>
                        <a href="tel:+919118045094" class="px-6 py-3 rounded-xl bg-white/10 border border-white/20 text-white font-bold hover:bg-white/20 transition-all">
                            Phone: +91 9118045094
                        </a>
                        <a href="{{ route('child-safety') }}" class="px-6 py-3 rounded-xl bg-white/10 border border-white/20 text-gold font-bold hover:bg-white/20 transition-all">
                            Child Safety Standards
                        </a>
                    </div>
                </div>

            </div>
        </div>
    </div>
</section>
@endsection
