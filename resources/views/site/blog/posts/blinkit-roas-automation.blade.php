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
    <nav aria-label="Breadcrumb" style="font-size:13px;color:var(--muted);margin-bottom:20px"><a href="{{ route('site.blog') }}">Blog</a> / ROAS and automation</nav>
    <div>@foreach($meta['tags'] as $tag)<span class="tag">{{ $tag }}</span>@endforeach</div>
    <h1>{{ $meta['title'] }}</h1>
    <p style="color:var(--muted);font-size:16px;line-height:1.6">There is no universal ROAS number that makes a Blinkit campaign good. Category margin, repeat purchase, discounts, inventory and attribution all change the answer. Build a reliable review process, and verify exactly which campaign actions your tools execute rather than assuming an automation rule changed the marketplace account.</p>
    <div class="byline"><span>By {{ $meta['author'] }}</span><span>·</span><time datetime="{{ $meta['published_at'] }}">{{ \Illuminate\Support\Carbon::parse($meta['published_at'])->format('F j, Y') }}</time><span>·</span><span>{{ $meta['reading_minutes'] }} min read</span></div>

    <h2>Set a brand-specific target, not a borrowed benchmark</h2>
    <p>Start with contribution margin after product cost, fulfilment, platform fees and discounts. Decide how much of that margin can go to customer acquisition. Then use that ceiling to calculate a target cost per order and an approximate ROAS floor. Make the assumptions visible to the people managing campaigns.</p>
    <p>A blended ROAS can hide a campaign that is unprofitable next to a campaign that is doing well. Compare performance by product group and placement, and remember that attribution is not the same as incremental sales.</p>

    <h2>What to review alongside ROAS</h2>
    <ul>
        <li><strong>Contribution per order:</strong> sales value is not the same as profit available to fund ads.</li>
        <li><strong>Stock and availability:</strong> performance can collapse when a promoted product is unavailable in key cities.</li>
        <li><strong>Spend pacing:</strong> a campaign can hit its target early and then stop serving, or spend too quickly on low-quality traffic.</li>
        <li><strong>Conversion and average order value:</strong> these explain whether changes in return came from reach, shopper intent or basket size.</li>
        <li><strong>Time window:</strong> compare equivalent days and allow for reporting delays before making a large adjustment.</li>
    </ul>

    <h2>Make automation a bounded assistant</h2>
    <p>A useful rule is clear enough to explain in one sentence and has a maximum impact. For example: “If the last three complete days are above our target and stock cover is healthy, recommend a 10% daily budget increase, capped at ₹X.” Keep the recommendation separate from the actual marketplace write unless you have verified that the connected tool performs and confirms that action.</p>
    <p>Good rules include a lookback window, a minimum amount of data, a maximum bid or budget, stock conditions, a cooldown period and a clear stop condition. Without those, an automation rule can react to noise or keep spending after the business conditions have changed.</p>

    <h2>Protect against noisy results</h2>
    <p>Do not let one strong day rewrite the plan. Use a consistent evaluation window and minimum sample size. If a campaign has very few clicks or orders, keep the decision manual. Add alerts for sudden spend changes, missing data and campaigns approaching their caps.</p>

    <h2>Review the rule itself</h2>
    <p>Each month, ask whether the rule made the action you expected, whether the business outcome improved, and whether any exception should have stopped it. Keep a record of the original values and the change. A rule is not “set and forget”; it is a business policy that should evolve with margins, category competition and stock plans.</p>

    <h2>From manual checks to safe scale</h2>
    <p>Begin with a small number of campaigns and a conservative budget. Review frequently. Once the process is predictable, expand to more products and cities. QcomOS AdPilot helps teams review Blinkit campaign and keyword context and use supported campaign workflows. Its automation rules can be evaluated and logged, but do not currently execute their actions against Blinkit campaigns automatically.</p>
    <p><a href="{{ route('site.feature', 'adpilot') }}">Explore AdPilot</a> or <a href="{{ route('site.contact') }}">book a product walkthrough</a>.</p>
</article>
@endsection
