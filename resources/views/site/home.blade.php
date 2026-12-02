@extends('layouts.site')

@section('title', 'QcomOS — Quick-commerce growth platform for brands | Ads, sales & recovery')
@section('meta_description', 'Understand quick-commerce sales, manage Blinkit advertising and reconcile settlements in one brand-friendly workspace. Explore AdPilot, SalesPilot and ReconPilot, or schedule a call with QcomOS.')

@push('jsonld')
<script type="application/ld+json">
{
    "@@context": "https://schema.org",
    "@@type": "Organization",
    "name": "QcomOS",
    "url": "{{ route('site.home') }}",
    "logo": "{{ asset('img/og-cover.svg') }}",
    "description": "Growth OS for quick-commerce brands: sales reporting, Blinkit ads automation, settlement reconciliation and managed recovery.",
    "contactPoint": {"@@type": "ContactPoint", "contactType": "sales", "url": "{{ route('site.contact') }}"}
}
</script>
<script type="application/ld+json">
{
    "@@context": "https://schema.org",
    "@@type": "WebSite",
    "name": "QcomOS",
    "url": "{{ route('site.home') }}"
}
</script>
<script type="application/ld+json">
{
    "@@context": "https://schema.org",
    "@@type": "SoftwareApplication",
    "name": "QcomOS",
    "applicationCategory": "BusinessApplication",
    "operatingSystem": "Web",
    "description": "Quick-commerce sales reporting, Blinkit ads automation and settlement reconciliation for D2C brands.",
    "offers": {
        "@@type": "AggregateOffer",
        "priceCurrency": "INR",
        "lowPrice": "0",
        "highPrice": "99999",
        "offerCount": "{{ count($plans) }}"
    }
}
</script>
<script type="application/ld+json">
{
    "@@context": "https://schema.org",
    "@@type": "FAQPage",
    "mainEntity": [
        @foreach($faqs as $faq)
        {"@@type": "Question", "name": {!! json_encode($faq['q']) !!}, "acceptedAnswer": {"@@type": "Answer", "text": {!! json_encode($faq['a']) !!}}}@if(! $loop->last),@endif
        @endforeach
    ]
}
</script>
@endpush

@section('content')
<header class="hero qcom-hero">
    <div class="qcom-hero-copy">
        <span class="pill"><span class="hero-pulse"></span> The operating system for quick-commerce growth</span>
        <h1>More clarity.<br><span>Better moves.</span><br>Stronger margins.</h1>
        <p class="sub">Bring sales insights, Blinkit advertising and settlement recovery into one clear workspace built for ambitious consumer brands.</p>
        <div class="btn-row">
            <a class="btn primary" href="{{ route('site.contact', ['interest' => 'demo']) }}">Book a product walkthrough <span aria-hidden="true">→</span></a>
            <a class="btn hero-secondary" href="#products">Explore the platform</a>
        </div>
        <p class="hero-note"><span>✓</span> Brand-friendly setup <i></i> Clear, actionable reporting <i></i> Human support when you need it</p>
    </div>
    <div class="qcom-hero-visual" aria-label="Illustrative QcomOS performance dashboard preview">
        <div class="hero-orbit orbit-one"></div><div class="hero-orbit orbit-two"></div>
        <div class="hero-float-card float-top"><span class="float-dot"></span><span>All your channels, one view</span></div>
        <div class="hero-dashboard">
            <div class="hero-dashboard-top"><div class="dashboard-brand-mark">Q</div><div><strong>Brand performance</strong><small>Illustrative workspace</small></div><span class="dashboard-live"><i></i> Product preview</span></div>
            <div class="dashboard-tabs"><span class="selected">Overview</span><span>Sales</span><span>Advertising</span><span>Settlements</span></div>
            <div class="dashboard-stat-grid">
                <div><small>Sales value</small><strong>₹ —</strong><span>Across your channels</span></div>
                <div><small>Campaign performance</small><strong>—</strong><span>Spend and return</span></div>
                <div><small>Settlement checks</small><strong>—</strong><span>Exceptions to review</span></div>
            </div>
            <div class="dashboard-chart-head"><div><strong>Performance over time</strong><small>Make your next move with context</small></div><span>Last 30 days⌄</span></div>
            <div class="dashboard-chart" aria-hidden="true">
                <div class="chart-y-labels"><span>High</span><span>Mid</span><span>Low</span></div>
                <div class="chart-plot"><i></i><i></i><i></i><i></i><svg viewBox="0 0 450 115" preserveAspectRatio="none"><defs><linearGradient id="chartFill" x1="0" x2="0" y1="0" y2="1"><stop offset="0" stop-color="#6C63FF" stop-opacity=".2"/><stop offset="1" stop-color="#6C63FF" stop-opacity="0"/></linearGradient></defs><path d="M0 91 C38 85 45 63 82 70 S134 45 168 58 S213 40 248 52 S304 25 339 43 S397 17 450 23 L450 115 L0 115 Z" fill="url(#chartFill)"/><path d="M0 91 C38 85 45 63 82 70 S134 45 168 58 S213 40 248 52 S304 25 339 43 S397 17 450 23" fill="none" stroke="#675EEB" stroke-width="3" vector-effect="non-scaling-stroke"/></svg></div>
            </div>
            <div class="dashboard-channel-row"><span><i class="channel-mark blinkit-mark">B</i>Blinkit</span><span><i class="channel-mark sales-mark">S</i>Sales report</span><span><i class="channel-mark recon-mark">↔</i>Settlement</span><b>See the full picture <span>↗</span></b></div>
        </div>
        <div class="hero-float-card float-bottom"><span class="float-check">✓</span><span><strong>Built around your team</strong><small>One workspace. Clear next steps.</small></span></div>
    </div>
</header>

<div class="platform-strip" aria-label="Quick-commerce channels">
    <span class="platform-strip-label">Made for the channels your brand works across</span>
    <div class="platform-pills"><span>Blinkit</span><span>Zepto</span><span>Swiggy Instamart</span><span>BigBasket</span><span>Finance exports</span></div>
</div>

<section class="section" aria-labelledby="products">
    <div class="section-head">
        <h2 id="products">One platform for sales, growth and recovery</h2>
        <p>Four connected ways to understand performance, act on it and protect the revenue you earn.</p>
    </div>
    <div class="feature-grid product-feature-grid">
        <div class="feature-card">
            <div class="ico">🚀</div>
            <h3>AdPilot — Blinkit ads automation</h3>
            <p>Bring Blinkit campaigns into one view in seconds. Pause underperformers, repeat winners in new cities, and let spending rules work around the clock.</p>
            <p style="margin-top:14px"><a href="{{ route('site.feature', 'adpilot') }}">See AdPilot →</a></p>
        </div>
        <div class="feature-card">
            <div class="ico">◩</div>
            <h3>SalesPilot — quick-commerce sales insights</h3>
            <p>See sales value and units by product, city, category and date. Filter the report, compare periods and share a clear breakdown with your team.</p>
            <p style="margin-top:14px"><a href="{{ route('site.feature', 'salespilot') }}">See SalesPilot →</a></p>
        </div>
        <div class="feature-card">
            <div class="ico">🔍</div>
            <h3>ReconPilot — settlement reconciliation</h3>
            <p>Import settlements, match every order line to payouts, and turn mismatches into tracked claims with evidence — until the money lands.</p>
            <p style="margin-top:14px"><a href="{{ route('site.feature', 'reconpilot') }}">See ReconPilot →</a></p>
        </div>
        <div class="feature-card">
            <div class="ico">🤝</div>
            <h3>Managed reconciliation service</h3>
            <p>Our ops pod runs reconciliation end-to-end: triage, portal claims, follow-ups and audit-ready packs. You pay a success fee on recoveries.</p>
            <p style="margin-top:14px"><a href="{{ route('site.feature', 'managed-reconciliation') }}">How it works →</a></p>
        </div>
    </div>
</section>

<section class="section" aria-labelledby="outcomes">
    <div class="section-head">
        <h2 id="outcomes">The numbers brands care about</h2>
    </div>
    <div class="grid grid-4" style="max-width:1000px;margin:0 auto">
        <div class="stat" style="text-align:center"><div class="value" style="font-size:30px">2–7%</div><div class="hint" style="font-size:13px">of quick-com revenue typically leaks via settlement errors</div></div>
        <div class="stat" style="text-align:center"><div class="value" style="font-size:30px">15–45d</div><div class="hint" style="font-size:13px">typical time from claim filing to money recovered</div></div>
        <div class="stat" style="text-align:center"><div class="value" style="font-size:30px">&lt;1 min</div><div class="hint" style="font-size:13px">for your Blinkit campaigns to appear after connecting</div></div>
        <div class="stat" style="text-align:center"><div class="value" style="font-size:30px">24×7</div><div class="hint" style="font-size:13px">automation guards your bids, budgets and stock-outs</div></div>
    </div>
</section>

<section class="section" aria-labelledby="why">
    <div class="section-head">
        <h2 id="why">Built for busy brand teams</h2>
        <p>Clear dashboards. Setup in minutes. Nothing to install, and help from our team whenever you need it.</p>
    </div>
    <div class="feature-grid">
        <div class="feature-card"><div class="ico">🛡️</div><h3>Guardrails on every action</h3><p>Budget caps, max bids and stock thresholds apply to every automated change — nothing ever runs outside your limits.</p></div>
        <div class="feature-card"><div class="ico">📦</div><h3>Audit-ready by default</h3><p>Every settlement, claim and recovery is documented. Download a signed evidence pack whenever finance or auditors ask.</p></div>
        <div class="feature-card"><div class="ico">💬</div><h3>Humans when you need them</h3><p>In-app support from people who know quick-commerce — and a fully managed service when you want it off your plate.</p></div>
    </div>
</section>

<section class="section" aria-labelledby="faq-home">
    <div class="section-head">
        <h2 id="faq-home">Frequently asked questions</h2>
    </div>
    <div style="max-width:760px;margin:0 auto">
        @foreach($faqs as $faq)
            <div class="faq-item">
                <h3>{{ $faq['q'] }}</h3>
                <p>{{ $faq['a'] }}</p>
            </div>
        @endforeach
        <p style="text-align:center;margin-top:18px"><a href="{{ route('site.faq') }}">Read all FAQs →</a></p>
    </div>
</section>

<section class="section">
    <div class="cta-band">
        <h2>Start growing — and stop leaking</h2>
        <p>Connect Blinkit in minutes. Reconcile your first settlement today. Free for 14 days.</p>
        <div class="btn-row" style="justify-content:center">
            <a class="btn primary" href="{{ route('register') }}">Start free trial</a>
            <a class="btn" href="{{ route('site.contact', ['interest' => 'demo']) }}" style="background:transparent;color:#fff;border-color:rgba(255,255,255,.3)">Schedule a product call</a>
        </div>
    </div>
</section>
@endsection
