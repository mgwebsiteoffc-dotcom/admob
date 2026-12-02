<?php

namespace Tests\Feature;

use App\Models\Lead;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicSiteTest extends TestCase
{
    use RefreshDatabase;

    public function test_database_seeder_is_registered_for_production_autoloading(): void
    {
        $this->assertTrue(class_exists(\Database\Seeders\DatabaseSeeder::class));
    }

    public function test_public_pages_and_search_metadata_are_available_to_guests(): void
    {
        $this->get(route('site.home'))->assertOk()->assertSee('Grow on quick-commerce.')->assertSee('application/ld+json', false);
        $this->get(route('site.pricing'))->assertOk()->assertSee('Simple pricing');
        $this->get(route('site.feature', 'adpilot'))->assertOk()->assertSee('Blinkit ads');
        $this->get(route('site.feature', 'reconpilot'))->assertOk()->assertSee('Every order matched');
        $this->get(route('site.feature', 'managed-reconciliation'))->assertOk()->assertSee('ops team');
        $this->get(route('site.faq'))->assertOk()->assertSee('FAQPage', false);
        $this->get(route('site.blog'))->assertOk()->assertSee('growth playbook');
        $this->get(route('site.blog.post', 'blinkit-ads-guide-for-d2c-brands'))->assertOk()->assertSee('Article', false);
        $this->get(route('site.sitemap'))->assertOk()->assertHeader('Content-Type', 'application/xml');
        $this->get(route('site.robots'))->assertOk()->assertSee(route('site.sitemap'));
    }

    public function test_contact_enquiry_is_validated_and_saved_for_follow_up(): void
    {
        $this->post(route('site.contact.submit'), [
            'name' => 'Asha Founder',
            'email' => 'asha@brand.example',
            'phone' => '+91 98765 43210',
            'company' => 'Good Foods',
            'interest' => 'managed_service',
            'message' => 'Please help us reconcile Blinkit settlements.',
        ])->assertRedirect(route('site.contact'));

        $this->assertDatabaseHas('leads', [
            'name' => 'Asha Founder',
            'email' => 'asha@brand.example',
            'company' => 'Good Foods',
            'interest' => 'managed_service',
            'status' => 'new',
        ]);

        $this->assertSame(1, Lead::count());
    }

    public function test_unknown_feature_and_blog_pages_return_not_found(): void
    {
        $this->get('/features/unknown')->assertNotFound();
        $this->get('/blog/not-a-real-post')->assertNotFound();
    }
}
