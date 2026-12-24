@extends('layouts.app')

@section('title', 'Contact BandhanHub - Customer Support & Helpdesk')
@section('meta_description', 'Contact BandhanHub support by Sai Group at info@bandhanhub.in or +91-9118045094 for membership queries, profile verification, and assistance.')
@section('meta_keywords', 'Contact BandhanHub, BandhanHub customer care, BandhanHub helpline number, Sai Group matrimony support, info@bandhanhub.in')
@section('schema_type', 'ContactPage')

@section('content')
    <!-- Hero Section -->
    <section class="pt-28 pb-8 px-4 text-center max-w-4xl mx-auto">
        <span
            class="inline-block bg-gold/15 text-gold text-xs font-bold px-4 py-1.5 rounded-full uppercase tracking-widest mb-4 animate-fadeInUp">Get
            In Touch</span>
        <h1 class="font-serif text-4xl sm:text-5xl lg:text-6xl font-bold text-maroon mb-6 animate-fadeInUp"
            style="animation-delay: 0.1s">
            We'd Love to <span class="gold-gradient-text">Hear From You</span>
        </h1>
        <p class="text-gray-500 text-lg max-w-xl mx-auto animate-fadeInUp" style="animation-delay: 0.2s">
            Have a question about our services? Need help with your profile? Our
            team is here to assist you on your journey to finding your perfect
            match.
        </p>
    </section>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pb-20">
        <div class="grid grid-cols-1 lg:grid-cols-5 gap-8 lg:gap-12">
            <!-- Left: Contact Info -->
            <div class="lg:col-span-2 space-y-6 animate-slideInRight">
                <!-- Contact Cards -->
                <div class="contact-card bg-white rounded-2xl shadow-sm border border-gold/10 p-6">
                    <div class="flex items-start gap-4">
                        <div class="w-12 h-12 rounded-xl bg-gold/10 flex items-center justify-center flex-shrink-0">
                            <svg class="w-6 h-6 text-gold" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z" />
                            </svg>
                        </div>
                        <div>
                            <h3 class="font-serif text-lg font-bold text-maroon mb-2">
                                Phone & Email
                            </h3>
                            <p class="text-gray-600 text-sm mb-1">
                                <a href="tel:+919118045094" class="hover:text-maroon transition-colors">+91 9118045094</a>
                            </p>
                            <p class="text-gray-600 text-sm">
                                <a href="mailto:info@bandhanhub.in" class="hover:text-maroon transition-colors">info@bandhanhub.in</a>
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Social Media -->
                <div class="bg-white rounded-2xl shadow-sm border border-gold/10 p-6">
                    <h3 class="font-serif text-lg font-bold text-maroon mb-4">
                        Connect With Us
                    </h3>
                    <div class="flex gap-4">
                        <a href="#"
                            class="social-btn w-12 h-12 rounded-xl bg-blue-600 flex items-center justify-center text-white hover:bg-blue-700">
                            <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24">
                                <path
                                    d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z" />
                            </svg>
                        </a>
                        <a href="#"
                            class="social-btn w-12 h-12 rounded-xl bg-pink-600 flex items-center justify-center text-white hover:bg-pink-700">
                            <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24">
                                <path
                                    d="M12 2.163c3.204 0 3.584.012 4.85.07 3.252.148 4.771 1.691 4.919 4.919.058 1.265.069 1.645.069 4.849 0 3.205-.012 3.584-.069 4.849-.149 3.225-1.664 4.771-4.919 4.919-1.266.058-1.644.07-4.85.07-3.204 0-3.584-.012-4.849-.07-3.26-.149-4.771-1.699-4.919-4.92-.058-1.265-.07-1.644-.07-4.849 0-3.204.013-3.583.07-4.849.149-3.227 1.664-4.771 4.919-4.919 1.266-.057 1.645-.069 4.849-.069zM12 0C8.741 0 8.333.014 7.053.072 2.695.272.273 2.69.073 7.052.014 8.333 0 8.741 0 12c0 3.259.014 3.668.072 4.948.2 4.358 2.618 6.78 6.98 6.98C8.333 23.986 8.741 24 12 24c3.259 0 3.668-.014 4.948-.072 4.354-.2 6.782-2.618 6.979-6.98.059-1.28.073-1.689.073-4.948 0-3.259-.014-3.667-.072-4.947-.196-4.354-2.617-6.78-6.979-6.98C15.668.014 15.259 0 12 0zm0 5.838a6.162 6.162 0 100 12.324 6.162 6.162 0 000-12.324zM12 16a4 4 0 110-8 4 4 0 010 8zm6.406-11.845a1.44 1.44 0 100 2.881 1.44 1.44 0 000-2.881z" />
                            </svg>
                        </a>
                    </div>
                </div>
            </div>

            <!-- Right: Contact Form -->
            <div class="lg:col-span-3 animate-fadeInUp" style="animation-delay: 0.2s">
                <div class="bg-white rounded-2xl shadow-md border border-gold/15 p-5 sm:p-6">
                    <div class="mb-4">
                        <h2 class="font-serif text-xl sm:text-2xl font-bold text-maroon mb-1">
                            Send Us a Message
                        </h2>
                        <p class="text-gray-500 text-xs sm:text-sm">
                            Fill out the form below and our team will get back to you within 24 hours.
                        </p>
                    </div>

                    <form id="contactForm" class="space-y-4">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-semibold text-darkgray mb-1.5">Full Name <span
                                        class="text-maroon">*</span></label>
                                <input type="text" id="name" placeholder="Enter your full name"
                                    class="input-field w-full px-3.5 py-2.5 rounded-xl border border-gray-200 text-darkgray placeholder-gray-400 text-sm"
                                    required />
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-darkgray mb-1.5">Email Address <span
                                        class="text-maroon">*</span></label>
                                <input type="email" id="email" placeholder="Enter your email"
                                    class="input-field w-full px-3.5 py-2.5 rounded-xl border border-gray-200 text-darkgray placeholder-gray-400 text-sm"
                                    required />
                            </div>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-semibold text-darkgray mb-1.5">Phone Number</label>
                                <div class="flex">
                                    <span
                                        class="inline-flex items-center px-3 rounded-l-xl border border-r-0 border-gray-200 bg-gray-50 text-xs font-medium text-gray-600">+91</span>
                                    <input type="tel" id="phone" placeholder="Enter mobile number"
                                        class="input-field w-full px-3.5 py-2.5 rounded-r-xl border border-gray-200 text-darkgray placeholder-gray-400 text-sm" />
                                </div>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-darkgray mb-1.5">Subject <span
                                        class="text-maroon">*</span></label>
                                <select id="subject"
                                    class="input-field w-full px-3.5 py-2.5 rounded-xl border border-gray-200 text-darkgray text-sm bg-white"
                                    required>
                                    <option value="">Select a topic</option>
                                    <option value="general">General Inquiry</option>
                                    <option value="profile">Profile Related</option>
                                    <option value="payment">Payment Issue</option>
                                    <option value="complaint">Complaint</option>
                                    <option value="partnership">Business Partnership</option>
                                </select>
                            </div>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-darkgray mb-1.5">Message <span
                                    class="text-maroon">*</span></label>
                            <textarea id="message" rows="3" placeholder="How can we help you?"
                                class="input-field w-full px-3.5 py-2.5 rounded-xl border border-gray-200 text-darkgray placeholder-gray-400 text-sm resize-none"
                                required></textarea>
                        </div>
                        <button type="submit" id="submitBtn"
                            class="btn-primary w-full text-white font-bold py-3 rounded-xl shadow-md flex items-center justify-center gap-2 text-sm">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8" />
                            </svg>
                            <span id="submitText">Send Message</span>
                            <svg id="submitSpinner" class="w-4 h-4 animate-spin hidden" fill="none"
                                viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor"
                                    stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor"
                                    d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z">
                                </path>
                            </svg>
                        </button>
                    </form>

                    <!-- Success Message -->
                    <div id="successMsg"
                        class="hidden mt-6 bg-green-50 border border-green-200 rounded-xl p-4 text-center">
                        <svg class="w-8 h-8 text-green-500 mx-auto mb-2" fill="none" stroke="currentColor"
                            viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <h4 class="font-semibold text-green-800">
                            Message Sent Successfully!
                        </h4>
                        <p class="text-sm text-green-600 mt-1">
                            We'll get back to you within 24 hours.
                        </p>
                    </div>
                </div>
            </div>
        </div>

        <!-- FAQ Quick Links -->
        <section class="mt-16 animate-fadeInUp" style="animation-delay: 0.5s">
            <div class="bg-gradient-to-r from-maroon to-darkgray rounded-2xl p-8 lg:p-12 relative overflow-hidden">
                <div class="pattern-overlay absolute inset-0 opacity-10"></div>
                <div class="relative z-10">
                    <h2 class="font-serif text-2xl sm:text-3xl font-bold text-white mb-4">
                        Frequently Asked Questions
                    </h2>
                    <p class="text-white/70 mb-8 max-w-lg">
                        Can't find what you're looking for? Check our FAQ section or
                        contact us directly.
                    </p>
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                        <a href="{{ route('register') }}"
                            class="bg-white/10 backdrop-blur-sm rounded-xl p-4 hover:bg-white/20 transition-colors border border-white/10">
                            <h4 class="font-semibold text-white text-sm mb-1">
                                How to create a profile?
                            </h4>
                            <p class="text-white/50 text-xs">
                                Learn the steps to register and set up your profile
                            </p>
                        </a>
                        <a href="{{ auth()->check() ? route('subscription.index') : route('membership') }}"
                            class="bg-white/10 backdrop-blur-sm rounded-xl p-4 hover:bg-white/20 transition-colors border border-white/10">
                            <h4 class="font-semibold text-white text-sm mb-1">
                                Membership plans
                            </h4>
                            <p class="text-white/50 text-xs">
                                Explore our premium membership options
                            </p>
                        </a>
                        <a href="{{ route('privacy') }}"
                            class="bg-white/10 backdrop-blur-sm rounded-xl p-4 hover:bg-white/20 transition-colors border border-white/10">
                            <h4 class="font-semibold text-white text-sm mb-1">
                                Privacy & security
                            </h4>
                            <p class="text-white/50 text-xs">
                                How we protect your personal information
                            </p>
                        </a>
                        <a href="{{ route('child-safety') }}"
                            class="bg-white/10 backdrop-blur-sm rounded-xl p-4 hover:bg-white/20 transition-colors border border-white/10">
                            <h4 class="font-semibold text-white text-sm mb-1">
                                Child Safety Standards
                            </h4>
                            <p class="text-white/50 text-xs">
                                Zero-tolerance CSAE policy & safety contact
                            </p>
                        </a>
                    </div>
                </div>
            </div>
        </section>
    </div>
@endsection

@section('scripts')
<script>
    document.getElementById('contactForm')?.addEventListener('submit', async function (e) {
        e.preventDefault();
        const form = this;
        const submitBtn = document.getElementById('submitBtn');
        const submitText = document.getElementById('submitText');
        const submitSpinner = document.getElementById('submitSpinner');
        const successMsg = document.getElementById('successMsg');

        submitBtn.disabled = true;
        submitText.textContent = 'Sending...';
        submitSpinner.classList.remove('hidden');
        successMsg.classList.add('hidden');

        try {
            const response = await fetch('{{ url('/api/v1/contact') }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json'
                },
                body: JSON.stringify({
                    name: document.getElementById('name').value.trim(),
                    email: document.getElementById('email').value.trim(),
                    phone: document.getElementById('phone').value.trim(),
                    subject: document.getElementById('subject').value,
                    message: document.getElementById('message').value.trim()
                })
            });

            if (response.ok) {
                form.reset();
                successMsg.classList.remove('hidden');
            }
        } catch (err) {
            console.error(err);
        } finally {
            submitBtn.disabled = false;
            submitText.textContent = 'Send Message';
            submitSpinner.classList.add('hidden');
        }
    });
</script>
@endsection
