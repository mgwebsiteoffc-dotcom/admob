@extends('layouts.site')

@section('title', 'Quick-Commerce Growth Solutions for Brands | QcomOS')
@section('meta_description', 'Explore QcomOS products for brand growth, quick-commerce sales insights and payout review. See how AdPilot, SalesPilot and ReconPilot fit your team’s needs.')

@section('content')
<header class="detail-hero solutions-index-hero">
    <div class="detail-hero-copy"><nav class="breadcrumbs" aria-label="Breadcrumb"><a href="{{ route('site.home') }}">Home</a><span>›</span><span>Solutions</span></nav><span class="section-kicker">QcomOS solutions</span><h1>Help every brand team make its next move clearer.</h1><p>Start with your team’s priority: stronger campaign decisions, a clearer view of sales, or more control over payout follow-up. See what each product can do today and what information it needs from your team.</p><div class="btn-row"><a class="btn primary" href="{{ route('site.contact', ['interest' => 'demo']) }}">Talk through your workflow</a><a class="btn" href="{{ route('site.trust') }}">How we handle trust</a></div></div>
    <aside class="detail-hero-aside"><span class="aside-label">MADE FOR BRAND TEAMS</span><div class="aside-flow"><span>Source data</span><b>→</b><span>Useful signal</span><b>→</b><span>Reviewed next step</span></div><p>Link an eligible Blinkit brand account for campaign work. Sales and payout reviews start with reports your team provides.</p></aside>
</header>
<section class="section solutions-list-section"><div class="solution-list-grid">
    @foreach($solutions as $slug => $solution)
    <article class="solution-list-card"><span class="solution-card-number">{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</span><span class="section-kicker">{{ $solution['eyebrow'] }}</span><h2><a href="{{ route('site.solutions.show', $slug) }}">{{ $solution['title'] }}</a></h2><p>{{ $solution['answer'] }}</p><a class="text-link" href="{{ route('site.solutions.show', $slug) }}">Explore the workflow <span>→</span></a></article>
    @endforeach
</div></section>
@endsection
