<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sales_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('workspace_id')->nullable()->constrained()->nullOnDelete();
            $table->date('sale_date')->index();
            $table->string('item_name')->index();
            $table->string('city_name')->index();
            $table->string('category')->nullable()->index();
            $table->decimal('qty_sold', 14, 3)->default(0);
            // The source dashboard treats the supplied mrp column as row sales value.
            $table->decimal('sales_value', 16, 2)->default(0);
            $table->string('source_file')->nullable();
            $table->timestamps();
            $table->index(['organization_id', 'sale_date']);
            $table->index(['organization_id', 'workspace_id', 'sale_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sales_records');
    }
};
