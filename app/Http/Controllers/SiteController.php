<?php

namespace App\Http\Controllers;

use App\Models\BlogPost;
use App\Models\Lead;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class SiteController extends Controller
{
    public function home(): View
    {
        return view('site.home', [
            'plans' => config('qcomos.plans'),
            'faqs' => array_slice($this->faqs(), 0, 5),
            'latestPosts' => $this->publishedBlogPosts()->take(3),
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
        return view('site.blog.index', ['posts' => $this->publishedBlogPosts()]);
    }

    public function blogPost(string $slug): View
    {
        $managedPost = BlogPost::published()->where('slug', $slug)->first();
        if ($managedPost) {
            return view('site.blog.managed-post', [
                'post' => $managedPost,
                'bodyHtml' => $this->renderBlogMarkdown($managedPost->body),
            ]);
        }

        $post = config('blog.posts.'.$slug);
        abort_unless($post && view()->exists('site.blog.posts.'.$slug), 404);

        return view('site.blog.posts.'.$slug, ['meta' => $post, 'slug' => $slug]);
    }

    /** Public, published registry combining the original editorial articles and CMS posts. */
    private function publishedBlogPosts(): Collection
    {
        $posts = collect(config('blog.posts'))->map(function (array $post, string $slug) {
            return $post + ['slug' => $slug, 'managed' => false];
        });

        BlogPost::published()->get()->each(function (BlogPost $post) use ($posts): void {
            $posts->put($post->slug, [
                'slug' => $post->slug,
                'title' => $post->title,
                'description' => $post->meta_description ?: $post->excerpt,
                'author' => $post->author,
                'published_at' => $post->published_at->toDateString(),
                'updated_at' => $post->updated_at->toDateString(),
                'reading_minutes' => max(1, (int) ceil(str_word_count(strip_tags($post->body)) / 200)),
                'tags' => $post->tags ?: [],
                'managed' => true,
            ]);
        });

        return $posts->sortByDesc(fn (array $post) => strtotime((string) $post['published_at']));
    }

    /** Render a small, safe Markdown subset; raw HTML is always escaped. */
    private function renderBlogMarkdown(string $markdown): string
    {
        $lines = preg_split('/\\R/u', trim($markdown)) ?: [];
        $html = '';
        $paragraph = [];
        $listType = null;
        $listItems = [];

        $flushParagraph = function () use (&$html, &$paragraph): void {
            if ($paragraph !== []) {
                $html .= '<p>'.nl2br($this->renderBlogInline(implode("\n", $paragraph)), false).'</p>';
                $paragraph = [];
            }
        };
        $flushList = function () use (&$html, &$listType, &$listItems): void {
            if ($listType !== null) {
                $html .= '<'.$listType.'>'.implode('', array_map(fn (string $item) => '<li>'.$this->renderBlogInline($item).'</li>', $listItems)).'</'.$listType.'>';
                $listType = null;
                $listItems = [];
            }
        };

        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '') {
                $flushParagraph();
                $flushList();
                continue;
            }

            if (preg_match('/^(#{1,3})\\s+(.+)$/u', $line, $match)) {
                $flushParagraph();
                $flushList();
                $level = min(4, strlen($match[1]) + 1);
                $html .= '<h'.$level.'>'.$this->renderBlogInline($match[2]).'</h'.$level.'>';
                continue;
            }

            if (preg_match('/^>\\s?(.*)$/u', $line, $match)) {
                $flushParagraph();
                $flushList();
                $html .= '<blockquote><p>'.$this->renderBlogInline($match[1]).'</p></blockquote>';
                continue;
            }

            if (preg_match('/^(?:[-*]\\s+|\\d+\\.\\s+)(.+)$/u', $line, $match)) {
                $flushParagraph();
                $type = preg_match('/^\\d+\\.\\s+/u', $line) ? 'ol' : 'ul';
                if ($listType !== $type) {
                    $flushList();
                    $listType = $type;
                }
                $listItems[] = $match[1];
                continue;
            }

            $flushList();
            $paragraph[] = $line;
        }

        $flushParagraph();
        $flushList();

        return $html;
    }

    private function renderBlogInline(string $text): string
    {
        $links = [];
        $text = preg_replace_callback('/\\[([^\\]]+)\\]\\(([^)]+)\\)/u', function (array $match) use (&$links): string {
            $href = trim($match[2]);
            $parts = parse_url($href);
            $scheme = strtolower($parts['scheme'] ?? '');
            $isSafeExternal = in_array($scheme, ['http', 'https'], true) && filter_var($href, FILTER_VALIDATE_URL) !== false;
            $hasUnsafePathChars = str_contains($href, chr(92)) || preg_match('/[\\x00-\\x20]/', $href) === 1;
            $isSafeLocal = ! $hasUnsafePathChars && (str_starts_with($href, '/') && ! str_starts_with($href, '//') || str_starts_with($href, '#'));
            if (! $isSafeExternal && ! $isSafeLocal) {
                return $match[0];
            }

            $token = 'QCOMOSLINKTOKEN'.count($links).'END';
            $links[$token] = '<a href="'.e($href).'">'.e($match[1]).'</a>';

            return $token;
        }, $text) ?? $text;

        $safe = e($text);
        $safe = preg_replace('/\\*\\*(.+?)\\*\\*/u', '<strong>$1</strong>', $safe) ?? $safe;
        $safe = preg_replace('/(?<!\\*)\\*([^*]+)\\*(?!\\*)/u', '<em>$1</em>', $safe) ?? $safe;

        return strtr($safe, $links);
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
        foreach (BlogPost::published()->get() as $post) {
            $urls[] = ['loc' => route('site.blog.post', $post->slug), 'priority' => '0.6', 'lastmod' => $post->updated_at->toDateString()];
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
            ['q' => 'What is QcomOS?', 'a' => 'QcomOS helps quick-commerce brand teams bring campaign decisions, sales reporting and payout follow-up into a clearer operating rhythm. AdPilot supports eligible Blinkit campaign workflows; SalesPilot and ReconPilot work from reports your team uploads. Hands-on reconciliation support is scoped separately.'],
            ['q' => 'Can my team use QcomOS across quick-commerce marketplaces?', 'a' => 'AdPilot supports selected campaign workflows through a Blinkit advertiser connection. Sales and settlement reporting starts with files your team uploads, rather than a live connection to every marketplace. Share the reports you use and we can confirm the fit.'],
            ['q' => 'How can SalesPilot help my brand team?', 'a' => 'SalesPilot helps you see sales value and units by product, city, category and date, compare periods and share a focused report. It starts with sales information your team uploads.'],
            ['q' => 'How do I schedule a call with QcomOS?', 'a' => 'Use the enquiry form to choose a preferred date and time window in India Standard Time. Our team will confirm availability by email within one business day; the requested slot is not booked until confirmed.'],
            ['q' => 'What is needed to set up AdPilot for Blinkit?', 'a' => 'An authorized brand team member needs the Blinkit advertiser access details. QcomOS checks the account connection and encrypts the saved access key; the key is not shown again in the application.'],

            ['q' => 'What can my team do with Blinkit campaigns?', 'a' => 'Review campaign and catalogue information, explore supported keyword and creative workflows, and make changes allowed for your advertiser account. Blinkit controls campaign eligibility and approval; QcomOS does not guarantee delivery or performance.'],
            ['q' => 'What is managed reconciliation?', 'a' => 'A managed engagement may help with reconciliation operations, but the scope is agreed separately. Confirm source files, covered platforms, claim responsibilities, reporting, fees and exclusions in writing before work begins.'],
            ['q' => 'How much money can reconciliation recover?', 'a' => 'There is no reliable recovery percentage that applies to every brand. Recoverable amounts depend on the source files, contract terms, order history, platform policy and claim decisions. QcomOS does not guarantee acceptance or recovery.'],
            ['q' => 'How does QcomOS protect Blinkit account access?', 'a' => 'Saved Blinkit access keys are encrypted and hidden from the application after setup. AdPilot uses the connection for supported account workflows.'],
            ['q' => 'Do I need to connect every marketplace to use QcomOS?', 'a' => 'No. AdPilot needs an eligible Blinkit brand account for its supported campaign workflows. Sales and payout reviews start with reports your team uploads; they are not live marketplace feeds. Check the report source and date range before making decisions.'],
            ['q' => 'Does QcomOS guarantee higher ROAS or recovered money?', 'a' => 'No. QcomOS helps teams organize campaign actions and investigate settlement differences. Sales, campaign delivery and claim recovery depend on marketplace decisions, source data, inventory, margins and business execution.'],
            ['q' => 'What security information does QcomOS publish?', 'a' => 'QcomOS encrypts saved Blinkit access keys and applies organization and workspace access controls. Contact the team for current security and deployment documentation; do not infer a third-party certification unless it is explicitly documented.'],
            ['q' => 'Can my brand team use QcomOS without specialist help?', 'a' => 'QcomOS is designed for brand, media and finance teams. The contact form can route questions to a product walkthrough, pricing discussion or managed-service scoping call.'],

            ['q' => 'What does QcomOS cost?', 'a' => 'The pricing page lists configured QcomOS plans, including Incubator, AdPilot Growth and Scale, Agency, ReconPilot Starter and ReconPilot Managed. Check the current plan card for price, workspace, seat and product limits, and confirm billing terms before purchase.'],
            ['q' => 'How is the managed reconciliation service priced?', 'a' => 'The managed service is scoped after reviewing your platform mix, file sources and volume. Contact QcomOS for a written scope and commercial terms; do not assume a recovery amount or fee before that agreement.'],

            ['q' => 'Can agencies use QcomOS for multiple brands?', 'a' => 'The Agency plan is configured for up to 25 brand workspaces. See the current pricing card for included products and limits; contact QcomOS to confirm fit for your operating model.'],
            ['q' => 'How do I get started?', 'a' => 'Request a walkthrough for the product or business question you have in mind. AdPilot needs an authorized Blinkit advertiser connection for supported campaign work; SalesPilot and ReconPilot start with reports your team uploads. Any managed-service work is scoped separately.'],
        ];
    }
}
