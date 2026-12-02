@extends('layouts.site')

@section('title', 'QcomOS Field Notes | Quick-Commerce Campaigns, Sales & Settlements')
@section('meta_description', 'Practical guides for quick-commerce teams on Blinkit campaign decisions, CSV-based sales reporting, payout reconciliation and operational controls.')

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
