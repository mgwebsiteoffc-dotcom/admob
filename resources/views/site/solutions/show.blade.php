@extends('layouts.site')

@section('title', $solution['seo_title'])
@section('meta_description', $solution['description'])

@push('jsonld')
<script type="application/ld+json">
{
    "@@context":"https://schema.org",
    "@@type":"WebPage",
    "name":{!! json_encode($solution['title']) !!},
    "description":{!! json_encode($solution['description']) !!},
    "url":"{{ route('site.solutions.show', $slug) }}",
    "isPartOf":{"@@type":"WebSite","name":"QcomOS","url":"{{ route('site.home') }}"},
    "mainEntity":{"@@type":"SoftwareApplication","name":"QcomOS {{ config('qcomos.products.'.$solution['feature']) }}","applicationCategory":"BusinessApplication","operatingSystem":"Web","provider":{"@@type":"Organization","name":"QcomOS"}}
}
</script>
<script type="application/ld+json">
{
    "@@context":"https://schema.org",
    "@@type":"FAQPage",
    "mainEntity":[
        @foreach($solution['faqs'] as $faq)
        {"@@type":"Question","name":{!! json_encode($faq['q']) !!},"acceptedAnswer":{"@@type":"Answer","text":{!! json_encode($faq['a']) !!}}}@if(!$loop->last),@endif
        @endforeach
    ]
}
</script>
@endpush

@section('content')
<header class="detail-hero solution-detail-hero">
    <div class="detail-hero-copy"><nav class="breadcrumbs" aria-label="Breadcrumb"><a href="{{ route('site.home') }}">Home</a><span>›</span><a href="{{ route('site.solutions.index') }}">Solutions</a><span>›</span><span>{{ $solution['eyebrow'] }}</span></nav><span class="section-kicker">{{ $solution['eyebrow'] }}</span><h1>{{ $solution['title'] }}</h1><p>{{ $solution['answer'] }}</p><div class="btn-row"><a class="btn primary" href="{{ route('site.feature', $solution['feature']) }}">{{ $solution['feature_label'] }} <span>→</span></a><a class="btn" href="{{ route('site.contact', ['interest' => $solution['feature']]) }}">Talk to our team</a></div></div>
    <aside class="detail-hero-aside"><span class="aside-label">THE SHORT ANSWER</span><p class="answer-card-text">{{ $solution['answer'] }}</p><a href="#workflow">How the workflow works ↓</a></aside>
</header>
<div class="solution-content">
    <section class="solution-problem-block"><div><span class="section-kicker">The problem</span><h2>Why this work gets difficult</h2></div><p>{{ $solution['problem'] }}</p></section>
    <section class="solution-workflow-block" id="workflow"><div class="section-head"><span class="section-kicker">A practical workflow</span><h2>From source data to a clear next step.</h2><p>QcomOS supports the repeatable parts while keeping account permissions, source quality and business judgement visible.</p></div><div class="solution-workflow-grid">
        @foreach($solution['workflow'] as $step)<article><span class="workflow-step-number">{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</span><h3>{{ $step['title'] }}</h3><p>{{ $step['body'] }}</p></article>@endforeach
    </div></section>
    <section class="solution-capability-block"><div><span class="section-kicker">What QcomOS supports</span><h2>Capabilities and boundaries, side by side.</h2><p>Use this checklist to decide whether the workflow matches your process.</p></div><div class="capability-columns"><article><h3><span>✓</span> Supported capabilities</h3><ul>@foreach($solution['capabilities'] as $capability)<li>{{ $capability }}</li>@endforeach</ul></article><article class="boundary-column"><h3><span>!</span> Important boundaries</h3><ul>@foreach($solution['boundaries'] as $boundary)<li>{{ $boundary }}</li>@endforeach</ul></article></div></section>
    <section class="solution-faq-block"><div class="section-head"><span class="section-kicker">Frequently asked questions</span><h2>Specific answers for this workflow.</h2></div><div class="solution-faq-grid">@foreach($solution['faqs'] as $faq)<article><h3>{{ $faq['q'] }}</h3><p>{{ $faq['a'] }}</p></article>@endforeach</div></section>
    <section class="solution-bottom-cta"><div><span class="section-kicker">Make it specific to your brand</span><h2>Bring your current process into the conversation.</h2><p>Tell us your platform, source files and biggest operational question. We can walk through what fits today and what needs a different process.</p></div><a class="btn primary" href="{{ route('site.contact', ['interest' => $solution['feature']]) }}">Discuss this workflow <span>→</span></a></section>
    <nav class="solution-related" aria-label="Related solutions"><span>Explore other QcomOS solutions:</span>@foreach(config('solutions.pages') as $relatedSlug => $related)@if($relatedSlug !== $slug)<a href="{{ route('site.solutions.show', $relatedSlug) }}">{{ $related['title'] }} →</a>@endif @endforeach</nav>
</div>
@endsection
