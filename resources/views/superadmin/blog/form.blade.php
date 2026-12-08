@extends('layouts.superadmin')

@php($editing = $mode === 'edit')
@section('title', $editing ? 'Edit blog post' : 'Write a blog post')
@section('crumb', 'Website · blog content')
@section('topbar-actions')
    <a class="btn" href="{{ route('superadmin.blog.index') }}">Back to posts</a>
    @if($editing && $post->status === 'published' && $post->published_at && $post->published_at->isPast())
        <a class="btn" target="_blank" rel="noopener" href="{{ route('site.blog.post', $post->slug) }}">View live article ↗</a>
    @endif
@endsection

@section('content')
<form class="blog-admin-form" method="POST" action="{{ $editing ? route('superadmin.blog.update', $post) : route('superadmin.blog.store') }}">
    @csrf
    @if($editing) @method('PUT') @endif

    <div class="grid blog-admin-layout" style="grid-template-columns:minmax(0,1fr) 320px;align-items:start;gap:20px">
        <div>
            <div class="card">
                <div class="card-head"><h2>Article</h2></div>
                <div class="card-body">
                    <label class="label" for="title">Title</label>
                    <input class="input" id="title" name="title" value="{{ old('title', $post->title) }}" maxlength="180" required>
                    @error('title')<p class="field-error">{{ $message }}</p>@enderror

                    <label class="label mt-md" for="slug">URL slug</label>
                    <div class="input-with-prefix"><span>{{ url('/blog') }}/</span><input class="input" id="slug" name="slug" value="{{ old('slug', $post->slug) }}" maxlength="180" required></div>
                    @error('slug')<p class="field-error">{{ $message }}</p>@enderror

                    <label class="label mt-md" for="excerpt">Short summary</label>
                    <textarea class="input" id="excerpt" name="excerpt" rows="3" maxlength="320" required>{{ old('excerpt', $post->excerpt) }}</textarea>
                    <div class="help">Used on the insights page and as a fallback search description. Keep it useful and specific.</div>
                    @error('excerpt')<p class="field-error">{{ $message }}</p>@enderror

                    <label class="label mt-md" for="body">Article body</label>
                    <textarea class="input blog-editor" id="body" name="body" rows="24" required>{{ old('body', $post->body) }}</textarea>
                    <div class="help">Safe Markdown supported: # and ## headings, - or 1. lists, &gt; quotes, **bold**, *italic*, and [link text](https://example.com). Raw HTML is displayed as text.</div>
                    @error('body')<p class="field-error">{{ $message }}</p>@enderror

                    <label class="label mt-md" for="faq_text">Optional answer-engine FAQs</label>
                    <textarea class="input" id="faq_text" name="faq_text" rows="5" placeholder="How does this help my brand? | It helps teams...&#10;What data do I need? | Start with...">{{ old('faq_text', collect($post->faqs ?: [])->map(fn ($faq) => $faq['q'].' | '.$faq['a'])->implode("\n")) }}</textarea>
                    <div class="help">One question and answer per line, separated by a vertical bar. These are shown in the article and included in FAQ structured data.</div>
                    @error('faq_text')<p class="field-error">{{ $message }}</p>@enderror
                </div>
            </div>

            <div class="card mt-lg">
                <div class="card-head"><h2>Search appearance</h2></div>
                <div class="card-body">
                    <label class="label" for="seo_title">SEO title</label>
                    <input class="input" id="seo_title" name="seo_title" value="{{ old('seo_title', $post->seo_title) }}" maxlength="180" placeholder="Defaults to the article title">
                    @error('seo_title')<p class="field-error">{{ $message }}</p>@enderror

                    <label class="label mt-md" for="meta_description">Meta description</label>
                    <textarea class="input" id="meta_description" name="meta_description" rows="3" maxlength="320" placeholder="Defaults to the short summary">{{ old('meta_description', $post->meta_description) }}</textarea>
                    <div class="help"><span id="meta-count">{{ mb_strlen(old('meta_description', $post->meta_description ?: '')) }}</span>/320 characters</div>
                    @error('meta_description')<p class="field-error">{{ $message }}</p>@enderror

                    <label class="label mt-md" for="canonical_url">Canonical URL <span class="dim">(optional)</span></label>
                    <input class="input" type="url" id="canonical_url" name="canonical_url" value="{{ old('canonical_url', $post->canonical_url) }}" maxlength="2048" placeholder="Leave blank to use this article URL">
                    @error('canonical_url')<p class="field-error">{{ $message }}</p>@enderror
                </div>
            </div>
        </div>

        <aside>
            <div class="card">
                <div class="card-head"><h2>Publish</h2></div>
                <div class="card-body">
                    <label class="label" for="status">Status</label>
                    <select class="input" id="status" name="status" required>
                        @foreach(['draft' => 'Draft', 'published' => 'Published'] as $value => $label)
                            <option value="{{ $value }}" @selected(old('status', $post->status ?: 'draft') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('status')<p class="field-error">{{ $message }}</p>@enderror

                    <label class="label mt-md" for="published_at">Publish date</label>
                    <input class="input" type="datetime-local" id="published_at" name="published_at" value="{{ old('published_at', $post->published_at?->format('Y-m-d\TH:i')) }}">
                    <div class="help">Choose a future date to schedule. A published post is public once this date arrives.</div>
                    @error('published_at')<p class="field-error">{{ $message }}</p>@enderror

                    <label class="label mt-md" for="author">Author display name</label>
                    <input class="input" id="author" name="author" value="{{ old('author', $post->author ?: 'QcomOS team') }}" maxlength="120" required>
                    @error('author')<p class="field-error">{{ $message }}</p>@enderror

                    <label class="label mt-md" for="tags_text">Topics / tags</label>
                    <input class="input" id="tags_text" name="tags_text" value="{{ old('tags_text', implode(', ', $post->tags ?: [])) }}" maxlength="600" placeholder="Blinkit, Sales reporting">
                    <div class="help">Separate tags with commas. These appear on the article and in its structured metadata.</div>
                    @error('tags_text')<p class="field-error">{{ $message }}</p>@enderror

                    <button class="btn primary w-full mt-lg" type="submit">{{ $editing ? 'Save changes' : 'Create post' }}</button>
                </div>
            </div>

            @if($editing)
                <div class="card mt-lg">
                    <div class="card-body">
                        <strong>Delete this post?</strong>
                        <p class="dim">This removes the managed article from the public site and editorial list.</p>
                        <button class="btn danger" type="submit" form="delete-post" onclick="return confirm('Delete this post permanently?')">Delete post</button>
                    </div>
                </div>
            @endif
        </aside>
    </div>
</form>
@if($editing)
<form id="delete-post" method="POST" action="{{ route('superadmin.blog.destroy', $post) }}" hidden>@csrf @method('DELETE')</form>
@endif

<script>
    const titleField = document.getElementById('title');
    const slugField = document.getElementById('slug');
    const seoDescription = document.getElementById('meta_description');
    const metaCount = document.getElementById('meta-count');
    const initialSlug = slugField.value;
    let slugTouched = {{ old('slug') ? 'true' : ($editing ? 'true' : 'false') }};
    slugField.addEventListener('input', () => { slugTouched = true; });
    titleField.addEventListener('input', () => {
        if (!slugTouched) slugField.value = titleField.value.toLowerCase().trim().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '');
    });
    if (initialSlug) slugField.value = initialSlug;
    seoDescription.addEventListener('input', () => { metaCount.textContent = seoDescription.value.length; });
</script>
@endsection
