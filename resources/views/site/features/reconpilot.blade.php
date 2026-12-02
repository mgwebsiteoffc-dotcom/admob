@extends('layouts.site')

@section('title', 'ReconPilot — quick-commerce settlement reconciliation | QcomOS')
@section('meta_description', 'Reconcile Blinkit, Zepto and Instamart settlements line by line. Detect short payments and overcharges, file claims with evidence, and recover what you are owed.')

@push('jsonld')
<script type="application/ld+json">
{
    "@@context": "https://schema.org",
    "@@type": "SoftwareApplication",
    "name": "QcomOS ReconPilot",
    "applicationCategory": "FinanceApplication",
    "operatingSystem": "Web",
    "description": "Quick-commerce settlement reconciliation: line-level matching, exception triage, claims lifecycle and audit-ready evidence packs."
}
</script>
<script type="application/ld+json">
{
    "@@context": "https://schema.org",
    "@@type": "Product",
    "name": "QcomOS ReconPilot",
    "brand": {"@@type": "Brand", "name": "QcomOS"},
    "category": "Quick-commerce settlement reconciliation",
    "description": "Line-level settlement matching, exception review, claims tracking and audit-ready evidence packs.",
    "url": "{{ route('site.feature', 'reconpilot') }}"
}
</script>
@endpush

@section('content')
<header class="hero" style="padding-bottom:30px">
    <span class="pill">🔍 ReconPilot</span>
    <h1>Every order matched. Every rupee accounted for.</h1>
    <p class="sub">Settlement files hide short payments, commission overcharges and missing returns. ReconPilot finds them line by line — and tracks every claim until the money is back.</p>
    <div class="btn-row">
        <a class="btn primary" href="{{ route('register') }}">Start free trial</a>
        <a class="btn" href="{{ route('site.contact', ['interest' => 'reconpilot']) }}">Request a ReconPilot walkthrough</a>
    </div>
</header>

<section class="section" aria-labelledby="recon-features">
    <div class="section-head">
        <h2 id="recon-features">From settlement file to recovered cash</h2>
    </div>
    <div class="feature-grid">
        <div class="feature-card"><div class="ico">📥</div><h3>Import in seconds</h3><p>Upload a settlement spreadsheet from your selling platform. Expected vs received is matched instantly, line by line.</p></div>
        <div class="feature-card"><div class="ico">⚠️</div><h3>Exceptions, not spreadsheets</h3><p>Short settlements, overcharges and mismatches become a prioritised list — sorted by money at stake, not row order.</p></div>
        <div class="feature-card"><div class="ico">✦</div><h3>One-click claims</h3><p>Turn an exception into a tracked claim with evidence attached. Portal case IDs, follow-up dates and stages in one view.</p></div>
        <div class="feature-card"><div class="ico">📦</div><h3>Audit-ready packs</h3><p>Generate a signed evidence pack per period — settlements, lines, claims and recoveries — ready for finance and auditors.</p></div>
        <div class="feature-card"><div class="ico">📈</div><h3>Recovery analytics</h3><p>Claimed vs recovered, success rate and ageing — so you always know what is stuck and what it is worth.</p></div>
        <div class="feature-card"><div class="ico">🔒</div><h3>Finance-grade controls</h3><p>Approver roles, full audit trail, and data that stays in your workspace. Nothing shared, nothing exported without you.</p></div>
    </div>
</section>

<section class="section" aria-labelledby="leakage">
    <div class="section-head">
        <h2 id="leakage">Where the money usually hides</h2>
    </div>
    <div style="max-width:760px;margin:0 auto">
        <div class="faq-item"><h3>Short settlements</h3><p>The payout is lower than the order value promised — often on a handful of high-value SKUs, invisible in totals.</p></div>
        <div class="faq-item"><h3>Commission overcharges</h3><p>Fees charged above your contracted rate. Small percentages, large annual numbers.</p></div>
        <div class="faq-item"><h3>Missing returns &amp; damages</h3><p>Returned or damaged stock that never made it back into the settlement as a credit.</p></div>
        <div class="faq-item"><h3>Ad-spend mismatches</h3><p>Charged spend that doesn't match your campaign reports — the leak nobody checks.</p></div>
    </div>
</section>

<section class="section">
    <div class="cta-band">
        <h2>Find your first leak this week</h2>
        <p>Import one settlement file. See exactly what you are owed.</p>
        <a class="btn primary" href="{{ route('register') }}">Start free trial</a>
    </div>
</section>
@endsection
