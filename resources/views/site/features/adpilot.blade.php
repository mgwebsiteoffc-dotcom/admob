@extends('layouts.site')

@section('title', 'AdPilot — Blinkit ads automation for D2C brands | QcomOS')
@section('meta_description', 'Automate Blinkit advertising: bring campaigns into one dashboard, pause or repeat in clicks, and let spending rules manage bids and budgets around the clock. Secure connection to your Blinkit account.')

@push('jsonld')
<script type="application/ld+json">
{
    "@@context": "https://schema.org",
    "@@type": "SoftwareApplication",
    "name": "QcomOS AdPilot",
    "applicationCategory": "BusinessApplication",
    "operatingSystem": "Web",
    "description": "Blinkit ads automation: campaign updates, quick actions and spending controls for quick-commerce brands."
}
</script>
<script type="application/ld+json">
{
    "@@context": "https://schema.org",
    "@@type": "Product",
    "name": "QcomOS AdPilot",
    "brand": {"@@type": "Brand", "name": "QcomOS"},
    "category": "Blinkit advertising automation",
    "description": "Campaign management and guardrailed advertising automation for quick-commerce brands.",
    "url": "{{ route('site.feature', 'adpilot') }}"
}
</script>
@endpush

@section('content')
<header class="hero" style="padding-bottom:30px">
    <span class="pill">🚀 AdPilot</span>
    <h1>Blinkit ads that manage themselves — inside your rules</h1>
    <p class="sub">Connect once with your Blinkit key. Your campaigns appear in under a minute, and automatic rules keep bids and budgets within the limits you set.</p>
    <div class="btn-row">
        <a class="btn primary" href="{{ route('register') }}">Start free trial</a>
        <a class="btn" href="{{ route('site.contact', ['interest' => 'adpilot']) }}">Request a product walkthrough</a>
    </div>
</header>

<section class="section" aria-labelledby="adpilot-features">
    <div class="section-head">
        <h2 id="adpilot-features">Everything your Blinkit growth needs</h2>
    </div>
    <div class="feature-grid">
        <div class="feature-card"><div class="ico">⚡</div><h3>All campaigns in one place</h3><p>Every Blinkit campaign — search, recommendation, booster, banners — in one clean dashboard. Spend, sales and ROAS always current.</p></div>
        <div class="feature-card"><div class="ico">⏸️</div><h3>Pause and repeat in clicks</h3><p>Stop underperformers safely, or repeat a winning campaign to new cities with one form. Batches and platform rules handled for you.</p></div>
        <div class="feature-card"><div class="ico">🤖</div><h3>Guardrailed automation</h3><p>Rules like "add 15% budget when ROAS is above 4" run on schedule — always inside your budget caps and max bids, always logged.</p></div>
        <div class="feature-card"><div class="ico">📊</div><h3>Reports brands understand</h3><p>Spend, sales, ROAS by campaign and platform. Download Excel-ready reports for reviews in one click.</p></div>
        <div class="feature-card"><div class="ico">🛡️</div><h3>Safe by design</h3><p>We follow Blinkit's rate limits and write-safety rules strictly — no blind retries, every change verified, every action audited.</p></div>
        <div class="feature-card"><div class="ico">👥</div><h3>Roles for your team</h3><p>Owners, ads managers, finance and analysts each see what they need. Agencies manage up to 25 brands from one login.</p></div>
    </div>
</section>

<section class="section" aria-labelledby="how">
    <div class="section-head">
        <h2 id="how">Live in three steps</h2>
    </div>
    <div class="feature-grid" style="max-width:980px;margin:0 auto">
        <div class="feature-card"><h3>1. Start your trial</h3><p>Create your workspace in two minutes. No card required.</p></div>
        <div class="feature-card"><h3>2. Paste your Blinkit key</h3><p>From the Blinkit Brands portal. We verify it instantly and store it encrypted.</p></div>
        <div class="feature-card"><h3>3. Grow on autopilot</h3><p>Your campaigns appear, the dashboard is ready, and spending rules start protecting your budget.</p></div>
    </div>
</section>

<section class="section">
    <div class="cta-band">
        <h2>Your campaigns appear in under a minute</h2>
        <p>See every Blinkit campaign in one place — free for 14 days.</p>
        <a class="btn primary" href="{{ route('register') }}">Start free trial</a>
    </div>
</section>
@endsection
