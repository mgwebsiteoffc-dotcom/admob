@extends('layouts.site')

@section('title', 'QcomOS — Blinkit ads automation & reconciliation for quick-commerce brands')
@section('meta_description', 'Grow Blinkit sales with guardrailed ads automation, and recover 2–7% of quick-commerce revenue with reconciliation software plus a managed recovery service. Free 14-day trial.')

@push('jsonld')
<script type="application/ld+json">
{
    "@@context": "https://schema.org",
    "@@type": "Organization",
    "name": "QcomOS",
    "url": "{{ route('site.home') }}",
    "logo": "{{ asset('img/og-cover.svg') }}",
    "description": "Growth OS for quick-commerce brands: Blinkit ads automation, settlement reconciliation and managed recovery.",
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
    "description": "Blinkit ads automation and quick-commerce settlement reconciliation for D2C brands.",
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
<header class="hero">
    <span class="pill">⚡ Blinkit-first growth platform</span>
    <h1>Grow on quick-commerce.<br>Never lose a rupee doing it.</h1>
    <p class="sub">QcomOS automates your Blinkit ads inside guardrails you set — and reconciles every settlement so short payments, overcharges and missing returns come back to you.</p>
    <div class="btn-row">
        <a class="btn primary" href="{{ route('register') }}">Start free 14-day trial</a>
        <a class="btn" href="{{ route('site.feature', 'managed-reconciliation') }}">Explore managed reconciliation</a>
    </div>
    <p style="margin-top:16px;font-size:13px;color:var(--faint)">No card required · Setup in minutes · Cancel anytime</p>
</header>

<div class="logo-strip" aria-label="Platforms">
    <span>Blinkit</span><span>Zepto recon</span><span>Instamart recon</span><span>BigBasket recon</span><span>Tally / Zoho Books</span>
</div>

<section class="section" aria-labelledby="products">
    <div class="section-head">
        <h2 id="products">One platform, three ways to win</h2>
        <p>Software for your team, plus a service arm when you want it done for you.</p>
    </div>
    <div class="feature-grid">
        <div class="feature-card">
            <div class="ico">🚀</div>
            <h3>AdPilot — Blinkit ads automation</h3>
            <p>Bring Blinkit campaigns into one view in seconds. Pause underperformers, repeat winners in new cities, and let spending rules work around the clock.</p>
            <p style="margin-top:14px"><a href="{{ route('site.feature', 'adpilot') }}">See AdPilot →</a></p>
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
            <a class="btn" href="{{ route('site.contact') }}" style="background:transparent;color:#fff;border-color:rgba(255,255,255,.3)">Talk to us</a>
        </div>
    </div>
</section>
@endsection
