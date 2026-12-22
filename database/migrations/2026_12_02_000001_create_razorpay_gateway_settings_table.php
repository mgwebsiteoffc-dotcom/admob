<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('razorpay_gateway_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key_id', 100);
            $table->text('key_secret');
            $table->text('webhook_secret')->nullable();
            $table->boolean('is_live')->default(false);
            $table->boolean('is_enabled')->default(false);
            $table->timestamps();
        });
    }
    public function down(): void { Schema::dropIfExists('razorpay_gateway_settings'); }
};
