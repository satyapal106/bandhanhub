<!doctype html>
<html lang="en">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, height=device-height, initial-scale=1.0, maximum-scale=1.0" />
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" type="image/png" href="{{ asset('assets/favicon.png') }}">
    <link rel="shortcut icon" type="image/png" href="{{ asset('assets/favicon.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('assets/favicon.png') }}">
    <title>@yield('title', 'BandhanHub - Trusted Indian Matrimony & Matchmaking Service')</title>
    <meta name="description" content="@yield('meta_description', 'BandhanHub by Sai Group is a trusted Indian matrimonial platform helping individuals and families find verified, compatible life partners with complete privacy controls.')">
    <meta name="keywords" content="@yield('meta_keywords', 'BandhanHub, Indian matrimony, verified matrimony profiles, matchmaking India, Sai Group, marriage bureau, online shaadi')">
    <link rel="canonical" href="@yield('canonical', url()->current())">
    <meta name="robots" content="@yield('robots', 'index, follow')">
    <meta name="webmcp" content="enabled">
    <meta property="og:site_name" content="BandhanHub">
    <meta property="og:type" content="website">
    <meta property="og:title" content="@yield('title', 'BandhanHub - Trusted Indian Matrimony & Matchmaking Service')">
    <meta property="og:description" content="@yield('meta_description', 'BandhanHub by Sai Group is a trusted Indian matrimonial platform for verified profiles and lifelong relationships.')">
    <meta property="og:url" content="@yield('canonical', url()->current())">
    <meta property="og:image" content="{{ asset('assets/logo.png') }}">
    <meta name="twitter:card" content="summary_large_image">
    <link rel="sitemap" type="application/xml" title="Sitemap" href="{{ url('/sitemap.xml') }}">
    <link rel="alternate" type="text/markdown" title="LLMs Guide" href="{{ url('/llms.txt') }}">
    <link rel="mcp-server-card" type="application/json" href="{{ url('/.well-known/mcp/server-card.json') }}">
    @verbatim
    <script type="application/ld+json">
    {
      "@context": "https://schema.org",
      "@graph": [
        {
          "@type": "Organization",
          "@id": "https://bandhanhub.in/#organization",
          "name": "BandhanHub",
          "legalName": "Sai Group",
          "url": "https://bandhanhub.in",
          "logo": {
            "@type": "ImageObject",
            "url": "https://bandhanhub.in/assets/logo.png"
          },
          "email": "info@bandhanhub.in",
          "telephone": "+91-9118045094",
          "address": {
            "@type": "PostalAddress",
            "addressCountry": "IN"
          },
          "contactPoint": [
            {
              "@type": "ContactPoint",
              "telephone": "+91-9118045094",
              "email": "info@bandhanhub.in",
              "contactType": "customer service",
              "areaServed": "IN",
              "availableLanguage": ["English", "Hindi"]
            }
          ],
          "sameAs": [
            "https://play.google.com/store/apps/details?id=com.bandhanhub"
          ]
        },
        {
          "@type": "WebSite",
          "@id": "https://bandhanhub.in/#website",
          "url": "https://bandhanhub.in",
          "name": "BandhanHub",
          "publisher": {
            "@id": "https://bandhanhub.in/#organization"
          },
          "potentialAction": {
            "@type": "SearchAction",
            "target": "https://bandhanhub.in/search?q={search_term_string}",
            "query-input": "required name=search_term_string"
          }
        },
        {
          "@type": "Service",
          "@id": "https://bandhanhub.in/#service",
          "name": "BandhanHub Matrimonial Matchmaking Service",
          "serviceType": "Matrimonial and Matchmaking Service",
          "provider": {
            "@id": "https://bandhanhub.in/#organization"
          },
          "areaServed": {
            "@type": "Country",
            "name": "India"
          },
          "url": "https://bandhanhub.in/membership"
        },
        {
          "@type": "MobileApplication",
          "@id": "https://bandhanhub.in/#android-app",
          "name": "BandhanHub",
          "operatingSystem": "ANDROID",
          "applicationCategory": "LifestyleApplication",
          "downloadUrl": "https://play.google.com/store/apps/details?id=com.bandhanhub",
          "publisher": {
            "@id": "https://bandhanhub.in/#organization"
          }
        }
      ]
    }
    </script>
    @endverbatim
    @php
        $pageUrl = trim($__env->yieldContent('canonical', url()->current()));
        $pageTitle = trim($__env->yieldContent('title', 'BandhanHub - Trusted Indian Matrimony & Matchmaking Service'));
        $pageDescription = trim($__env->yieldContent('meta_description', 'BandhanHub by Sai Group is a trusted Indian matrimonial platform helping individuals and families find verified, compatible life partners with complete privacy controls.'));
        $schemaType = trim($__env->yieldContent('schema_type', 'WebPage'));
        $isHomePage = rtrim($pageUrl, '/') === rtrim(url('/'), '/');
        $breadcrumbs = [
            ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => url('/')],
        ];
        if (!$isHomePage) {
            $breadcrumbs[] = ['@type' => 'ListItem', 'position' => 2, 'name' => $pageTitle, 'item' => $pageUrl];
        }
        $pageSchema = [
            '@context' => 'https://schema.org',
            '@graph' => [
                [
                    '@type' => $schemaType,
                    '@id' => $pageUrl . '#webpage',
                    'url' => $pageUrl,
                    'name' => $pageTitle,
                    'description' => $pageDescription,
                    'inLanguage' => 'en-IN',
                    'isPartOf' => ['@id' => 'https://bandhanhub.in/#website'],
                    'about' => ['@id' => 'https://bandhanhub.in/#organization'],
                ],
                [
                    '@type' => 'BreadcrumbList',
                    '@id' => $pageUrl . '#breadcrumb',
                    'itemListElement' => $breadcrumbs,
                ],
            ],
        ];
    @endphp
    <script type="application/ld+json">{!! json_encode($pageSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
    @stack('schema')
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Inter:wght@400;500;600;700&family=Playfair+Display:ital,wght@0,600;0,700;1,600&display=swap" rel="stylesheet" />
    <link href="{{ asset('assets/css/style.css') }}" rel="stylesheet" />
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        maroon: "#8d1329",
                        gold: "#c89b3c",
                        cream: "#faf7f2",
                        darkgray: "#2f2f2f",
                    },
                    fontFamily: {
                        serif: ["Playfair Display", "serif"],
                        sans: ["Inter", "sans-serif"],
                    },
                },
            },
        };
    </script>


    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    @yield('styles')
</head>

<body class="bg-cream text-darkgray overflow-x-hidden">
    <!-- 1. STICKY HEADER/NAVBAR -->
    @include('components.header')


    @yield('content')

    <!-- 14. FOOTER -->
    @include('components.footer')

    <!-- Back to Top Button -->
    <button id="backToTop"
        class="fixed bottom-6 right-6 w-12 h-12 rounded-full bg-maroon text-white shadow-lg flex items-center justify-center opacity-0 pointer-events-none transition-all duration-300 hover:bg-gold z-50">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 10l7-7m0 0l7 7m-7-7v18" />
        </svg>
    </button>

    <script src="{{ asset('assets/js/myscript.js') }}"></script>

    <script>
        (function () {
            var apiBase = "{{ url('/api/v1') }}";
            var safeJsonFetch = function (path) {
                return fetch(apiBase + path, { headers: { 'Accept': 'application/json' } })
                    .then(function (res) { return res.json(); });
            };
            var tools = [
                {
                    name: 'get_membership_plans',
                    description: 'Fetch available BandhanHub membership plans, pricing, and features.',
                    inputSchema: { type: 'object', properties: {} },
                    execute: function () {
                        return safeJsonFetch('/plans').then(function (data) {
                            return { content: [{ type: 'text', text: JSON.stringify(data) }] };
                        });
                    }
                },
                {
                    name: 'get_faqs',
                    description: 'Fetch public frequently asked questions for BandhanHub.',
                    inputSchema: { type: 'object', properties: {} },
                    execute: function () {
                        return safeJsonFetch('/faqs').then(function (data) {
                            return { content: [{ type: 'text', text: JSON.stringify(data) }] };
                        });
                    }
                },
                {
                    name: 'get_contact_info',
                    description: 'Get official BandhanHub support phone, email, and public page links.',
                    inputSchema: { type: 'object', properties: {} },
                    execute: function () {
                        return Promise.resolve({
                            content: [{
                                type: 'text',
                                text: JSON.stringify({
                                    name: 'BandhanHub',
                                    operator: 'Sai Group',
                                    phone: '+91-9118045094',
                                    email: 'info@bandhanhub.in',
                                    website: 'https://bandhanhub.in',
                                    android_app: 'https://play.google.com/store/apps/details?id=com.bandhanhub'
                                })
                            }]
                        });
                    }
                }
            ];

            var registered = false;
            function registerWebMcpTools() {
                if (registered) return;
                var mc = (typeof navigator !== 'undefined' && navigator.modelContext)
                    || (typeof document !== 'undefined' && document.modelContext);
                if (!mc) return;

                try {
                    if (typeof mc.registerTool === 'function') {
                        tools.forEach(function (tool) { mc.registerTool(tool); });
                        registered = true;
                    } else if (typeof mc.provideContext === 'function') {
                        mc.provideContext({ tools: tools });
                        registered = true;
                    }
                } catch (e) {}
            }

            registerWebMcpTools();
            if (typeof document !== 'undefined') {
                document.addEventListener('DOMContentLoaded', registerWebMcpTools);
            }
            if (typeof window !== 'undefined') {
                window.addEventListener('load', registerWebMcpTools);
            }
        })();
    </script>

    @yield('scripts')
</body>

</html>
