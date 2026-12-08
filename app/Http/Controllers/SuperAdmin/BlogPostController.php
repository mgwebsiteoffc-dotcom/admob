<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\BlogPost;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Illuminate\Support\Str;

class BlogPostController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->string('status')->toString();
        $search = trim($request->string('q')->toString());
        $query = BlogPost::query();

        if (in_array($status, ['draft', 'published'], true)) {
            $query->where('status', $status);
        }
        if ($search !== '') {
            $query->where(function ($builder) use ($search): void {
                $builder->where('title', 'like', '%'.$search.'%')
                    ->orWhere('slug', 'like', '%'.$search.'%')
                    ->orWhere('excerpt', 'like', '%'.$search.'%');
            });
        }

        return view('superadmin.blog.index', [
            'posts' => $query->orderByDesc('updated_at')->paginate(25)->withQueryString(),
            'filters' => ['status' => $status ?: 'all', 'q' => $search],
            'counts' => [
                'all' => BlogPost::count(),
                'draft' => BlogPost::where('status', 'draft')->count(),
                'published' => BlogPost::where('status', 'published')->count(),
            ],
        ]);
    }

    public function create(): View
    {
        return view('superadmin.blog.form', ['post' => new BlogPost(), 'mode' => 'create']);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validatedData($request);
        if ($data['status'] === 'published' && empty($data['published_at'] ?? null)) {
            $data['published_at'] = now();
        }

        $data['created_by'] = $request->user()->id;
        $post = BlogPost::create($data);

        return redirect()->route('superadmin.blog.edit', $post)->with('status', 'Blog post saved.');
    }

    public function edit(BlogPost $post): View
    {
        return view('superadmin.blog.form', ['post' => $post, 'mode' => 'edit']);
    }

    public function update(Request $request, BlogPost $post): RedirectResponse
    {
        $data = $this->validatedData($request, $post);
        if ($data['status'] === 'published' && empty($data['published_at'] ?? null)) {
            $data['published_at'] = $post->published_at ?: now();
        }

        $post->update($data);

        return redirect()->route('superadmin.blog.edit', $post)->with('status', 'Blog post updated.');
    }

    public function destroy(BlogPost $post): RedirectResponse
    {
        $post->delete();

        return redirect()->route('superadmin.blog.index')->with('status', 'Blog post deleted.');
    }

    private function validatedData(Request $request, ?BlogPost $post = null): array
    {
        $request->merge(['slug' => Str::slug($request->input('slug') ?: $request->input('title', ''))]);
        $staticSlugs = array_keys(config('blog.posts', []));

        $data = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'slug' => [
                'required', 'string', 'max:180', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                Rule::unique('blog_posts', 'slug')->ignore($post?->id),
                Rule::notIn($staticSlugs),
            ],
            'excerpt' => ['required', 'string', 'max:320'],
            'body' => ['required', 'string', 'min:40', 'max:60000'],
            'author' => ['required', 'string', 'max:120'],
            'tags_text' => ['nullable', 'string', 'max:600'],
            'seo_title' => ['nullable', 'string', 'max:180'],
            'meta_description' => ['nullable', 'string', 'max:320'],
            'canonical_url' => ['nullable', 'url', 'max:2048'],
            'faq_text' => ['nullable', 'string', 'max:10000', function (string $attribute, mixed $value, \Closure $fail): void {
                foreach (preg_split('/\\R/u', (string) $value) ?: [] as $line) {
                    if (trim($line) !== '' && (! str_contains($line, '|') || trim(strstr($line, '|', true)) === '' || trim(substr(strstr($line, '|'), 1)) === '')) {
                        $fail('Each FAQ line must use “Question | Answer”, with both parts filled in.');
                        return;
                    }
                }
            }],
            'status' => ['required', Rule::in(['draft', 'published'])],
            'published_at' => ['nullable', 'date'],
        ]);

        $data['tags'] = collect(explode(',', (string) ($data['tags_text'] ?? '')))
            ->map(fn (string $tag) => trim($tag))
            ->filter()
            ->unique()
            ->take(12)
            ->values()
            ->all();
        $data['faqs'] = collect(preg_split('/\\R/u', (string) ($data['faq_text'] ?? '')) ?: [])
            ->map(function (string $line): ?array {
                if (trim($line) === '') {
                    return null;
                }
                [$question, $answer] = explode('|', $line, 2);
                return ['q' => trim($question), 'a' => trim($answer)];
            })
            ->filter()
            ->values()
            ->all();
        $data['tags'] = $data['tags'] ?: null;
        $data['faqs'] = $data['faqs'] ?: null;
        $data['seo_title'] = ($data['seo_title'] ?? null) ?: null;
        $data['meta_description'] = ($data['meta_description'] ?? null) ?: null;
        $data['canonical_url'] = ($data['canonical_url'] ?? null) ?: null;
        unset($data['tags_text'], $data['faq_text']);

        return $data;
    }
}
