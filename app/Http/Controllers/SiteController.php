<?php

namespace App\Http\Controllers;

use App\Models\Lead;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class SiteController extends Controller
{
    public function home(): View
    {
        return view('site.home', [
            'plans' => config('qcomos.plans'),
            'faqs' => array_slice($this->faqs(), 0, 5),
        ]);
    }

    public function pricing(): View
    {
        return view('site.pricing', ['plans' => config('qcomos.plans')]);
    }

    public function feature(string $product): View
    {
        abort_unless(in_array($product, ['adpilot', 'reconpilot', 'managed-reconciliation'], true), 404);

        return view('site.features.'.$product);
    }

    public function faq(): View
    {
        return view('site.faq', ['faqs' => $this->faqs()]);
    }

    public function contact(): View
    {
        return view('site.contact');
    }

    public function submitContact(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:160'],
            'phone' => ['nullable', 'string', 'max:30'],
            'company' => ['nullable', 'string', 'max:160'],
            'interest' => ['required', 'in:demo,pricing,managed_service,partnership'],
            'message' => ['nullable', 'string', 'max:2000'],
        ]);

        Lead::create($data + ['source_page' => 'contact']);

        return redirect()->route('site.contact')->with('status', 'Thanks! Our team will reach out within one business day.');
    }

    public function blogIndex(): View
    {
        return view('site.blog.index', ['posts' => config('blog.posts')]);
    }

    public function blogPost(string $slug): View
    {
        $post = config('blog.posts.'.$slug);
        abort_unless($post && view()->exists('site.blog.posts.'.$slug), 404);

        return view('site.blog.posts.'.$slug, ['meta' => $post, 'slug' => $slug]);
    }

    public function robots(): Response
    {
        $body = implode("\n", [
            'User-agent: *',
            'Allow: /',
            'Disallow: /app/',
            'Disallow: /superadmin/',
            'Disallow: /login',
            'Disallow: /register',
            '',
            'Sitemap: '.route('site.sitemap'),
            '',
        ]);

        return response($body, 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }

    public function sitemap(): Response
    {
        $urls = [
            ['loc' => route('site.home'), 'priority' => '1.0'],
            ['loc' => route('site.pricing'), 'priority' => '0.9'],
            ['loc' => route('site.feature', 'adpilot'), 'priority' => '0.8'],
            ['loc' => route('site.feature', 'reconpilot'), 'priority' => '0.8'],
            ['loc' => route('site.feature', 'managed-reconciliation'), 'priority' => '0.8'],
            ['loc' => route('site.faq'), 'priority' => '0.7'],
            ['loc' => route('site.blog'), 'priority' => '0.7'],
            ['loc' => route('site.contact'), 'priority' => '0.6'],
            ['loc' => route('register'), 'priority' => '0.6'],
        ];

        foreach (config('blog.posts') as $slug => $post) {
            $urls[] = ['loc' => route('site.blog.post', $slug), 'priority' => '0.6', 'lastmod' => $post['updated_at']];
        }

        return response()
            ->view('site.sitemap', ['urls' => $urls])
            ->header('Content-Type', 'application/xml');
    }

    /**
     * Shared FAQ data — single source for the FAQ page and the homepage
     * FAQPage JSON-LD (answer-engine optimisation).
     */
    public function faqs(): array
    {
        return [
            ['q' => 'What is QcomOS?', 'a' => 'QcomOS is a growth platform for brands selling on quick-commerce. It combines Blinkit ads automation, settlement reconciliation and a fully managed reconciliation service, so brands grow sales and never lose money to settlement errors.'],
            ['q' => 'Which quick-commerce platforms does QcomOS support?', 'a' => 'Blinkit campaign management is fully connected today. Settlement reconciliation is available for Blinkit, Zepto and Swiggy Instamart, with more platform connections planned.'],
            ['q' => 'What do I need to connect my Blinkit account?', 'a' => 'You will need the access key from your Blinkit Brands account. Paste it once in QcomOS; the key is stored securely and is never shown again.'],

            ['q' => 'How does Blinkit ads automation work?', 'a' => 'Connect your Blinkit account once. QcomOS brings your campaigns into one dashboard, lets you pause or repeat campaigns in a few clicks, and follows the spending limits you set for automated changes.'],
            ['q' => 'What is managed reconciliation?', 'a' => 'A done-for-you service: our operations team imports your settlements, matches every order line to payouts, investigates mismatches, files claims on brand portals and follows up until the money is recovered. You get an audit-ready evidence pack each period.'],
            ['q' => 'How much money can reconciliation recover?', 'a' => 'Brands typically find 2–7% of quick-commerce revenue leaking through short settlements, commission overcharges and missed returns. Most recoveries land within 15–45 days of filing.'],
            ['q' => 'Is my Blinkit access key safe with QcomOS?', 'a' => 'Yes. Your access key is encrypted, never displayed after setup, and used only for the campaign actions and automation you enable.'],
            ['q' => 'Can my brand team use QcomOS without specialist help?', 'a' => 'Yes. Setup takes a few minutes, the dashboards use plain business language, and our team is here to help you get started. There is nothing to install.'],
            ['q' => 'What does QcomOS cost?', 'a' => 'Plans start free for early brands and scale from ₹24,999/month for growing brands. Managed reconciliation is priced separately with a monthly fee plus a small percentage of recovered amounts — you only pay a success fee when we recover money.'],
            ['q' => 'Can agencies use QcomOS for multiple brands?', 'a' => 'Yes. The Agency plan supports up to 25 brand workspaces under one login, with per-brand permissions, consolidated reporting and white-label options.'],
            ['q' => 'How do I get started?', 'a' => 'Start a free 14-day trial, connect your Blinkit key, and your campaigns appear in under a minute. For managed reconciliation, book a call and we will scope your first settlement period within one business day.'],
        ];
    }
}
