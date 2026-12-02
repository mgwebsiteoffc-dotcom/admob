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

    public function solutions(): View
    {
        return view('site.solutions.index', ['solutions' => config('solutions.pages')]);
    }

    public function solution(string $slug): View
    {
        $solution = config('solutions.pages.'.$slug);
        abort_unless($solution, 404);

        return view('site.solutions.show', ['solution' => $solution, 'slug' => $slug]);
    }

    public function trust(): View
    {
        return view('site.trust');
    }

    public function feature(string $product): View
    {
        abort_unless(in_array($product, ['adpilot', 'salespilot', 'reconpilot', 'managed-reconciliation'], true), 404);

        return view('site.features.'.$product);
    }

    public function faq(): View
    {
        return view('site.faq', ['faqs' => $this->faqs()]);
    }

    public function contact(Request $request): View
    {
        $allowedInterests = ['demo', 'adpilot', 'salespilot', 'reconpilot', 'pricing', 'managed_service', 'partnership'];
        $interest = $request->query('interest');

        return view('site.contact', [
            'selectedInterest' => in_array($interest, $allowedInterests, true) ? $interest : 'demo',
        ]);
    }

    public function submitContact(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:160'],
            'phone' => ['nullable', 'string', 'max:30'],
            'company' => ['nullable', 'string', 'max:160'],
            'selling_platforms' => ['nullable', 'array', 'max:5'],
            'selling_platforms.*' => ['string', 'in:blinkit,zepto,instamart,bigbasket,other'],
            'monthly_revenue_range' => ['nullable', 'in:under_10l,10l_50l,50l_2cr,2cr_10cr,over_10cr,prefer_not_to_say'],
            'interest' => ['required', 'in:demo,adpilot,salespilot,reconpilot,pricing,managed_service,partnership'],
            'call_requested' => ['nullable', 'boolean'],
            'preferred_call_date' => ['nullable', 'required_if:call_requested,1', 'date', 'after_or_equal:today'],
            'preferred_call_slot' => ['nullable', 'required_if:call_requested,1', 'in:10:00-12:00,12:00-14:00,14:00-16:00,16:00-18:00'],
            'message' => ['nullable', 'string', 'max:2000'],
        ]);

        $data['call_requested'] = $request->boolean('call_requested');
        if (! $data['call_requested']) {
            $data['preferred_call_date'] = null;
            $data['preferred_call_slot'] = null;
        }
        Lead::create($data + ['source_page' => 'contact']);

        $message = $data['call_requested']
            ? 'Thanks — we received your call request. Our team will confirm your preferred time within one business day.'
            : 'Thanks! Our team will reach out within one business day.';

        return redirect()->route('site.contact')->with('status', $message);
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
            ['loc' => route('site.solutions.index'), 'priority' => '0.9'],
            ['loc' => route('site.solutions.show', 'blinkit-campaign-management'), 'priority' => '0.8'],
            ['loc' => route('site.solutions.show', 'quick-commerce-sales-analytics'), 'priority' => '0.8'],
            ['loc' => route('site.solutions.show', 'quick-commerce-settlement-reconciliation'), 'priority' => '0.8'],
            ['loc' => route('site.trust'), 'priority' => '0.7'],
            ['loc' => route('site.feature', 'adpilot'), 'priority' => '0.8'],
            ['loc' => route('site.feature', 'salespilot'), 'priority' => '0.8'],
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
            ['q' => 'What is QcomOS?', 'a' => 'QcomOS provides workflow tools for quick-commerce brand teams: supported Blinkit campaign management, sales reporting from uploaded CSVs, settlement variance review from uploaded files, and managed reconciliation engagements scoped separately.'],
            ['q' => 'Which quick-commerce platforms does QcomOS support?', 'a' => 'AdPilot connects to the Blinkit advertiser API for supported campaign workflows. SalesPilot and ReconPilot currently work from files uploaded by your team; the platform name selected for a settlement file does not imply a live marketplace connection. Contact us to confirm the workflow for your exports.'],
            ['q' => 'What does SalesPilot do?', 'a' => 'SalesPilot turns your uploaded sales CSV into a dashboard of sales value and units by product, city, category and date. You can filter results, compare periods and download grouped reports.'],
            ['q' => 'How do I schedule a call with QcomOS?', 'a' => 'Use the enquiry form to choose a preferred date and time window in India Standard Time. Our team will confirm availability by email within one business day; the requested slot is not booked until confirmed.'],
            ['q' => 'What do I need to connect my Blinkit account?', 'a' => 'An authorized user needs the Blinkit Brands API key and advertiser-specific endpoint. QcomOS validates the connection and stores the key encrypted; it is not shown again in the application UI.'],

            ['q' => 'How does Blinkit campaign management work?', 'a' => 'Connect a Blinkit advertiser account, refresh campaign and catalogue data, review supported campaign workflows, and make account-enabled changes from AdPilot. Campaign types and approval are controlled by Blinkit; QcomOS does not guarantee delivery or performance.'],
            ['q' => 'What is managed reconciliation?', 'a' => 'A managed engagement may help with reconciliation operations, but the scope is agreed separately. Confirm source files, covered platforms, claim responsibilities, reporting, fees and exclusions in writing before work begins.'],
            ['q' => 'How much money can reconciliation recover?', 'a' => 'There is no reliable recovery percentage that applies to every brand. Recoverable amounts depend on the source files, contract terms, order history, platform policy and claim decisions. QcomOS does not guarantee acceptance or recovery.'],
            ['q' => 'Is my Blinkit access key safe with QcomOS?', 'a' => 'The Blinkit access key is encrypted when saved and hidden from the application UI after setup. It is used by supported Blinkit advertiser workflows; QcomOS automation rules do not currently apply actions to campaigns automatically.'],
            ['q' => 'Does QcomOS require a direct connection to every marketplace?', 'a' => 'No. Blinkit campaign actions use the Blinkit advertiser API when the account supports them. Sales and settlement workflows currently start with files your team uploads. The source and freshness of each dataset should be checked before making decisions.'],
            ['q' => 'Does QcomOS guarantee higher ROAS or recovered money?', 'a' => 'No. QcomOS helps teams organize campaign actions and investigate settlement differences. Sales, campaign delivery and claim recovery depend on marketplace decisions, source data, inventory, margins and business execution.'],
            ['q' => 'What security information does QcomOS publish?', 'a' => 'QcomOS encrypts saved Blinkit access keys and applies organization and workspace access controls. Contact the team for current security and deployment documentation; do not infer a third-party certification unless it is explicitly documented.'],
            ['q' => 'Can my brand team use QcomOS without specialist help?', 'a' => 'QcomOS is designed for brand, media and finance teams. The contact form can route questions to a product walkthrough, pricing discussion or managed-service scoping call.'],

            ['q' => 'What does QcomOS cost?', 'a' => 'The pricing page lists configured QcomOS plans, including Incubator, AdPilot Growth and Scale, Agency, ReconPilot Starter and ReconPilot Managed. Check the current plan card for price, workspace, seat and product limits, and confirm billing terms before purchase.'],
            ['q' => 'How is the managed reconciliation service priced?', 'a' => 'The managed service is scoped after reviewing your platform mix, file sources and volume. Contact QcomOS for a written scope and commercial terms; do not assume a recovery amount or fee before that agreement.'],

            ['q' => 'Can agencies use QcomOS for multiple brands?', 'a' => 'The Agency plan is configured for up to 25 brand workspaces. See the current pricing card for included products and limits; contact QcomOS to confirm fit for your operating model.'],
            ['q' => 'How do I get started?', 'a' => 'Create an account to explore the QcomOS workspace, or request a walkthrough for a specific product. AdPilot requires a Blinkit advertiser connection for supported API workflows; SalesPilot and ReconPilot use files uploaded by your team. Managed-service availability and scope are discussed separately.'],
        ];
    }
}
