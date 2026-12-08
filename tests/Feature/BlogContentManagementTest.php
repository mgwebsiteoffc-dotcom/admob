<?php

namespace Tests\Feature;

use App\Models\BlogPost;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BlogContentManagementTest extends TestCase
{
    use RefreshDatabase;

    private function superadmin(): User
    {
        return User::withoutGlobalScopes()->create([
            'name' => 'Editorial Admin',
            'email' => 'editor@qcomos.in',
            'password' => bcrypt('EditorialPass123'),
            'role' => 'superadmin',
            'is_superadmin' => true,
            'is_active' => true,
            'organization_id' => null,
        ]);
    }

    public function test_superadmin_can_create_a_draft_and_public_site_does_not_expose_it(): void
    {
        $admin = $this->superadmin();

        $this->actingAs($admin)->post(route('superadmin.blog.store'), [
            'title' => 'A better campaign review for brands',
            'excerpt' => 'A practical brand guide to reviewing campaign performance and choosing a next step.',
            'body' => "# Start with context\n\nReview the campaign, product availability and reporting period before changing a bid. This gives the team a clearer basis for a decision.",
            'author' => 'QcomOS editorial team',
            'tags_text' => 'Blinkit, Brand growth',
            'status' => 'draft',
            'faq_text' => 'What should a brand check? | Review stock and campaign context.',
        ])->assertRedirect();

        $post = BlogPost::where('slug', 'a-better-campaign-review-for-brands')->firstOrFail();
        $this->assertSame('draft', $post->status);
        $this->assertSame(['Blinkit', 'Brand growth'], $post->tags);
        $this->assertSame('What should a brand check?', $post->faqs[0]['q']);

        $this->get(route('site.blog'))->assertDontSee($post->title);
        $this->get(route('site.blog.post', $post->slug))->assertNotFound();
    }

    public function test_published_managed_post_has_article_and_faq_structured_data_and_safe_body_rendering(): void
    {
        $admin = $this->superadmin();
        $post = BlogPost::create([
            'created_by' => $admin->id,
            'title' => 'Brand growth: a practical review',
            'slug' => 'brand-growth-practical-review',
            'excerpt' => 'A practical guide for brand teams.',
            'body' => "# Brand growth\n\nUse a clear review to discuss **what changed** and what to do next.\n\n- Check stock\n- Compare the reporting period\n\n[Read the Blinkit guide](https://example.com/guide)\n\n<script>alert(1)</script>",
            'author' => 'QcomOS editorial team',
            'tags' => ['Brand growth', 'Blinkit'],
            'faqs' => [['q' => 'What should a brand review?', 'a' => 'Check stock, reporting dates and campaign context.']],
            'status' => 'published',
            'published_at' => now()->subMinute(),
        ]);

        $response = $this->get(route('site.blog.post', $post->slug))->assertOk();
        $response->assertSee('Brand growth: a practical review')
            ->assertSee('"@type": "Article"', false)
            ->assertSee('"@type": "FAQPage"', false)
            ->assertSee('<strong>what changed</strong>', false)
            ->assertSee('<a href="https://example.com/guide">Read the Blinkit guide</a>', false)
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
            ->assertDontSee('<script>alert(1)</script>', false);

        $this->get(route('site.blog'))
            ->assertOk()
            ->assertSee($post->title);

        $this->get(route('site.sitemap'))
            ->assertOk()
            ->assertSee(route('site.blog.post', $post->slug));
    }

    public function test_tenant_user_cannot_manage_editorial_posts(): void
    {
        $tenantUser = User::withoutGlobalScopes()->create([
            'name' => 'Brand user',
            'email' => 'brand@example.com',
            'password' => bcrypt('BrandPass123'),
            'role' => 'owner',
            'is_superadmin' => false,
            'is_active' => true,
        ]);

        $this->actingAs($tenantUser)->get(route('superadmin.blog.index'))->assertForbidden();
    }
}
