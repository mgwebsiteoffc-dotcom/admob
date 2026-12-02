<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('settlements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('workspace_id')->constrained()->cascadeOnDelete();
            $table->string('reference')->index(); // BL-2611-02
            $table->string('platform')->index();
            $table->date('period_start')->nullable();
            $table->date('period_end')->nullable();
            $table->date('period_from')->nullable();
            $table->date('period_to')->nullable();
            $table->string('file_path')->nullable();
            $table->unsignedBigInteger('line_count')->default(0);
            $table->unsignedBigInteger('matched_count')->default(0);
            $table->unsignedBigInteger('exception_count')->default(0);
            $table->decimal('expected_amount', 16, 2)->default(0);
            $table->decimal('actual_amount', 16, 2)->default(0);
            $table->foreignId('imported_by')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedBigInteger('orders_count')->default(0);
            $table->decimal('gross_sales', 16, 2)->default(0);
            $table->decimal('expected_net', 16, 2)->default(0);
            $table->decimal('received_amount', 16, 2)->default(0);
            $table->decimal('variance', 16, 2)->default(0);
            $table->decimal('match_rate', 5, 2)->default(0);
            $table->string('status')->default('open')->index(); // open, matched, partial, dispute, review, closed
            $table->date('due_date')->nullable();
            $table->string('source_file')->nullable();
            $table->json('waterfall')->nullable();
            $table->json('meta')->nullable();
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reconciled_at')->nullable();
            $table->timestamps();
            $table->unique(['workspace_id', 'reference']);
        });

        Schema::create('settlement_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('settlement_id')->constrained()->cascadeOnDelete();
            $table->string('line_type')->nullable()->index();
            $table->string('external_ref')->nullable()->index();
            $table->string('order_ref')->nullable()->index();
            $table->string('sku')->nullable();
            $table->string('platform')->nullable()->index();
            $table->string('reason')->nullable();
            $table->string('description')->nullable();
            $table->decimal('fees_charged', 14, 2)->default(0);
            $table->decimal('ad_spend', 14, 2)->default(0);
            $table->decimal('expected_amount', 14, 2)->default(0);
            $table->decimal('actual_amount', 14, 2)->default(0);
            $table->decimal('variance', 14, 2)->default(0);
            $table->string('match_status')->default('unmatched')->index(); // matched, fuzzy, exception, unmatched
            $table->decimal('match_confidence', 5, 2)->nullable();
            $table->json('raw')->nullable();
            $table->timestamps();
            $table->index(['settlement_id', 'line_type']);
        });

        Schema::create('recon_exceptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('workspace_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('settlement_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('settlement_line_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('claim_id')->nullable()->index();
            $table->string('reference')->index();
            $table->string('type')->nullable()->index();
            $table->string('priority')->default('medium');
            $table->string('exception_type')->nullable()->index(); // commission_overcharge, missing_promo_funding, logistics_mismatch, tax_mismatch, rtv_no_receipt, penalty, ad_invoice_mismatch
            $table->string('platform')->index();
            $table->string('title');
            $table->text('description')->nullable();
            $table->decimal('amount', 14, 2)->default(0);
            $table->string('status')->default('open')->index();
            $table->string('owner_team')->default('recon_ops');
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->date('detected_on')->nullable();
            $table->date('due_on')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->json('evidence')->nullable();
            $table->timestamps();
            $table->index(['organization_id', 'status']);
        });

        Schema::create('claims', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('recon_exception_id')->nullable()->constrained()->nullOnDelete();
            $table->string('reference')->index(); // CL-118
            $table->string('platform')->index();
            $table->foreignId('workspace_id')->nullable()->constrained()->nullOnDelete();
            $table->string('subject')->nullable();
            $table->text('narrative')->nullable();
            $table->decimal('amount', 14, 2)->default(0);
            $table->decimal('amount_claimed', 14, 2)->default(0);
            $table->decimal('recovered_amount', 14, 2)->default(0);
            $table->string('stage')->nullable();
            $table->string('portal_case_id')->nullable();
            $table->unsignedInteger('days_to_recover')->nullable();
            $table->decimal('recovery_fee_pct', 5, 2)->default(10);
            $table->string('status')->default('open')->index(); // open, sent, dispute, review, recovered, rejected
            $table->string('owner_name')->nullable();
            $table->date('filed_on')->nullable();
            $table->date('next_follow_up_on')->nullable();
            $table->string('next_step')->nullable();
            $table->string('bank_utr')->nullable();
            $table->timestamp('recovered_at')->nullable();
            $table->json('evidence_checklist')->nullable();
            $table->timestamps();
        });

        Schema::create('claim_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('claim_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('event_type')->nullable();
            $table->string('event')->nullable();
            $table->foreignId('actor_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('from_status')->nullable();
            $table->string('to_status')->nullable();
            $table->text('note')->nullable();
            $table->json('meta')->nullable();
            $table->timestamps();
        });

        Schema::create('partner_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('workspace_id')->nullable()->constrained()->nullOnDelete();
            $table->string('reference')->index(); // PR-44
            $table->string('request_type'); // ledger, balance_confirmation, msme_confirmation, ndc_noc, deduction_statement
            $table->string('counterparty');
            $table->string('platform')->nullable();
            $table->string('period')->nullable();
            $table->string('channel')->default('email');
            $table->string('status')->default('open')->index(); // open, sent, overdue, received, closed
            $table->date('sent_on')->nullable();
            $table->date('due_on')->nullable();
            $table->timestamp('responded_at')->nullable();
            $table->string('document_path')->nullable();
            $table->json('meta')->nullable();
            $table->timestamps();
        });

        Schema::create('audit_packs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('workspace_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name')->nullable();
            $table->string('platform')->nullable();
            $table->string('period_label');
            $table->date('period_start')->nullable();
            $table->date('period_end')->nullable();
            $table->string('status')->default('open')->index();
            $table->decimal('variance', 16, 2)->default(0);
            $table->decimal('recovered', 16, 2)->default(0);
            $table->json('manifest')->nullable();
            $table->foreignId('generated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('expires_at')->nullable();
            $table->string('file_path')->nullable();
            $table->timestamp('signed_at')->nullable();
            $table->foreignId('signed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->json('contents')->nullable();
            $table->timestamps();
        });

        Schema::create('managed_service_plans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->string('plan_code')->default('recon_scale');
            $table->string('status')->default('active');
            $table->unsignedInteger('platforms_limit')->default(3);
            $table->unsignedInteger('orders_limit')->default(60000);
            $table->unsignedBigInteger('monthly_fee')->default(85000);
            $table->decimal('recovery_fee_pct', 5, 2)->default(10);
            $table->string('ops_lead')->nullable();
            $table->string('ops_analyst')->nullable();
            $table->string('reviewer')->nullable();
            $table->string('shared_slack')->nullable();
            $table->date('started_on')->nullable();
            $table->date('renews_on')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('jobs', function (Blueprint $table) {
            $table->id();
            $table->string('queue')->index();
            $table->longText('payload');
            $table->unsignedTinyInteger('attempts');
            $table->unsignedInteger('reserved_at')->nullable();
            $table->unsignedInteger('available_at');
            $table->unsignedInteger('created_at');
        });

        Schema::create('job_batches', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->string('name');
            $table->integer('total_jobs');
            $table->integer('pending_jobs');
            $table->integer('failed_jobs');
            $table->longText('failed_job_ids');
            $table->mediumText('options')->nullable();
            $table->integer('cancelled_at')->nullable();
            $table->integer('created_at');
            $table->integer('finished_at')->nullable();
        });

        Schema::create('failed_jobs', function (Blueprint $table) {
            $table->id();
            $table->string('uuid')->unique();
            $table->text('connection');
            $table->text('queue');
            $table->longText('payload');
            $table->longText('exception');
            $table->timestamp('failed_at')->useCurrent();
        });

        Schema::create('cache', function (Blueprint $table) {
            $table->string('key')->primary();
            $table->mediumText('value');
            $table->integer('expiration');
        });

        Schema::create('cache_locks', function (Blueprint $table) {
            $table->string('key')->primary();
            $table->string('owner');
            $table->integer('expiration');
        });
    }

    public function down(): void
    {
        foreach (['cache_locks','cache','failed_jobs','job_batches','jobs','managed_service_plans','audit_packs','partner_requests','claim_events','claims','recon_exceptions','settlement_lines','settlements'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};