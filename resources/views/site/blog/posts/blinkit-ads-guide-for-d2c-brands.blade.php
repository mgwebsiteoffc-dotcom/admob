@extends('layouts.site')

@section('title', $meta['title'].' | QcomOS')
@section('meta_description', $meta['description'])
@section('og_type', 'article')

@push('jsonld')
<script type="application/ld+json">
{
    "@@context": "https://schema.org",
    "@@type": "Article",
    "headline": {!! json_encode($meta['title']) !!},
    "description": {!! json_encode($meta['description']) !!},
    "datePublished": "{{ $meta['published_at'] }}",
    "dateModified": "{{ $meta['updated_at'] }}",
    "author": {"@@type": "Organization", "name": "{{ $meta['author'] }}"},
    "publisher": {"@@type": "Organization", "name": "QcomOS", "logo": {"@@type": "ImageObject", "url": "{{ asset('img/og-cover.svg') }}"}},
    "mainEntityOfPage": "{{ route('site.blog.post', $slug) }}"
}
</script>
@endpush

@section('content')
<article class="article">
    <nav aria-label="Breadcrumb" style="font-size:13px;color:var(--muted);margin-bottom:20px"><a href="{{ route('site.blog') }}">Blog</a> / Blinkit ads guide</nav>
    <div>@foreach($meta['tags'] as $tag)<span class="tag">{{ $tag }}</span>@endforeach</div>
    <h1>{{ $meta['title'] }}</h1>
    <p style="color:var(--muted);font-size:16px;line-height:1.6">Blinkit is one of the fastest ways for a D2C brand to meet a shopper at the moment of need. This practical guide explains how to structure campaigns, set guardrails and learn from performance without letting ad spend run away.</p>
    <div class="byline"><span>By {{ $meta['author'] }}</span><span>·</span><time datetime="{{ $meta['published_at'] }}">{{ \Illuminate\Support\Carbon::parse($meta['published_at'])->format('F j, Y') }}</time><span>·</span><span>{{ $meta['reading_minutes'] }} min read</span></div>

    <h2>Start with the job the campaign must do</h2>
    <p>Before choosing a format, decide the outcome. Do you need to capture shoppers already searching for your product, put a new item in front of category browsers, or build awareness for a launch? A clear objective makes the result easier to judge.</p>
    <ul>
        <li><strong>Capture intent:</strong> use product-led placements to show up when shoppers are actively looking.</li>
        <li><strong>Improve discovery:</strong> use recommendation and category placements to reach shoppers browsing adjacent products.</li>
        <li><strong>Build a launch moment:</strong> use brand-focused placements when you have the creative and stock to support a short burst.</li>
    </ul>
    <p>Campaign formats and availability can change. Confirm what is available in your Blinkit brand account before planning spend.</p>

    <h2>Set the economics before the bid</h2>
    <p>Work backwards from contribution margin, not a competitor's screenshot. If a sale has ₹100 of contribution available before advertising, a campaign that spends ₹90 to produce one sale leaves little room for returns, discounts or platform fees. Your acceptable cost per order and return on ad spend should reflect your actual margin.</p>
    <p>Set a target and a hard limit for each campaign: daily budget, maximum bid, target return and minimum stock cover. Review these together. A high return on a product with two units left is not a reason to pour more budget into it.</p>

    <h2>Use a clean testing structure</h2>
    <ol>
        <li>Group products by category, margin and stock behaviour.</li>
        <li>Test a small set of keywords or placements with a defined budget and time window.</li>
        <li>Change one important variable at a time so you can tell what helped.</li>
        <li>Keep a simple record of the change, date and reason.</li>
    </ol>
    <p>Do not judge a test after a handful of impressions. Allow enough traffic for a useful signal, while setting a spend cap that makes the experiment affordable.</p>

    <h2>Review the whole funnel, not just ROAS</h2>
    <p>ROAS is useful, but it does not tell the whole story. Check impressions, clicks, conversion, average order value, contribution margin and availability alongside sales attributed to ads. Attribution windows and reporting definitions differ, so compare like with like and avoid treating every attributed sale as incremental.</p>
    <blockquote>Good ad management is not “spend more when ROAS looks good.” It is “spend more when the evidence, margin and stock all agree.”</blockquote>

    <h2>Automate repetition, not judgement</h2>
    <p>Automation helps when the rule is explicit and bounded: for example, increase a budget by a small percentage when a campaign meets a return target, but never exceed a daily cap. Add pause conditions for low stock, runaway spend or a sustained fall in performance. Keep a change history and review the outcomes regularly.</p>
    <p>Use recommendations or manual approvals as a review process. Before enabling any third-party automatic write, verify exactly what it changes, which safeguards apply and how the platform confirms the result. QcomOS AdPilot automation rules currently do not apply actions to Blinkit campaigns automatically.</p>

    <h2>A practical weekly checklist</h2>
    <ul>
        <li>Are the advertised products in stock in the cities you are targeting?</li>
        <li>Are the bids and daily budgets still within your margin plan?</li>
        <li>Which campaigns gained profitable sales, and which only spent?</li>
        <li>Did any change happen that the team cannot explain?</li>
        <li>Are platform charges consistent with your campaign reports?</li>
    </ul>
    <p>QcomOS AdPilot brings Blinkit campaigns, performance and guardrailed actions into one brand-friendly workspace. <a href="{{ route('site.feature', 'adpilot') }}">Explore AdPilot</a> or <a href="{{ route('site.contact') }}">talk with our team</a>.</p>
</article>
@endsection
