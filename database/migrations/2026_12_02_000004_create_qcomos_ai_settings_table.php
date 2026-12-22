<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('qcomos_ai_settings', function (Blueprint $table) {
            $table->id();
            $table->text('api_key');
            $table->string('model', 100)->default('gpt-4o-mini');
            $table->boolean('is_enabled')->default(false);
            $table->timestamps();
        });
    }
    public function down(): void { Schema::dropIfExists('qcomos_ai_settings'); }
};
