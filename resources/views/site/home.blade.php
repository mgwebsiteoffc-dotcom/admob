@extends('layouts.site')

@section('title', 'QcomOS | Blinkit campaign operations, sales reporting & settlement reconciliation')
@section('meta_description', 'Run quick-commerce work with clearer data. QcomOS brings supported Blinkit campaign management, uploaded sales reporting and settlement exception tracking into one brand workspace.')
@section('og_type', 'website')

@push('jsonld')
<script type="application/ld+json">
{
  "@@context":"https://schema.org",
  "@@type":"Organization",
  "name":"QcomOS",
  "url":"{{ route('site.home') }}",
  "logo":"{{ asset('img/og-cover.svg') }}",
  "description":"QcomOS helps quick-commerce brands manage supported Blinkit campaign workflows, explore uploaded sales reports and reconcile settlement files.",
  "contactPoint":{"@@type":"ContactPoint","contactType":"sales","url":"{{ route('site.contact') }}","availableLanguage":["English","Hindi"]}
}
</script>
<script type="application/ld+json">
{
  "@@context":"https://schema.org",
  "@@type":"WebSite",
  "name":"QcomOS",
  "url":"{{ route('site.home') }}"
}
</script>
<script type="application/ld+json">
{
  "@@context":"https://schema.org",
  "@@type":"FAQPage",
  "mainEntity":[
    @foreach($faqs as $faq)
    {"@@type":"Question","name":{!! json_encode($faq['q']) !!},"acceptedAnswer":{"@@type":"Answer","text":{!! json_encode($faq['a']) !!}}}@if(!$loop->last),@endif
    @endforeach
  ]
}
</script>
@endpush

@section('content')
<header class="hero qcom-hero">
    <div class="qcom-hero-copy">
        <span class="pill"><span class="hero-pulse"></span> The operating workspace for quick-commerce teams</span>
        <h1>Make the next move with <span>the whole picture.</span></h1>
        <p class="sub">Blinkit campaign work, sales exports and settlement files often live in separate places. QcomOS gives brand teams one clearer way to review performance, act on supported workflows and track the numbers that need attention.</p>
        <div class="btn-row">
            <a class="btn primary" href="{{ route('site.contact', ['interest' => 'demo']) }}">Book a QcomOS walkthrough <span aria-hidden="true">→</span></a>
            <a class="btn hero-secondary" href="{{ route('site.solutions.index') }}">Explore solutions</a>
        </div>
        <p class="hero-note"><span>✓</span> Clear data sources <i></i> Workspace-based access <i></i> Honest product boundaries</p>
    </div>
    <div class="qcom-hero-visual" aria-label="Illustrative QcomOS workspace showing campaign, sales and settlement workflows">
        <div class="hero-orbit orbit-one"></div><div class="hero-orbit orbit-two"></div>
        <div class="hero-float-card float-top"><span class="float-dot"></span><span>One workspace · three operating views</span></div>
        <div class="hero-dashboard">
            <div class="hero-dashboard-top"><div class="dashboard-brand-mark">Q</div><div><strong>Brand operations</strong><small>Illustrative QcomOS workspace</small></div><span class="dashboard-live"><i></i> Connected work</span></div>
            <div class="dashboard-tabs"><span class="selected">Overview</span><span>Campaigns</span><span>Sales</span><span>Settlements</span></div>
            <div class="workflow-preview-list">
                <div class="workflow-preview-row"><span class="workflow-preview-icon campaign-icon">↗</span><div><strong>Blinkit campaigns</strong><small>Account-enabled actions · review status before retry</small></div><span class="preview-state">API</span></div>
                <div class="workflow-preview-row"><span class="workflow-preview-icon sales-icon">▤</span><div><strong>Sales report</strong><small>Product · city · category · date</small></div><span class="preview-state">CSV</span></div>
                <div class="workflow-preview-row"><span class="workflow-preview-icon recon-icon">⇄</span><div><strong>Settlement review</strong><small>Expected payout vs amount received</small></div><span class="preview-state">CSV</span></div>
            </div>
            <div class="dashboard-chart-head"><div><strong>From raw files to clear next steps</strong><small>Source data and refresh date stay visible</small></div><span>Review →</span></div>
            <div class="dashboard-mini-flow"><span>Connect or upload</span><b>→</b><span>Review the signal</span><b>→</b><span>Choose an action</span></div>
            <div class="dashboard-channel-row"><span><i class="channel-mark blinkit-mark">B</i>Blinkit API</span><span><i class="channel-mark sales-mark">S</i>Sales CSV</span><span><i class="channel-mark recon-mark">R</i>Settlement CSV</span></div>
        </div>
        <div class="hero-float-card float-bottom"><span class="float-check">✓</span><span><strong>Designed for accountable decisions</strong><small>Review the source. See the next step.</small></span></div>
    </div>
</header>

<section class="source-strip" aria-label="QcomOS data sources">
    <span class="source-strip-label">A clear view of how each workflow gets its data</span>
    <div class="source-pills"><span><i class="source-dot direct"></i>Blinkit advertiser API</span><span><i class="source-dot file"></i>Sales CSV uploads</span><span><i class="source-dot file"></i>Settlement CSV uploads</span></div>
</section>

<section class="section problem-section" aria-labelledby="problem-heading">
    <div class="section-head">
        <span class="section-kicker">The day-to-day problem</span>
        <h2 id="problem-heading">Quick-commerce work gets hard when every answer starts in a different file.</h2>
        <p>QcomOS is built around the real operating questions brand, media and finance teams need to answer.</p>
    </div>
    <div class="problem-grid">
        <article class="problem-card"><span class="problem-index">01 · GROWTH</span><h3>Which campaign should we act on?</h3><p>Campaign status, bids, creatives and performance are easy to lose across tabs. Bring supported Blinkit workflows and keyword context into one place.</p><a href="{{ route('site.solutions.show', 'blinkit-campaign-management') }}">See the Blinkit workflow <span>→</span></a></article>
        <article class="problem-card"><span class="problem-index">02 · SALES</span><h3>What changed by product or city?</h3><p>Top-line totals hide mix and location changes. Explore uploaded sales data with repeatable filters, period comparisons and grouped exports.</p><a href="{{ route('site.solutions.show', 'quick-commerce-sales-analytics') }}">See the sales reporting workflow <span>→</span></a></article>
        <article class="problem-card"><span class="problem-index">03 · FINANCE</span><h3>Does the payout match the order detail?</h3><p>A settlement total is not a line-level check. Compare expected and received values, then give variances an owner and a next step.</p><a href="{{ route('site.solutions.show', 'quick-commerce-settlement-reconciliation') }}">See the reconciliation workflow <span>→</span></a></article>
    </div>
</section>

<section class="section operating-section" aria-labelledby="operating-heading">
    <div class="operating-heading">
        <span class="section-kicker">One operating rhythm</span>
        <h2 id="operating-heading">See it. Understand it. Decide what happens next.</h2>
        <p>QcomOS connects the work without pretending every source is a live integration.</p>
    </div>
    <div class="operating-steps">
        <article><span>01</span><div><h3>Bring in the right source</h3><p>Connect the Blinkit advertiser API for supported campaign workflows. Upload sales and settlement exports where the product uses file-based data.</p></div></article>
        <article><span>02</span><div><h3>Review the signal with context</h3><p>Filter campaign, product, city, category or settlement rows. Keep the source, date range and status part of the conversation.</p></div></article>
        <article><span>03</span><div><h3>Make a decision your team can explain</h3><p>Use supported campaign actions, assign an exception or export a focused report. Review validation and verify external writes before retrying.</p></div></article>
    </div>
</section>

<section class="section" id="products" aria-labelledby="products-heading">
    <div class="section-head">
        <span class="section-kicker">QcomOS products</span>
        <h2 id="products-heading">Purpose-built tools for three connected jobs.</h2>
        <p>Start with the workflow you need. Add another when the team is ready.</p>
    </div>
    <div class="product-feature-grid">
        <article class="product-detail-card product-adpilot"><div class="product-detail-top"><span class="product-detail-icon">↗</span><span class="product-label">LIVE WORKFLOW · BLINKIT</span></div><h3>AdPilot</h3><p class="product-detail-lede">Manage supported Blinkit campaign workflows with keyword and creative context.</p><ul><li>Campaign refresh and status review</li><li>Supported campaign creation and target edits</li><li>Keyword suggestions and a team watchlist</li></ul><p class="product-boundary">Campaign types and actions depend on the advertiser’s Blinkit permissions.</p><a class="text-link" href="{{ route('site.feature', 'adpilot') }}">Explore AdPilot <span>→</span></a></article>
        <article class="product-detail-card product-salespilot"><div class="product-detail-top"><span class="product-detail-icon">▤</span><span class="product-label">FILE-BASED SALES REPORTING</span></div><h3>SalesPilot</h3><p class="product-detail-lede">Find the product, city and date patterns inside the sales exports you already have.</p><ul><li>CSV imports with clear refresh options</li><li>Filters and prior-period comparisons</li><li>Grouped exports for operating reviews</li></ul><p class="product-boundary">The report reflects the files your team uploads and the definitions they use.</p><a class="text-link" href="{{ route('site.feature', 'salespilot') }}">Explore SalesPilot <span>→</span></a></article>
        <article class="product-detail-card product-reconpilot"><div class="product-detail-top"><span class="product-detail-icon">⇄</span><span class="product-label">FILE-BASED FINANCE OPS</span></div><h3>ReconPilot</h3><p class="product-detail-lede">Compare payout lines, review variances and keep exception follow-up organized.</p><ul><li>Settlement CSV imports</li><li>Expected-versus-received variance checks</li><li>Exception and claim status tracking</li></ul><p class="product-boundary">A variance needs evidence and review; it is not proof of a recovery.</p><a class="text-link" href="{{ route('site.feature', 'reconpilot') }}">Explore ReconPilot <span>→</span></a></article>
    </div>
</section>

<section class="trust-section" aria-labelledby="trust-heading">
    <div class="trust-copy"><span class="section-kicker">Trust is operational</span><h2 id="trust-heading">Clear controls beat vague promises.</h2><p>We explain where data comes from, what a workflow can do and what remains under marketplace or team control.</p><a class="btn trust-button" href="{{ route('site.trust') }}">Read our trust &amp; security notes <span>→</span></a></div>
    <div class="trust-points">
        <article><span class="trust-check">01</span><div><h3>Connection credentials are protected</h3><p>Saved Blinkit access keys are encrypted and are not shown again after setup.</p></div></article>
        <article><span class="trust-check">02</span><div><h3>Work stays in a scoped workspace</h3><p>Organization and workspace access controls help keep each brand’s records within its account.</p></div></article>
        <article><span class="trust-check">03</span><div><h3>External writes are treated carefully</h3><p>Validation and uncertain outcomes are surfaced. QcomOS does not blindly retry a write that may already have reached Blinkit.</p></div></article>
        <article><span class="trust-check">04</span><div><h3>No invented outcome numbers</h3><p>We do not publish customer logos, recovery rates or performance claims without verified, attributable evidence.</p></div></article>
    </div>
</section>

<section class="section audience-section" aria-labelledby="audience-heading">
    <div class="section-head"><span class="section-kicker">Who QcomOS is for</span><h2 id="audience-heading">Built for the people who carry the number.</h2></div>
    <div class="audience-grid"><article><span>BRAND &amp; E-COMMERCE</span><h3>See movement across products and cities</h3><p>Use SalesPilot to give weekly trading conversations a consistent view of the sales file.</p></article><article><span>MEDIA &amp; GROWTH</span><h3>Make supported campaign work less fragmented</h3><p>Use AdPilot to review Blinkit campaigns, keyword ideas and supported actions in one workflow.</p></article><article><span>FINANCE &amp; OPERATIONS</span><h3>Give payout differences an owner</h3><p>Use ReconPilot to review imported settlement variances and keep follow-up visible.</p></article></div>
</section>

<section class="section resources-home-section" aria-labelledby="resources-home-heading">
    <div class="section-head"><span class="section-kicker">Field notes for operators</span><h2 id="resources-home-heading">Build a better operating habit—not just another dashboard.</h2><p>Practical guides for campaign decisions, sales reporting and settlement close.</p></div>
    <div class="resource-home-grid">
        @foreach(array_slice(config('blog.posts'), 0, 3, true) as $slug => $post)
            <article class="resource-home-card"><div class="resource-meta">{{ implode(' · ', array_slice($post['tags'], 0, 2)) }} <span>·</span> {{ $post['reading_minutes'] }} min read</div><h3><a href="{{ route('site.blog.post', $slug) }}">{{ $post['title'] }}</a></h3><p>{{ $post['description'] }}</p><a class="text-link" href="{{ route('site.blog.post', $slug) }}">Read the guide <span>→</span></a></article>
        @endforeach
    </div>
    <p class="faq-more"><a class="text-link" href="{{ route('site.blog') }}">Explore all QcomOS insights <span>→</span></a></p>
</section>

<section class="section faq-home-section" aria-labelledby="faq-home">
    <div class="section-head"><span class="section-kicker">Straight answers</span><h2 id="faq-home">Questions brand teams ask before they start.</h2></div>
    <div class="faq-home-grid">
        @foreach($faqs as $faq)
            <article class="faq-home-item"><h3>{{ $faq['q'] }}</h3><p>{{ $faq['a'] }}</p></article>
        @endforeach
    </div>
    <p class="faq-more"><a class="text-link" href="{{ route('site.faq') }}">Browse all QcomOS FAQs <span>→</span></a></p>
</section>

<section class="section final-cta-section">
    <div class="cta-band final-cta"><div><span class="section-kicker">A useful first conversation</span><h2>Bring one real workflow. Leave with a clear next step.</h2><p>Tell us whether you want to review Blinkit campaigns, understand a sales export or investigate settlement differences. We’ll show the relevant QcomOS workflow and its boundaries.</p></div><div class="btn-row"><a class="btn primary" href="{{ route('site.contact', ['interest' => 'demo']) }}">Schedule a walkthrough</a><a class="btn cta-outline" href="{{ route('site.pricing') }}">Review plans</a></div></div>
</section>
@endsection
