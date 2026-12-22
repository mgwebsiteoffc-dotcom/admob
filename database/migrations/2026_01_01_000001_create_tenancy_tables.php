<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tenancy core: organizations (tenants) -> workspaces (brands) -> users.
 * Every business row in the system carries organization_id for isolation.
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::create('organizations', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('legal_name')->nullable();
            $table->string('gstin', 20)->nullable();
            $table->string('billing_email')->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('country', 2)->default('IN');
            $table->string('timezone')->default('Asia/Kolkata');
            $table->string('plan_code')->default('growth')->index();
            $table->string('status')->default('active')->index(); // active, trialing, past_due, suspended, cancelled
            $table->timestamp('trial_ends_at')->nullable();
            $table->timestamp('suspended_at')->nullable();
            $table->string('suspension_reason')->nullable();
            $table->json('settings')->nullable();
            $table->json('feature_overrides')->nullable();
            $table->unsignedBigInteger('mrr')->default(0); // paise/month recurring revenue snapshot
            $table->unsignedInteger('seats_limit')->default(5);
            $table->unsignedInteger('workspaces_limit')->default(1);
            $table->unsignedInteger('platforms_limit')->default(1);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('workspaces', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('slug');
            $table->string('initials', 4)->nullable();
            $table->string('color', 12)->default('#5B54E8');
            $table->string('category')->nullable();
            $table->unsignedInteger('sku_count')->default(0);
            $table->boolean('is_active')->default(true);
            $table->json('settings')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['organization_id', 'slug']);
        });

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name');
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->string('phone', 30)->nullable();
            $table->string('avatar_color', 12)->default('#5B54E8');
            $table->string('role')->default('analyst'); // owner, admin, ads_manager, finance_approver, analyst, recon_ops, service_account, superadmin
            $table->boolean('is_superadmin')->default(false)->index();
            $table->boolean('is_active')->default(true);
            $table->json('product_scopes')->nullable(); // ['adpilot','reconpilot',...]
            $table->json('workspace_scopes')->nullable(); // null = all workspaces
            $table->timestamp('last_login_at')->nullable();
            $table->string('last_login_ip', 45)->nullable();
            $table->timestamp('invited_at')->nullable();
            $table->timestamp('accepted_at')->nullable();
            $table->string('invitation_token')->nullable();
            $table->rememberToken();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['organization_id', 'role']);
        });

        Schema::create('password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });

        Schema::create('personal_access_tokens', function (Blueprint $table) {
            $table->id();
            $table->morphs('tokenable');
            $table->string('name');
            $table->string('token', 64)->unique();
            $table->text('abilities')->nullable();
            $table->timestamp('last_used_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('personal_access_tokens');
        Schema::dropIfExists('sessions');
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('users');
        Schema::dropIfExists('workspaces');
        Schema::dropIfExists('organizations');
    }
};