@extends('layouts.superadmin')

@section('title', 'Blog content')
@section('crumb', 'Website · editorial management')
@section('topbar-actions')
    <a class="btn primary" href="{{ route('superadmin.blog.create') }}">Write a post</a>
@endsection

@section('content')
<div class="grid grid-3">
    <div class="stat"><div class="label">All managed posts</div><div class="value">{{ number_format($counts['all']) }}</div></div>
    <div class="stat"><div class="label">Drafts</div><div class="value">{{ number_format($counts['draft']) }}</div></div>
    <div class="stat"><div class="label">Published</div><div class="value">{{ number_format($counts['published']) }}</div></div>
</div>

<div class="card mt-lg">
    <div class="card-head">
        <h2>{{ number_format($posts->total()) }} managed posts</h2>
        <form method="GET" class="filter-bar" style="margin:0 0 0 auto">
            <input class="input" type="search" name="q" value="{{ $filters['q'] }}" placeholder="Search posts" aria-label="Search posts">
            <select class="input" name="status" aria-label="Filter by publication status">
                @foreach(['all' => 'All posts', 'draft' => 'Drafts', 'published' => 'Published'] as $value => $label)
                    <option value="{{ $value }}" @selected($filters['status'] === $value)>{{ $label }}</option>
                @endforeach
            </select>
            <button class="btn sm" type="submit">Filter</button>
        </form>
    </div>
    <div class="table-wrap">
        <table class="tbl">
            <thead><tr><th>Post</th><th>Status</th><th>SEO</th><th>Updated</th><th></th></tr></thead>
            <tbody>
            @forelse($posts as $post)
                <tr>
                    <td><strong>{{ $post->title }}</strong><br><span class="dim">/{{ $post->slug }}</span><br><span class="dim">{{ \Illuminate\Support\Str::limit($post->excerpt, 100) }}</span></td>
                    <td><x-status-badge :value="$post->status" />@if($post->status === 'published' && $post->published_at?->isFuture())<br><span class="dim">Scheduled</span>@endif</td>
                    <td><span class="dim">{{ count($post->tags ?: []) }} topics · {{ count($post->faqs ?: []) }} FAQs</span></td>
                    <td class="dim">{{ $post->updated_at->format('d M Y') }}</td>
                    <td><a class="btn sm" href="{{ route('superadmin.blog.edit', $post) }}">Edit</a></td>
                </tr>
            @empty
                <tr><td colspan="5" class="empty"><div class="big">No managed posts yet</div>Write a post to start building your editorial library. Existing legacy articles remain live.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $posts->links() }}
</div>

<div class="card mt-lg">
    <div class="card-body">
        <strong>Editorial note</strong>
        <p class="dim">New managed articles support SEO titles, descriptions, canonical URLs, topic tags, structured Article data and optional FAQ content for answer engines. Existing hand-authored articles remain published as before.</p>
    </div>
</div>
@endsection
