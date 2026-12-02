@extends('layouts.site')

@section('title', 'Quick-Commerce Growth Solutions for Brands | QcomOS')
@section('meta_description', 'Explore QcomOS workflows for Blinkit campaign management, quick-commerce sales analytics and settlement reconciliation. See the source data, process and product boundaries for each.')

@section('content')
<header class="detail-hero solutions-index-hero">
    <div class="detail-hero-copy"><nav class="breadcrumbs" aria-label="Breadcrumb"><a href="{{ route('site.home') }}">Home</a><span>›</span><span>Solutions</span></nav><span class="section-kicker">QcomOS solutions</span><h1>Three operating problems. One clearer way to work.</h1><p>Choose the workflow you need to improve. Each solution page explains the problem, the QcomOS process, the source data and what the product does not claim.</p><div class="btn-row"><a class="btn primary" href="{{ route('site.contact', ['interest' => 'demo']) }}">Talk through your workflow</a><a class="btn" href="{{ route('site.trust') }}">How we handle trust</a></div></div>
    <aside class="detail-hero-aside"><span class="aside-label">THE QCOMOS OPERATING MODEL</span><div class="aside-flow"><span>Source data</span><b>→</b><span>Useful signal</span><b>→</b><span>Reviewed next step</span></div><p>Direct Blinkit API for supported campaign actions. Sales and settlement reporting starts with files your team uploads.</p></aside>
</header>
<section class="section solutions-list-section"><div class="solution-list-grid">
    @foreach($solutions as $slug => $solution)
    <article class="solution-list-card"><span class="solution-card-number">{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</span><span class="section-kicker">{{ $solution['eyebrow'] }}</span><h2><a href="{{ route('site.solutions.show', $slug) }}">{{ $solution['title'] }}</a></h2><p>{{ $solution['answer'] }}</p><a class="text-link" href="{{ route('site.solutions.show', $slug) }}">Explore the workflow <span>→</span></a></article>
    @endforeach
</div></section>
@endsection
