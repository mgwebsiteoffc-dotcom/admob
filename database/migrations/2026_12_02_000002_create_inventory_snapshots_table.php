<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inventory_snapshots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->date('snapshot_date')->index();
            $table->string('sku_code', 120)->index();
            $table->string('product_name', 190);
            $table->string('city_name', 120)->index();
            $table->decimal('available_qty', 14, 3)->default(0);
            $table->string('source_file')->nullable();
            $table->timestamps();
            $table->index(['organization_id', 'snapshot_date']);
            $table->index(['organization_id', 'sku_code', 'snapshot_date']);
            $table->index(['organization_id', 'city_name', 'snapshot_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory_snapshots');
    }
};
