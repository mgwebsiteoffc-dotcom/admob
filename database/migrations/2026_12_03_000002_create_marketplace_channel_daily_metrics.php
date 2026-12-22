<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

return new class extends Migration {
    public function up(): void
    {
        $name = 'marketplace_channel_daily_metrics';
        if (! Schema::hasTable($name)) {
            Schema::create($name, function (Blueprint $table) {
                $table->id();
                $table->foreignId('organization_id');
                $table->foreignId('workspace_id')->nullable();
                $table->foreignId('platform_connection_id')->nullable();
                $table->string('platform', 40);
                $table->date('report_date');
                $table->string('sku_code', 120)->nullable();
                $table->string('product_name', 190)->nullable();
                $table->string('city_name', 120)->nullable();
                $table->decimal('units_sold', 14, 3)->nullable();
                $table->decimal('sales_value', 16, 2)->nullable();
                $table->decimal('ad_spend', 14, 2)->nullable();
                $table->unsignedBigInteger('orders')->nullable();
                $table->decimal('available_qty', 14, 3)->nullable();
                $table->string('source_file', 180)->nullable();
                $table->timestamps();
                $table->foreign('organization_id', 'mcdm_org_fk')->references('id')->on('organizations')->cascadeOnDelete();
                $table->foreign('workspace_id', 'mcdm_workspace_fk')->references('id')->on('workspaces')->nullOnDelete();
                $table->foreign('platform_connection_id', 'mcdm_connection_fk')->references('id')->on('platform_connections')->nullOnDelete();
                $table->index(['organization_id', 'platform', 'report_date'], 'mcdm_org_platform_date_idx');
                $table->index(['organization_id', 'workspace_id', 'report_date'], 'mcdm_workspace_date_idx');
                $table->index(['organization_id', 'sku_code', 'report_date'], 'mcdm_sku_date_idx');
            });
        }

        $required = ['organization_id', 'workspace_id', 'platform_connection_id', 'platform', 'report_date', 'sku_code', 'product_name', 'city_name', 'units_sold', 'sales_value', 'ad_spend', 'orders', 'available_qty', 'source_file', 'created_at', 'updated_at'];
        foreach ($required as $column) {
            if (! Schema::hasColumn($name, $column)) {
                throw new RuntimeException("Cannot resume marketplace report migration: missing column [{$column}].");
            }
        }
        $this->ensureIndex($name, ['organization_id', 'platform', 'report_date'], 'mcdm_org_platform_date_idx');
        $this->ensureIndex($name, ['organization_id', 'workspace_id', 'report_date'], 'mcdm_workspace_date_idx');
        $this->ensureIndex($name, ['organization_id', 'sku_code', 'report_date'], 'mcdm_sku_date_idx');
        $this->ensureForeignKey($name, 'organization_id', 'organizations', 'id', 'mcdm_org_fk', 'cascade');
        $this->ensureForeignKey($name, 'workspace_id', 'workspaces', 'id', 'mcdm_workspace_fk', 'null');
        $this->ensureForeignKey($name, 'platform_connection_id', 'platform_connections', 'id', 'mcdm_connection_fk', 'null');
    }

    private function ensureIndex(string $tableName, array $columns, string $name): void
    {
        $indexes = Schema::getIndexes($tableName);
        if (! collect($indexes)->contains(fn (array $index) => ($index['columns'] ?? []) === $columns)) {
            Schema::table($tableName, fn (Blueprint $table) => $table->index($columns, $name));
        }
    }

    private function ensureForeignKey(string $tableName, string $column, string $referencedTable, string $referencedColumn, string $name, string $deleteAction): void
    {
        $foreignKeys = Schema::getForeignKeys($tableName);
        $exists = collect($foreignKeys)->contains(fn (array $foreignKey) => ($foreignKey['columns'] ?? []) === [$column]
            && ($foreignKey['foreign_table'] ?? null) === $referencedTable
            && ($foreignKey['foreign_columns'] ?? []) === [$referencedColumn]);
        if ($exists) return;
        Schema::table($tableName, function (Blueprint $table) use ($column, $referencedTable, $referencedColumn, $name, $deleteAction) {
            $foreign = $table->foreign($column, $name)->references($referencedColumn)->on($referencedTable);
            if ($deleteAction === 'cascade') $foreign->cascadeOnDelete();
            else $foreign->nullOnDelete();
        });
    }

    public function down(): void
    {
        // Report rows are business data; keep them intact on migration rollback.
    }
};
