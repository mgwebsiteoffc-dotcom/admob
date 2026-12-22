<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('razorpay_payment_orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('razorpay_order_id')->unique();
            $table->string('plan_code', 80);
            $table->unsignedBigInteger('amount');
            $table->string('currency', 3)->default('INR');
            $table->string('status', 24)->default('created');
            $table->string('razorpay_payment_id')->nullable()->unique();
            $table->timestamps();
            $table->index(['organization_id', 'status']);
        });
    }
    public function down(): void { Schema::dropIfExists('razorpay_payment_orders'); }
};
