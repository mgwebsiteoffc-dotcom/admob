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
        $this->get(route('site.home'))->assertOk()->assertSee('More clarity.')->assertSee('application/ld+json', false);
        $this->get(route('site.pricing'))->assertOk()->assertSee('Simple pricing');
        $this->get(route('site.feature', 'adpilot'))->assertOk()->assertSee('Blinkit ads');
        $this->get(route('site.feature', 'salespilot'))->assertOk()->assertSee('SalesPilot');
        $this->get(route('site.feature', 'reconpilot'))->assertOk()->assertSee('Every order matched');
        $this->get(route('site.feature', 'managed-reconciliation'))->assertOk()->assertSee('ops team');
        $this->get(route('site.faq'))->assertOk()->assertSee('FAQPage', false);
        $this->get(route('site.blog'))->assertOk()->assertSee('growth playbook');
        $this->get(route('site.blog.post', 'blinkit-ads-guide-for-d2c-brands'))->assertOk()->assertSee('Article', false);
        $this->get(route('site.blog.post', 'quick-commerce-sales-reporting-by-city-and-product'))->assertOk()->assertSee('FAQPage', false);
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

    public function test_contact_enquiry_can_request_a_call_and_store_business_context(): void
    {
        $preferredDate = now()->addDays(3)->toDateString();

        $this->post(route('site.contact.submit'), [
            'name' => 'Sales Lead',
            'email' => 'sales@brand.example',
            'phone' => '+91 90000 12345',
            'company' => 'Fresh Foods',
            'selling_platforms' => ['blinkit', 'zepto'],
            'monthly_revenue_range' => '10l_50l',
            'interest' => 'salespilot',
            'call_requested' => '1',
            'preferred_call_date' => $preferredDate,
            'preferred_call_slot' => '14:00-16:00',
            'message' => 'We want to compare product sales by city.',
        ])->assertRedirect(route('site.contact'));

        $lead = Lead::where('email', 'sales@brand.example')->firstOrFail();
        $this->assertTrue($lead->call_requested);
        $this->assertSame($preferredDate, $lead->preferred_call_date->toDateString());
        $this->assertSame('14:00-16:00', $lead->preferred_call_slot);
        $this->assertSame(['blinkit', 'zepto'], $lead->selling_platforms);
        $this->assertSame('salespilot', $lead->interest);
    }

    public function test_call_request_requires_a_valid_preferred_date_and_time(): void
    {
        $this->from(route('site.contact'))
            ->post(route('site.contact.submit'), [
                'name' => 'Sales Lead',
                'email' => 'sales@brand.example',
                'interest' => 'demo',
                'call_requested' => '1',
            ])
            ->assertSessionHasErrors(['preferred_call_date', 'preferred_call_slot']);

        $this->assertDatabaseCount('leads', 0);
    }

    public function test_unknown_feature_and_blog_pages_return_not_found(): void
    {
        $this->get('/features/unknown')->assertNotFound();
        $this->get('/blog/not-a-real-post')->assertNotFound();
    }
}
