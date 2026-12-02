@extends('layouts.site')

@section('title', 'SalesPilot — quick-commerce sales analytics by product and city | QcomOS')
@section('meta_description', 'See quick-commerce sales by product, city, category and date with QcomOS SalesPilot. Import a sales CSV, compare periods, find top performers and request a walkthrough.')

@push('jsonld')
<script type="application/ld+json">
{
    "@@context": "https://schema.org",
    "@@type": "SoftwareApplication",
    "name": "QcomOS SalesPilot",
    "applicationCategory": "BusinessApplication",
    "operatingSystem": "Web",
    "description": "Quick-commerce sales reporting with product, city, category and date filters, period comparisons and downloadable reports.",
    "offers": {"@@type": "Offer", "url": "{{ route('site.contact', ['interest' => 'salespilot']) }}", "priceCurrency": "INR", "availability": "https://schema.org/InStock"}
}
</script>
<script type="application/ld+json">
{
    "@@context": "https://schema.org",
    "@@type": "FAQPage",
    "mainEntity": [
        {"@@type": "Question", "name": "What does SalesPilot show?", "acceptedAnswer": {"@@type": "Answer", "text": "SalesPilot reports sales value and units by product, city, category and date, with daily trends, period comparisons and downloadable breakdowns."}},
        {"@@type": "Question", "name": "How do I add sales data to SalesPilot?", "acceptedAnswer": {"@@type": "Answer", "text": "Upload a CSV with item name, city, category, date, quantity sold and sales value. You can refresh dates, append rows or replace the saved report."}},
        {"@@type": "Question", "name": "Can I compare sales across cities and periods?", "acceptedAnswer": {"@@type": "Answer", "text": "Yes. Filter by city, product, category or date, compare the selected period with the prior period, and export the grouped results."}},
        {"@@type": "Question", "name": "Does SalesPilot connect directly to marketplaces?", "acceptedAnswer": {"@@type": "Answer", "text": "SalesPilot currently uses sales CSV reports uploaded by your team. The report reflects the source file and the column definitions used for import."}}
    ]
}
</script>
@endpush

@section('content')
<header class="hero" style="padding-bottom:30px">
    <span class="pill">◩ SalesPilot · sales intelligence</span>
    <h1>Know what sells, where it sells, and what changed.</h1>
    <p class="sub">Turn quick-commerce sales reports into a clear view of products, cities and categories. Find your best performers, compare periods and give every team the same numbers to work from.</p>
    <div class="btn-row">
        <a class="btn primary" href="{{ route('site.contact', ['interest' => 'salespilot']) }}">Request a SalesPilot walkthrough</a>
        <a class="btn" href="{{ route('site.pricing') }}">Explore plans</a>
    </div>
    <p style="margin-top:14px;color:var(--faint);font-size:12px">Start with a CSV sales report · No new system to install</p>
</header>

<section class="section" aria-labelledby="salespilot-outcomes">
    <div class="section-head">
        <h2 id="salespilot-outcomes">A practical sales dashboard for quick-commerce teams</h2>
        <p>Move beyond totals and see the product and location patterns behind your sales.</p>
    </div>
    <div class="feature-grid">
        <article class="feature-card"><div class="ico">📍</div><h3>Compare city performance</h3><p>See which cities contribute the most sales and units. Use location filters to focus a review on one market or compare across your footprint.</p></article>
        <article class="feature-card"><div class="ico">📦</div><h3>Find winning products</h3><p>Rank products by sales value or units sold. Break results down by category to spot what is moving and where more attention may help.</p></article>
        <article class="feature-card"><div class="ico">📈</div><h3>Follow sales over time</h3><p>Review daily trends, choose a month or date range, and compare the selected period with the period immediately before it.</p></article>
        <article class="feature-card"><div class="ico">🔎</div><h3>Filter to the question</h3><p>Combine city, product, category and date filters to answer focused questions without rebuilding a spreadsheet every time.</p></article>
        <article class="feature-card"><div class="ico">⬇</div><h3>Share a clear breakdown</h3><p>Group filtered results by product, city, category, month or date, then download a CSV for your next review.</p></article>
        <article class="feature-card"><div class="ico">🔐</div><h3>Keep brand data separate</h3><p>Sales reports stay in your brand workspace. Your team can review the same saved data without passing around local files.</p></article>
    </div>
</section>

<section class="section" aria-labelledby="salespilot-start">
    <div class="section-head">
        <h2 id="salespilot-start">Get started with the reports you already have</h2>
        <p>SalesPilot is designed to make existing sales exports easier to explore.</p>
    </div>
    <div class="feature-grid" style="max-width:980px;margin:0 auto">
        <article class="feature-card"><h3>1. Prepare your sales export</h3><p>Use columns for item name, city, category, date, units sold and sales value. Download the in-app sample template if you need a starting point.</p></article>
        <article class="feature-card"><h3>2. Refresh the dates you need</h3><p>Upload a CSV and choose whether to refresh matching dates, add rows, or replace the saved sales report.</p></article>
        <article class="feature-card"><h3>3. Explore and share</h3><p>Filter the dashboard, compare periods and export a grouped view for your team.</p></article>
    </div>
    <p style="max-width:760px;margin:20px auto 0;color:var(--muted);font-size:12px;text-align:center">Sales value is read from the sales value column in your file. Your team controls the report dates and contents when uploading; SalesPilot does not claim a live sales API connection to each marketplace.</p>
</section>

<section class="section" aria-labelledby="salespilot-faq">
    <div class="section-head"><span class="section-kicker">SalesPilot FAQs</span><h2 id="salespilot-faq">Answers about your sales exports.</h2></div>
    <div class="solution-faq-grid">
        <article><h3>Does SalesPilot connect directly to marketplaces?</h3><p>SalesPilot currently uses sales CSV reports uploaded by your team. The report reflects the source file and the column definitions used for import.</p></article>
        <article><h3>Which data can I explore?</h3><p>Review sales value and units by product, city, category and date, filter results, compare periods and export grouped reports.</p></article>
        <article><h3>How do I avoid inaccurate comparisons?</h3><p>Use equivalent reporting windows, review duplicates and confirm the sales value and date definitions in each source export before comparing.</p></article>
        <article><h3>Can I refresh existing report data?</h3><p>Yes. During upload, choose the available import behavior—refresh matching dates, append rows or replace the saved report—and review the selected period.</p></article>
    </div>
</section>

<section class="section">
    <div class="cta-band">
        <h2>Bring your sales story into focus</h2>
        <p>Tell us about your brand and we’ll walk you through SalesPilot and the right QcomOS plan.</p>
        <a class="btn primary" href="{{ route('site.contact', ['interest' => 'salespilot']) }}">Request a call about SalesPilot</a>
    </div>
</section>
@endsection
