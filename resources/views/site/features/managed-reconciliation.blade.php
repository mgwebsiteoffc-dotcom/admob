@extends('layouts.site')

@section('title', 'Managed reconciliation — get your quick-commerce money back | QcomOS')
@section('meta_description', 'Let QcomOS handle settlement reconciliation end to end: line-by-line matching, claim filing, portal follow-ups and recovery tracking. Pay a success fee only on money recovered.')

@push('jsonld')
<script type="application/ld+json">
{
    "@@context": "https://schema.org",
    "@@type": "Service",
    "name": "QcomOS Managed Reconciliation",
    "serviceType": "Quick-commerce settlement reconciliation and recovery",
    "provider": {"@@type": "Organization", "name": "QcomOS"},
    "areaServed": {"@@type": "Country", "name": "India"},
    "description": "End-to-end settlement matching, claim filing, follow-ups and recovery reporting for quick-commerce brands."
}
</script>
@endpush

@section('content')
<header class="hero" style="padding-bottom:30px">
    <span class="pill">🤝 Managed reconciliation</span>
    <h1>Your ops team for every rupee you are owed</h1>
    <p class="sub">We reconcile your quick-commerce settlements, raise claims with evidence, chase every portal and track the money back to your account. You focus on the brand.</p>
    <div class="btn-row">
        <a class="btn primary" href="{{ route('site.contact', ['interest' => 'managed_service']) }}">Scope your recovery</a>
        <a class="btn" href="{{ route('site.feature', 'reconpilot') }}">Explore the software</a>
    </div>
</header>

<section class="section" aria-labelledby="included">
    <div class="section-head">
        <h2 id="included">A specialist team, end to end</h2>
        <p>Real operators plus purpose-built reconciliation software — no spreadsheet chasing on your side.</p>
    </div>
    <div class="feature-grid">
        <div class="feature-card"><div class="ico">📥</div><h3>We gather the files</h3><p>We collect your settlements, orders, ads statements and rate cards for each close period.</p></div>
        <div class="feature-card"><div class="ico">🔎</div><h3>Match every line</h3><p>Our team matches payouts against expected order value and agreed fees. Exceptions are checked and prioritised by value.</p></div>
        <div class="feature-card"><div class="ico">✍️</div><h3>We file the claims</h3><p>Each claim includes the right order detail and evidence, submitted through the platform's brand portal.</p></div>
        <div class="feature-card"><div class="ico">📆</div><h3>We follow up</h3><p>Every case is tracked with an owner and next step. We follow through until the platform resolves it.</p></div>
        <div class="feature-card"><div class="ico">💸</div><h3>Recoveries verified</h3><p>Credits and payments are matched back to the original claim, so you know exactly what came home.</p></div>
        <div class="feature-card"><div class="ico">📦</div><h3>Finance-ready close</h3><p>Receive a period summary and an evidence pack your finance team and auditors can rely on.</p></div>
    </div>
</section>

<section class="section" aria-labelledby="commercials">
    <div class="section-head">
        <h2 id="commercials">Aligned to results</h2>
        <p>A monthly service fee covers the reconciliation work, plus a small success fee on amounts actually recovered. No recovery, no success fee.</p>
    </div>
    <div class="feature-grid" style="max-width:850px;margin:0 auto">
        <div class="feature-card"><h3>1. Share a sample</h3><p>We review your platform mix, settlement volume and current process.</p></div>
        <div class="feature-card"><h3>2. Agree the scope</h3><p>We confirm the close periods, order volume and commercial terms before any work starts.</p></div>
        <div class="feature-card"><h3>3. See the money move</h3><p>Monthly status, claim ageing and verified recoveries — with every next step visible.</p></div>
    </div>
</section>

<section class="section">
    <div class="cta-band">
        <h2>Let's find what your platforms owe you</h2>
        <p>Book a no-obligation scoping call. We'll tell you what we need and what to expect.</p>
        <a class="btn primary" href="{{ route('site.contact', ['interest' => 'managed_service']) }}">Book a scoping call</a>
    </div>
</section>
@endsection
