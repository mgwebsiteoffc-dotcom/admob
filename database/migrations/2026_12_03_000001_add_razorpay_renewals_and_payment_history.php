<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

return new class extends Migration {
    public function up(): void
    {
        $this->addMissingColumns('razorpay_gateway_settings', [
            'subscription_plan_ids' => fn (Blueprint $table) => $table->json('subscription_plan_ids')->nullable(),
        ]);
        $this->addMissingColumns('subscriptions', [
            'razorpay_subscription_id' => fn (Blueprint $table) => $table->string('razorpay_subscription_id', 100)->nullable(),
            'razorpay_subscription_url' => fn (Blueprint $table) => $table->text('razorpay_subscription_url')->nullable(),
            'grace_ends_at' => fn (Blueprint $table) => $table->timestamp('grace_ends_at')->nullable(),
        ]);
        $this->addMissingColumns('invoices', [
            'razorpay_payment_id' => fn (Blueprint $table) => $table->string('razorpay_payment_id', 100)->nullable(),
            'failure_description' => fn (Blueprint $table) => $table->text('failure_description')->nullable(),
        ]);

        $this->ensureUniqueIndex('subscriptions', ['razorpay_subscription_id'], 'sub_razorpay_id_uniq');
        $this->ensureUniqueIndex('invoices', ['razorpay_payment_id'], 'invoice_razorpay_payment_uniq');

        $tableName = 'razorpay_payment_events';
        if (! Schema::hasTable($tableName)) {
            Schema::create($tableName, function (Blueprint $table) {
                $table->id();
                $table->foreignId('organization_id');
                $table->foreignId('subscription_id')->nullable();
                $table->foreignId('invoice_id')->nullable();
                $table->string('plan_code', 80)->nullable();
                $table->string('razorpay_payment_id', 100)->unique('rp_event_payment_uniq');
                $table->string('razorpay_subscription_id', 100)->nullable();
                $table->unsignedBigInteger('amount')->default(0);
                $table->string('currency', 3)->default('INR');
                $table->string('status', 24)->default('failed');
                $table->string('failure_code', 100)->nullable();
                $table->text('failure_description')->nullable();
                $table->timestamp('paid_at')->nullable();
                $table->timestamps();
                $table->foreign('organization_id', 'rp_event_org_fk')->references('id')->on('organizations')->cascadeOnDelete();
                $table->foreign('subscription_id', 'rp_event_sub_fk')->references('id')->on('subscriptions')->nullOnDelete();
                $table->foreign('invoice_id', 'rp_event_invoice_fk')->references('id')->on('invoices')->nullOnDelete();
                $table->index(['organization_id', 'created_at'], 'rp_event_org_created_idx');
                $table->index(['razorpay_subscription_id', 'created_at'], 'rp_event_sub_created_idx');
            });
        }

        if (! Schema::hasColumn($tableName, 'plan_code')) {
            Schema::table($tableName, fn (Blueprint $table) => $table->string('plan_code', 80)->nullable());
        }
        foreach (['organization_id', 'subscription_id', 'invoice_id', 'plan_code', 'razorpay_payment_id', 'razorpay_subscription_id', 'amount', 'currency', 'status', 'failure_code', 'failure_description', 'paid_at', 'created_at', 'updated_at'] as $column) {
            if (! Schema::hasColumn($tableName, $column)) {
                throw new RuntimeException("Cannot resume Razorpay payment-history migration: missing column [{$column}].");
            }
        }
        $this->ensureUniqueIndex($tableName, ['razorpay_payment_id'], 'rp_event_payment_uniq');
        $this->ensureIndex($tableName, ['organization_id', 'created_at'], 'rp_event_org_created_idx');
        $this->ensureIndex($tableName, ['razorpay_subscription_id', 'created_at'], 'rp_event_sub_created_idx');
        $this->ensureForeignKey($tableName, 'organization_id', 'organizations', 'id', 'rp_event_org_fk', 'cascade');
        $this->ensureForeignKey($tableName, 'subscription_id', 'subscriptions', 'id', 'rp_event_sub_fk', 'null');
        $this->ensureForeignKey($tableName, 'invoice_id', 'invoices', 'id', 'rp_event_invoice_fk', 'null');
    }

    private function addMissingColumns(string $tableName, array $columns): void
    {
        foreach ($columns as $column => $definition) {
            if (! Schema::hasColumn($tableName, $column)) {
                Schema::table($tableName, $definition);
            }
        }
    }

    private function ensureUniqueIndex(string $tableName, array $columns, string $name): void
    {
        $indexes = Schema::getIndexes($tableName);
        if (! collect($indexes)->contains(fn (array $index) => ($index['columns'] ?? []) === $columns && ($index['unique'] ?? false))) {
            Schema::table($tableName, fn (Blueprint $table) => $table->unique($columns, $name));
        }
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
        // Intentionally non-destructive: payment history and subscription links are financial records.
    }
};
