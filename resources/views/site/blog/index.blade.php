@extends('layouts.site')

@section('title', 'QcomOS Field Notes | Quick-Commerce Campaigns, Sales & Settlements')
@section('meta_description', 'Practical guides for quick-commerce brands on Blinkit campaign planning, sales insights by city and product, and marketplace payout reviews.')

@push('jsonld')
<script type="application/ld+json">
{
    "@@context": "https://schema.org",
    "@@type": "CollectionPage",
    "name": "QcomOS insights for quick-commerce brands",
    "description": "Practical guidance for brand teams on campaign planning, sales insights and payout review.",
    "mainEntity": {
        "@@type": "ItemList",
        "itemListElement": [
            @foreach($posts as $slug => $post)
            {"@@type": "ListItem", "position": {{ $loop->iteration }}, "url": "{{ route('site.blog.post', $slug) }}", "name": {!! json_encode($post['title'], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!}}@if(!$loop->last),@endif
            @endforeach
        ]
    }
}
</script>
@endpush

@section('content')
<section class="section">
    <div class="section-head">
        <span class="pill">QcomOS field notes</span>
        <h1 style="font-size:36px;font-weight:800;letter-spacing:-.02em">Operating notes for a faster commerce era.</h1>
        <p>Clear, practical guidance on campaign decisions, sales-report context and settlement follow-up—without universal benchmarks or promised outcomes.</p>
    </div>

    <div class="blog-grid">
        @foreach($posts as $slug => $post)
            <article class="blog-card">
                <div>@foreach($post['tags'] as $tag)<span class="tag">{{ $tag }}</span>@endforeach</div>
                <h2><a href="{{ route('site.blog.post', $slug) }}">{{ $post['title'] }}</a></h2>
                <p>{{ $post['description'] }}</p>
                <div class="meta">{{ \Illuminate\Support\Carbon::parse($post['published_at'])->format('M j, Y') }} · {{ $post['reading_minutes'] }} min read</div>
            </article>
        @endforeach
    </div>
</section>
@endsection
