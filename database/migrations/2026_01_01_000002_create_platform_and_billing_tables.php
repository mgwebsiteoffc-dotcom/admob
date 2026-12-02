<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('platform_connections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('workspace_id')->nullable()->constrained()->nullOnDelete();
            $table->string('platform'); // blinkit, zepto, instamart, bigbasket, tally, shopify
            $table->string('driver'); // blinkit_api, report_ingest, ledger, shopify_api
            $table->string('environment')->default('production'); // sandbox, production
            $table->string('status')->default('pending')->index(); // connected, pending, error, disconnected
            $table->text('api_key_encrypted')->nullable();
            $table->string('api_key_last4', 8)->nullable();
            $table->string('base_url')->nullable();
            $table->json('credentials')->nullable();
            $table->json('settings')->nullable();
            $table->timestamp('last_synced_at')->nullable();
            $table->timestamp('last_error_at')->nullable();
            $table->string('last_error')->nullable();
            $table->string('remote_account_name')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedInteger('rate_limit_per_minute')->default(200);
            $table->timestamps();
            $table->unique(['organization_id', 'workspace_id', 'platform', 'environment'], 'platform_conn_unique');
        });

        Schema::create('plans', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('name');
            $table->unsignedBigInteger('price_monthly')->default(0); // INR rupees
            $table->unsignedInteger('platforms_limit')->default(1);
            $table->unsignedInteger('workspaces_limit')->default(1);
            $table->unsignedInteger('seats_limit')->default(5);
            $table->unsignedBigInteger('ad_spend_cap')->default(0); // INR/month, 0 = none
            $table->unsignedInteger('recon_orders_limit')->default(0);
            $table->json('products');
            $table->json('features');
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->string('plan_code')->index();
            $table->string('status')->default('active')->index(); // trialing, active, past_due, cancelled, paused
            $table->string('billing_cycle')->default('monthly'); // monthly, annual
            $table->unsignedBigInteger('amount')->default(0);
            $table->unsignedInteger('seats')->default(5);
            $table->timestamp('trial_ends_at')->nullable();
            $table->timestamp('current_period_start')->nullable();
            $table->timestamp('current_period_end')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->string('cancel_reason')->nullable();
            $table->json('addons')->nullable(); // e.g. profitpilot_ai
            $table->timestamps();
            $table->index(['organization_id', 'status']);
        });

        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('subscription_id')->nullable()->constrained()->nullOnDelete();
            $table->string('number')->unique();
            $table->string('status')->default('draft')->index(); // draft, open, paid, void, uncollectible
            $table->unsignedBigInteger('subtotal')->default(0);
            $table->unsignedBigInteger('tax')->default(0);
            $table->unsignedBigInteger('total')->default(0);
            $table->string('currency', 3)->default('INR');
            $table->date('period_start')->nullable();
            $table->date('period_end')->nullable();
            $table->timestamp('due_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->string('payment_method')->nullable();
            $table->text('notes')->nullable();
            $table->json('line_items')->nullable();
            $table->timestamps();
        });

        Schema::create('usage_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->string('metric')->index(); // api_calls, ad_spend, recon_orders, seats, storage_mb
            $table->date('period_date')->index();
            $table->unsignedBigInteger('quantity')->default(0);
            $table->json('meta')->nullable();
            $table->timestamps();
            $table->unique(['organization_id', 'metric', 'period_date']);
        });

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->nullable()->index();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('actor_type')->nullable(); // user, rule, system, superadmin
            $table->string('actor_name')->nullable();
            $table->string('action'); // e.g. campaign.stop, tenant.suspend
            $table->string('method', 10)->nullable();
            $table->string('endpoint')->nullable();
            $table->string('auditable_type')->nullable();
            $table->unsignedBigInteger('auditable_id')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent')->nullable();
            $table->json('request_payload')->nullable();
            $table->json('response_summary')->nullable();
            $table->string('outcome')->nullable(); // success, failed, pending_verification
            $table->unsignedSmallInteger('http_status')->nullable();
            $table->timestamps();
            $table->index(['organization_id', 'created_at']);
            $table->index(['auditable_type', 'auditable_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('usage_records');
        Schema::dropIfExists('invoices');
        Schema::dropIfExists('subscriptions');
        Schema::dropIfExists('plans');
        Schema::dropIfExists('platform_connections');
    }
};