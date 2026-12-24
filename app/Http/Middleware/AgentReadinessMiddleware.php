<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AgentReadinessMiddleware
{
    private const LINK_HEADER = '</llms.txt>; rel="llms-txt"; type="text/markdown", </sitemap.xml>; rel="sitemap"; type="application/xml", </.well-known/mcp/server-card.json>; rel="mcp-server-card"; type="application/json"';

    private const PUBLIC_MARKDOWN_PAGES = [
        ''                      => ['title' => 'BandhanHub - Trusted Indian Matrimony Platform', 'summary' => 'Verified Indian matrimonial matchmaking service by Sai Group connecting individuals and families with privacy-first controls.'],
        'about'                 => ['title' => 'About BandhanHub', 'summary' => 'BandhanHub is operated by Sai Group to deliver authentic, privacy-first matrimonial matchmaking across India.'],
        'contact'               => ['title' => 'Contact BandhanHub', 'summary' => 'Reach BandhanHub customer support via phone (+91-9118045094) or email (info@bandhanhub.in).'],
        'membership'            => ['title' => 'BandhanHub Membership Plans', 'summary' => 'Compare Free, Silver, Gold, and Platinum membership tiers with direct contact sharing and unlimited messaging.'],
        'success-stories'       => ['title' => 'BandhanHub Success Stories', 'summary' => 'Read stories from happy couples who found their life partner on BandhanHub.'],
        'faq'                   => ['title' => 'BandhanHub FAQs', 'summary' => 'Answers to common questions about registration, verification, privacy controls, and subscriptions.'],
        'help'                  => ['title' => 'BandhanHub Help & Support', 'summary' => 'Customer support resources, ticket filing, and safety guidelines for BandhanHub members.'],
        'privacy-policy'        => ['title' => 'BandhanHub Privacy Policy', 'summary' => 'Details on data collection, profile visibility controls, photo privacy, and user rights on BandhanHub.'],
        'terms'                 => ['title' => 'BandhanHub Terms & Conditions', 'summary' => 'Eligibility requirements (18+ legal marriage age), acceptable conduct, and subscription terms.'],
        'child-safety-standards'=> ['title' => 'BandhanHub Child Safety Standards', 'summary' => 'Zero-tolerance Child Sexual Abuse and Exploitation (CSAE) policy and urgent reporting at info@bandhanhub.in.'],
        'search'                => ['title' => 'Search Matches on BandhanHub', 'summary' => 'Browse verified matrimonial profiles filtered by age, religion, community, city, and profession.'],
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $path = trim($request->path(), '/');

        if ($request->isMethod('GET') && array_key_exists($path, self::PUBLIC_MARKDOWN_PAGES)) {
            $accept = strtolower((string) $request->header('Accept', ''));
            $wantsMarkdown = str_contains($accept, 'text/markdown') || str_contains($accept, 'text/x-markdown');
            $prefersHtml = str_contains($accept, 'text/html') && strpos($accept, 'text/html') < strpos($accept, 'markdown');

            if ($wantsMarkdown && !$prefersHtml) {
                $page = self::PUBLIC_MARKDOWN_PAGES[$path];
                $canonicalUrl = url($path === '' ? '/' : '/' . $path);
                $markdown = "# {$page['title']}\n\n"
                    . "{$page['summary']}\n\n"
                    . "- **Canonical URL**: {$canonicalUrl}\n"
                    . "- **Support Email**: info@bandhanhub.in\n"
                    . "- **Support Phone**: +91-9118045094\n"
                    . "- **Android App**: https://play.google.com/store/apps/details?id=com.bandhanhub\n\n"
                    . "## Machine-Readable Resources\n\n"
                    . "- [LLMs Guide](" . url('/llms.txt') . ")\n"
                    . "- [MCP Server Card](" . url('/.well-known/mcp/server-card.json') . ")\n"
                    . "- [XML Sitemap](" . url('/sitemap.xml') . ")\n";

                return response($markdown, 200, [
                    'Content-Type' => 'text/markdown; charset=utf-8',
                    'Vary'         => 'Accept',
                    'Link'         => self::LINK_HEADER,
                ]);
            }
        }

        $response = $next($request);

        if ($request->isMethod('GET') && array_key_exists($path, self::PUBLIC_MARKDOWN_PAGES)) {
            $response->headers->set('Link', self::LINK_HEADER);
            $response->headers->set('Vary', 'Accept', false);
        }

        return $response;
    }
}
