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
    <nav aria-label="Breadcrumb" style="font-size:13px;color:var(--muted);margin-bottom:20px"><a href="{{ route('site.blog') }}">Blog</a> / Settlement reconciliation</nav>
    <div>@foreach($meta['tags'] as $tag)<span class="tag">{{ $tag }}</span>@endforeach</div>
    <h1>{{ $meta['title'] }}</h1>
    <p style="color:var(--muted);font-size:16px;line-height:1.6">A settlement total can look plausible while individual orders, deductions and credits still need review. Here is a repeatable way for finance and operations teams to investigate payout differences, organize evidence and track the outcome—without assuming every variance is an error or recoverable amount.</p>
    <div class="byline"><span>By {{ $meta['author'] }}</span><span>·</span><time datetime="{{ $meta['published_at'] }}">{{ \Illuminate\Support\Carbon::parse($meta['published_at'])->format('F j, Y') }}</time><span>·</span><span>{{ $meta['reading_minutes'] }} min read</span></div>

    <h2>Why settlement totals are not enough</h2>
    <p>Marketplaces and quick-commerce platforms combine order value, commissions, promotions, cancellations, returns, taxes and adjustments into settlement files. A payout that is close to the sales total is not proof that every order was paid correctly. The useful unit is the order line, matched to the platform's deduction or credit and then to the bank deposit.</p>

    <h2>Four common places to investigate</h2>
    <ul>
        <li><strong>Missing or short order credits:</strong> the order is marked fulfilled but the expected amount is absent or reduced.</li>
        <li><strong>Fee-rate differences:</strong> a commission, service fee or promotional deduction does not match the agreed rate.</li>
        <li><strong>Returns and damage adjustments:</strong> a return is charged without the matching inventory or credit treatment.</li>
        <li><strong>Duplicate or unexplained deductions:</strong> the same adjustment appears more than once, or has no clear order reference.</li>
    </ul>
    <p>These are checks, not assumptions that every difference is an error. Some adjustments are valid; the contract, platform policy and transaction detail determine what can be disputed.</p>

    <h2>A five-step monthly close</h2>
    <ol>
        <li><strong>Gather source files:</strong> settlement details, order-level reports, returns, rate cards and bank credits for the same period.</li>
        <li><strong>Normalize the period:</strong> note time zones, payout dates and the platform's definition of an order date.</li>
        <li><strong>Match line by line:</strong> compare order identifiers, item values, fees, taxes and adjustments.</li>
        <li><strong>Prioritize exceptions:</strong> sort by value and filing deadline; group repeated patterns to spot systemic issues.</li>
        <li><strong>Track through resolution:</strong> keep the evidence, case reference, owner, next follow-up and recovery amount together.</li>
    </ol>

    <h2>Build a claim that can be resolved</h2>
    <p>A strong claim is specific and easy to verify. Include the order reference, payout period, expected amount, amount received, the calculation behind the difference and supporting records. Keep one claim per issue where the portal requires it, and record the submission date and response deadline.</p>
    <p>After a credit appears, match it back to the original exception. Otherwise, a recovery can sit in a later statement without ever closing the original case in your books.</p>

    <h2>Measure the process, not only the recovery</h2>
    <p>Track the value under review, amount claimed, amount accepted, amount received, age of open cases and time spent on each close. Those measures show whether the process is working and where repeated errors deserve attention. Never count a submitted claim as money recovered.</p>

    <h2>When to bring in help</h2>
    <p>If closes are delayed, exceptions repeat, or claims remain untracked, a more consistent process may help. QcomOS ReconPilot organizes uploaded settlement lines and exception follow-up. A managed engagement, if appropriate, is scoped separately with responsibilities and commercial terms confirmed in writing.</p>
    <p><a href="{{ route('site.feature', 'reconpilot') }}">See ReconPilot</a> · <a href="{{ route('site.feature', 'managed-reconciliation') }}">Explore managed reconciliation</a></p>
</article>
@endsection
