<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('catalog_products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('workspace_id')->constrained()->cascadeOnDelete();
            $table->string('platform')->default('blinkit');
            $table->unsignedBigInteger('external_id')->index();
            $table->string('name');
            $table->string('unit')->nullable();
            $table->unsignedBigInteger('brand_external_id')->nullable();
            $table->string('brand_name')->nullable();
            $table->decimal('price', 12, 2)->nullable();
            $table->decimal('cogs', 12, 2)->nullable();
            $table->decimal('margin_pct', 5, 2)->nullable();
            $table->boolean('is_active')->default(true);
            $table->json('raw')->nullable();
            $table->timestamps();
            $table->unique(['workspace_id', 'platform', 'external_id'], 'catalog_unique');
        });

        Schema::create('campaigns', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignId('platform_connection_id')->nullable()->constrained()->nullOnDelete();
            $table->string('platform')->default('blinkit')->index();
            $table->unsignedBigInteger('external_id')->nullable()->index();
            $table->string('name');
            $table->string('asset_type')->index();
            $table->string('status')->default('DRAFT')->index();
            $table->string('pacing_type')->default('DAILY');
            $table->decimal('budget', 14, 2)->default(0);
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->boolean('infinite')->default(false);
            $table->json('city_ids')->nullable();
            $table->json('days_of_week')->nullable();
            $table->json('timeslots')->nullable();
            $table->json('targeting')->nullable();
            $table->json('negative_keywords')->nullable();
            $table->json('raw')->nullable();
            $table->decimal('spend', 14, 2)->default(0);
            $table->decimal('sales', 14, 2)->default(0);
            $table->decimal('impressions', 16, 0)->default(0);
            $table->decimal('clicks', 14, 0)->default(0);
            $table->decimal('orders', 14, 0)->default(0);
            $table->timestamp('last_synced_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['organization_id', 'workspace_id', 'status']);
            $table->unique(['workspace_id', 'platform', 'external_id'], 'campaign_unique');
        });

        Schema::create('campaign_daily_metrics', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('campaign_id')->constrained()->cascadeOnDelete();
            $table->date('date_ist')->index();
            $table->unsignedBigInteger('impressions')->default(0);
            $table->unsignedBigInteger('clicks')->default(0);
            $table->decimal('ctr', 8, 3)->default(0);
            $table->unsignedBigInteger('reach')->default(0);
            $table->unsignedBigInteger('dau')->default(0);
            $table->unsignedBigInteger('new_users')->default(0);
            $table->unsignedBigInteger('direct_atc')->default(0);
            $table->unsignedBigInteger('indirect_atc')->default(0);
            $table->decimal('direct_sales', 14, 2)->default(0);
            $table->decimal('indirect_sales', 14, 2)->default(0);
            $table->decimal('total_sales', 14, 2)->default(0);
            $table->decimal('budget_consumed', 14, 2)->default(0);
            $table->decimal('direct_roas', 8, 3)->default(0);
            $table->decimal('indirect_roas', 8, 3)->default(0);
            $table->decimal('total_roas', 8, 3)->default(0);
            $table->decimal('recall', 8, 3)->default(0);
            $table->timestamps();
            $table->unique(['campaign_id', 'date_ist']);
        });

        Schema::create('campaign_targets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('campaign_id')->constrained()->cascadeOnDelete();
            $table->string('target_type'); // keyword, category, recommendation_slot, keyterm, layout
            $table->string('target_key')->index(); // keyword text, category id, slot name
            $table->string('match_type')->nullable(); // EXACT, SMART
            $table->decimal('cpm', 10, 2)->default(0);
            $table->decimal('max_boost', 8, 2)->nullable();
            $table->boolean('is_active')->default(true);
            $table->json('meta')->nullable();
            $table->timestamps();
            $table->index(['campaign_id', 'target_type']);
        });

        Schema::create('keyword_library', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('workspace_id')->constrained()->cascadeOnDelete();
            $table->string('platform')->default('blinkit');
            $table->string('keyword')->index();
            $table->unsignedBigInteger('searches')->default(0);
            $table->decimal('bid_min', 10, 2)->nullable();
            $table->decimal('bid_max', 10, 2)->nullable();
            $table->decimal('suggested_min', 10, 2)->nullable();
            $table->decimal('suggested_max', 10, 2)->nullable();
            $table->decimal('min_for_boost', 10, 2)->nullable();
            $table->decimal('live_exact_cpm', 10, 2)->nullable();
            $table->decimal('live_smart_cpm', 10, 2)->nullable();
            $table->unsignedSmallInteger('position')->nullable();
            $table->boolean('is_targeted')->default(false);
            $table->boolean('is_watched')->default(false)->index();
            $table->timestamp('snapshot_at')->nullable();
            $table->timestamps();
            $table->unique(['workspace_id', 'platform', 'keyword'], 'keyword_unique');
        });

        Schema::create('automation_rules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('workspace_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name');
            $table->text('description')->nullable();
            $table->string('rule_type')->nullable();
            $table->string('product')->nullable();
            $table->string('platform')->nullable();
            $table->string('frequency')->default('daily');
            $table->string('approval_mode')->default('approval');
            $table->json('guardrails')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('next_run_at')->nullable();
            $table->boolean('is_enabled')->default(false)->index();
            $table->json('conditions');
            $table->json('actions');
            $table->json('scope')->nullable();
            $table->unsignedInteger('run_count')->default(0);
            $table->timestamp('last_run_at')->nullable();
            $table->timestamps();
        });

        Schema::create('automation_runs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('automation_rule_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('status')->default('success');
            $table->unsignedInteger('scanned')->default(0);
            $table->unsignedInteger('matched')->default(0);
            $table->unsignedInteger('actioned')->default(0);
            $table->text('summary')->nullable();
            $table->json('context')->nullable();
            $table->json('actions_taken')->nullable();
            $table->text('message')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();
            $table->index(['organization_id', 'created_at']);
        });

        Schema::create('creative_assets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('workspace_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('asset_type')->nullable();
            $table->string('cdn_url')->nullable();
            $table->string('local_path')->nullable();
            $table->string('mime', 50)->nullable();
            $table->unsignedInteger('bytes')->default(0);
            $table->unsignedInteger('width')->nullable();
            $table->unsignedInteger('height')->nullable();
            $table->string('status')->default('draft'); // draft, approved, in_review, rejected
            $table->string('external_creative_id')->nullable();
            $table->json('meta')->nullable();
            $table->timestamps();
        });

        Schema::create('collections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('workspace_id')->constrained()->cascadeOnDelete();
            $table->string('platform')->default('blinkit');
            $table->unsignedBigInteger('external_id')->nullable();
            $table->string('name');
            $table->string('collection_uuid')->nullable();
            $table->string('type')->default('fixed'); // fixed, dynamic
            $table->string('sort')->default('bestsellers');
            $table->json('filters')->nullable();
            $table->json('product_ids')->nullable();
            $table->json('critical_product_ids')->nullable();
            $table->json('manual_boost_product_ids')->nullable();
            $table->unsignedInteger('product_count')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['collections','creative_assets','automation_runs','automation_rules','keyword_library','campaign_targets','campaign_daily_metrics','campaigns','catalog_products'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};