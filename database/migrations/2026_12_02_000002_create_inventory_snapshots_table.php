<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

return new class extends Migration
{
    public function up(): void
    {
        $tableName = 'inventory_snapshots';

        // MySQL can leave the table behind when a later CREATE INDEX fails.
        // Reuse that partial result on retry rather than requiring a destructive drop.
        if (! Schema::hasTable($tableName)) {
            Schema::create($tableName, function (Blueprint $table) {
                $table->id();
                $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
                $table->date('snapshot_date');
                $table->string('sku_code', 120);
                $table->string('product_name', 190);
                $table->string('city_name', 120);
                $table->decimal('available_qty', 14, 3)->default(0);
                $table->string('source_file')->nullable();
                $table->timestamps();
            });
        }

        foreach (['organization_id', 'snapshot_date', 'sku_code', 'product_name', 'city_name', 'available_qty', 'source_file', 'created_at', 'updated_at'] as $column) {
            if (! Schema::hasColumn($tableName, $column)) {
                throw new RuntimeException("Cannot resume inventory_snapshots migration: missing column [{$column}].");
            }
        }

        // Keep custom names below MySQL's 64-character identifier limit.
        $indexes = [
            [['snapshot_date'], 'inv_snap_date_idx'],
            [['sku_code'], 'inv_sku_idx'],
            [['city_name'], 'inv_city_idx'],
            [['organization_id', 'snapshot_date'], 'inv_org_date_idx'],
            [['organization_id', 'sku_code', 'snapshot_date'], 'inv_org_sku_date_idx'],
            [['organization_id', 'city_name', 'snapshot_date'], 'inv_org_city_date_idx'],
        ];

        foreach ($indexes as [$columns, $name]) {
            $exists = collect(Schema::getIndexes($tableName))->contains(
                fn (array $index) => ($index['columns'] ?? []) === $columns
            );
            if (! $exists) {
                Schema::table($tableName, fn (Blueprint $table) => $table->index($columns, $name));
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory_snapshots');
    }
};
