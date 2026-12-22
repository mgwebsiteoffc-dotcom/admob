<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('meta_whatsapp_connections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->unique()->constrained()->cascadeOnDelete();
            $table->text('access_token'); // Laravel encrypted cast; never returned to the UI.
            $table->string('waba_id', 64);
            $table->string('phone_number_id', 64)->unique();
            $table->string('display_phone_number', 32)->nullable();
            $table->string('template_name', 120);
            $table->string('template_language', 24)->default('en_US');
            $table->json('recipient_user_ids');
            $table->boolean('is_enabled')->default(true);
            $table->date('last_report_date')->nullable();
            $table->timestamps();
        });

        Schema::create('meta_whatsapp_daily_deliveries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('meta_whatsapp_connection_id')->constrained()->cascadeOnDelete();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('report_date');
            $table->string('status', 20)->default('pending');
            $table->string('provider_message_id', 191)->nullable();
            $table->text('last_error')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();
            $table->unique(['meta_whatsapp_connection_id', 'user_id', 'report_date'], 'meta_wa_delivery_unique');
            $table->index(['organization_id', 'report_date', 'status'], 'meta_wa_delivery_lookup');
        });

        Schema::create('meta_whatsapp_inbound_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('meta_whatsapp_connection_id')->constrained()->cascadeOnDelete();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('meta_message_id', 191)->unique();
            $table->string('from_phone', 32);
            $table->string('message_type', 32);
            $table->string('status', 20)->default('received');
            $table->text('last_error')->nullable();
            $table->timestamp('handled_at')->nullable();
            $table->timestamps();
            $table->index(['organization_id', 'created_at'], 'meta_wa_inbound_org_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('meta_whatsapp_inbound_events');
        Schema::dropIfExists('meta_whatsapp_daily_deliveries');
        Schema::dropIfExists('meta_whatsapp_connections');
    }
};
