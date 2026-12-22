<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('whatsapp_automation_workflows', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('name', 120);
            $table->json('definition');
            $table->boolean('is_enabled')->default(false);
            $table->timestamps();
            $table->index(['organization_id', 'is_enabled']);
        });
        Schema::create('whatsapp_automation_runs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('workflow_id')->nullable()->constrained('whatsapp_automation_workflows')->nullOnDelete();
            $table->string('meta_message_id', 191)->nullable()->unique();
            $table->string('recipient_phone', 32);
            $table->string('trigger_text', 1000)->nullable();
            $table->string('status', 24)->default('received');
            $table->text('error_message')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
            $table->index(['organization_id', 'created_at']);
        });
    }
    public function down(): void
    {
        Schema::dropIfExists('whatsapp_automation_runs');
        Schema::dropIfExists('whatsapp_automation_workflows');
    }
};
