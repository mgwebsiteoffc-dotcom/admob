@extends('layouts.site')

@section('title', 'Quick-commerce growth playbook — QcomOS blog')
@section('meta_description', 'Practical guides for Indian D2C brands on Blinkit advertising, quick-commerce settlement reconciliation, ROAS, recovery and profitable growth.')

@section('content')
<section class="section">
    <div class="section-head">
        <span class="pill">QcomOS field notes</span>
        <h1 style="font-size:36px;font-weight:800;letter-spacing:-.02em">The quick-commerce growth playbook</h1>
        <p>Practical, operator-written guides to grow your Blinkit ads and recover every settlement rupee.</p>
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
