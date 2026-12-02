@extends('layouts.site')

@section('title', $meta['title'].' | QcomOS')
@section('meta_description', $meta['description'])
@section('canonical', route('site.blog.post', $slug))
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
    "author": {"@@type": "Organization", "name": "QcomOS"},
    "publisher": {"@@type": "Organization", "name": "QcomOS", "url": "{{ route('site.home') }}"},
    "mainEntityOfPage": "{{ route('site.blog.post', $slug) }}"
}
</script>
<script type="application/ld+json">
{
    "@@context": "https://schema.org",
    "@@type": "FAQPage",
    "mainEntity": [
        {"@@type": "Question", "name": "What should a quick-commerce sales dashboard show?", "acceptedAnswer": {"@@type": "Answer", "text": "Show sales value, units sold, daily trends, top products, top cities and clear date filters. Category and period comparisons help explain what changed."}},
        {"@@type": "Question", "name": "Can a sales report start from a CSV export?", "acceptedAnswer": {"@@type": "Answer", "text": "Yes. Use consistent product, city, category, date, quantity and sales value columns, and confirm how the source defines sales value."}},
        {"@@type": "Question", "name": "How often should brands review sales by city?", "acceptedAnswer": {"@@type": "Answer", "text": "Choose a cadence that matches your sales and planning cycles. Weekly reviews can show recent movement; monthly comparisons help identify sustained changes."}}
    ]
}
</script>
@endpush

@section('content')
<article class="article">
    <span class="tag">Sales reporting</span><span class="tag">Quick commerce</span>
    <h1>{{ $meta['title'] }}</h1>
    <div class="byline"><span>By {{ $meta['author'] }}</span><span>·</span><time datetime="{{ $meta['published_at'] }}">{{ \Carbon\Carbon::parse($meta['published_at'])->format('d M Y') }}</time><span>·</span><span>{{ $meta['reading_minutes'] }} min read</span></div>

    <p><strong>Quick-commerce sales reporting is the process of comparing sales value and units across products, categories, cities and dates.</strong> A useful report should help a brand team answer not only “how much did we sell?” but also “which products moved, where did they move, and how did the result change?”</p>
    <p>Many teams begin with platform exports and spreadsheets. That is a reasonable starting point, but recurring reviews become clearer when everyone uses consistent fields and looks at the same measures.</p>

    <h2>Start with a consistent sales report</h2>
    <p>For each sales row, keep the product name, city, category, date, quantity sold and sales value. Use the same spelling for a product and city every time. Consistent labels make filters and comparisons more reliable.</p>
    <p>Keep sales value distinct from units sold. Sales value answers how much the row contributed; quantity explains how many units moved. Looking at both can reveal whether a sales change came from volume, product mix or value per unit.</p>

    <h2>Compare performance by product and category</h2>
    <p>Rank products by both sales value and units. A product may lead in value without leading in units, while another may move quickly at a lower value per unit. Category rollups help teams see whether a change is broad or concentrated in a few items.</p>
    <ul>
        <li>Review top products by sales value and units sold.</li>
        <li>Compare category totals to see which groups are gaining or slowing.</li>
        <li>Check unusually large changes against the source report before making decisions.</li>
    </ul>

    <h2>Use city-level reporting to focus attention</h2>
    <p>City comparisons help identify where products are performing differently. Filter to one city when reviewing a local change, then compare its product mix with the wider business. Avoid drawing conclusions from a single short period; include enough dates to reduce day-to-day noise.</p>

    <h2>Compare a period with the one before it</h2>
    <p>A period-over-period comparison puts a date range in context. Compare the same number of days where possible, and check both sales value and units. If data is missing for some days, note that before treating a percentage change as a business trend.</p>
    <p>Useful questions include: Did units rise as well as sales value? Did one city or product account for most of the movement? Was the comparison period complete and prepared using the same definitions?</p>

    <h2>Make the report easy to repeat</h2>
    <p>Document the fields and date format your team expects. When updating a report, replace only the dates being refreshed rather than accidentally duplicating the same rows. Keep a source file or export reference so unusual results can be traced back.</p>
    <p>QcomOS SalesPilot is designed around this workflow: upload a sales CSV, filter by product, city, category and date, compare periods, and download a grouped report for the next review.</p>

    <h2>Frequently asked questions</h2>
    <h3>What should a quick-commerce sales dashboard show?</h3>
    <p>At minimum, show sales value, units sold, daily trend, top products, top cities and clear date filters. Category and period comparisons make it easier to understand what changed.</p>
    <h3>Can a sales report start from a CSV export?</h3>
    <p>Yes. A CSV is a practical starting point when it has consistent product, city, category, date, quantity and sales value columns. Confirm how the export defines its sales value before comparing reports.</p>
    <h3>How often should brands review sales by city?</h3>
    <p>Choose a review cadence that matches your sales and planning cycles. Weekly reviews can highlight recent movement; monthly comparisons provide a broader view of sustained changes.</p>

    <p><a class="btn primary" href="{{ route('site.contact', ['interest' => 'salespilot']) }}">Request a SalesPilot walkthrough</a></p>
    <p>Explore the <a href="{{ route('site.feature', 'salespilot') }}">SalesPilot sales analytics page</a>, or <a href="{{ route('site.contact', ['interest' => 'salespilot']) }}">ask our team a question</a>.</p>
</article>
@endsection
