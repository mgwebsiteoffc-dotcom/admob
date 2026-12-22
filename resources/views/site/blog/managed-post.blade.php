@extends('layouts.site')

@section('title', $post->seo_title ?: $post->title.' | QcomOS Insights')
@section('meta_description', $post->meta_description ?: $post->excerpt)
@section('canonical', $post->canonical_url ?: route('site.blog.post', $post->slug))
@section('og_type', 'article')

@push('jsonld')
<script type="application/ld+json">
{
    "@@context": "https://schema.org",
    "@@type": "Article",
    "headline": {!! json_encode($post->title, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!},
    "description": {!! json_encode($post->meta_description ?: $post->excerpt, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!},
    "datePublished": "{{ $post->published_at->toIso8601String() }}",
    "dateModified": "{{ $post->updated_at->toIso8601String() }}",
    "author": {"@@type": "Organization", "name": {!! json_encode($post->author, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!}},
    "publisher": {"@@type": "Organization", "name": "QcomOS", "url": "{{ route('site.home') }}"},
    "mainEntityOfPage": {"@@type": "WebPage", "@@id": {!! json_encode($post->canonical_url ?: route('site.blog.post', $post->slug), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!}},
    "keywords": {!! json_encode($post->tags ?: [], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!}
}
</script>
@if($post->faqs)
<script type="application/ld+json">
{
    "@@context": "https://schema.org",
    "@@type": "FAQPage",
    "mainEntity": [
        @foreach($post->faqs as $faq)
        {"@@type": "Question", "name": {!! json_encode($faq['q'], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!}, "acceptedAnswer": {"@@type": "Answer", "text": {!! json_encode($faq['a'], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!}}}@if(!$loop->last),@endif
        @endforeach
    ]
}
</script>
@endif
@endpush

@section('content')
<article class="article">
    <nav class="breadcrumbs" aria-label="Breadcrumb">
        <a href="{{ route('site.home') }}">Home</a><span>›</span>
        <a href="{{ route('site.blog') }}">Insights</a><span>›</span>
        <span aria-current="page">{{ $post->title }}</span>
    </nav>
    <div class="article-tags">
        @foreach($post->tags ?: [] as $tag)<span class="tag">{{ $tag }}</span>@endforeach
    </div>
    <h1>{{ $post->title }}</h1>
    <p class="article-excerpt">{{ $post->excerpt }}</p>
    <div class="byline">
        <span>By {{ $post->author }}</span>
        <span aria-hidden="true">·</span>
        <time datetime="{{ $post->published_at->toDateString() }}">{{ $post->published_at->format('M j, Y') }}</time>
        <span aria-hidden="true">·</span>
        <span>{{ max(1, (int) ceil(str_word_count(strip_tags($post->body)) / 200)) }} min read</span>
    </div>
    <div class="article-content">{!! $bodyHtml !!}</div>

    @if($post->faqs)
        <section class="article-faqs" aria-labelledby="article-faq-title">
            <h2 id="article-faq-title">Common questions</h2>
            @foreach($post->faqs as $faq)
                <div class="faq-item"><h3>{{ $faq['q'] }}</h3><p>{{ $faq['a'] }}</p></div>
            @endforeach
        </section>
    @endif

    <aside class="article-cta">
        <h2>Put the insight to work for your brand</h2>
        <p>See how QcomOS supports campaign decisions, sales reviews and payout follow-up for quick-commerce teams.</p>
        <a class="btn primary" href="{{ route('site.contact', ['interest' => 'demo']) }}">Book a brand walkthrough</a>
    </aside>
</article>
@endsection
