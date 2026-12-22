<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

return new class extends Migration
{
    public function up(): void
    {
        $this->ensureTable('meta_whatsapp_connections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id');
            $table->text('access_token'); // Laravel encrypted cast; never returned to the UI.
            $table->string('waba_id', 64);
            $table->string('phone_number_id', 64);
            $table->string('display_phone_number', 32)->nullable();
            $table->string('template_name', 120);
            $table->string('template_language', 24)->default('en_US');
            $table->json('recipient_user_ids');
            $table->boolean('is_enabled')->default(true);
            $table->date('last_report_date')->nullable();
            $table->timestamps();
            $table->foreign('organization_id', 'meta_wa_conn_org_fk')->references('id')->on('organizations')->cascadeOnDelete();
        }, [
            'organization_id', 'access_token', 'waba_id', 'phone_number_id', 'display_phone_number',
            'template_name', 'template_language', 'recipient_user_ids', 'is_enabled', 'last_report_date', 'created_at', 'updated_at',
        ]);

        $this->ensureTable('meta_whatsapp_daily_deliveries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('meta_whatsapp_connection_id');
            $table->foreignId('organization_id');
            $table->foreignId('user_id');
            $table->date('report_date');
            $table->string('status', 20)->default('pending');
            $table->string('provider_message_id', 191)->nullable();
            $table->text('last_error')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();
            $table->foreign('meta_whatsapp_connection_id', 'meta_wa_delivery_conn_fk')->references('id')->on('meta_whatsapp_connections')->cascadeOnDelete();
            $table->foreign('organization_id', 'meta_wa_delivery_org_fk')->references('id')->on('organizations')->cascadeOnDelete();
            $table->foreign('user_id', 'meta_wa_delivery_user_fk')->references('id')->on('users')->cascadeOnDelete();
        }, [
            'meta_whatsapp_connection_id', 'organization_id', 'user_id', 'report_date', 'status',
            'provider_message_id', 'last_error', 'sent_at', 'created_at', 'updated_at',
        ]);

        $this->ensureTable('meta_whatsapp_inbound_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('meta_whatsapp_connection_id');
            $table->foreignId('organization_id');
            $table->foreignId('user_id')->nullable();
            $table->string('meta_message_id', 191);
            $table->string('from_phone', 32);
            $table->string('message_type', 32);
            $table->string('status', 20)->default('received');
            $table->text('last_error')->nullable();
            $table->timestamp('handled_at')->nullable();
            $table->timestamps();
            $table->foreign('meta_whatsapp_connection_id', 'meta_wa_event_conn_fk')->references('id')->on('meta_whatsapp_connections')->cascadeOnDelete();
            $table->foreign('organization_id', 'meta_wa_event_org_fk')->references('id')->on('organizations')->cascadeOnDelete();
            $table->foreign('user_id', 'meta_wa_event_user_fk')->references('id')->on('users')->nullOnDelete();
        }, [
            'meta_whatsapp_connection_id', 'organization_id', 'user_id', 'meta_message_id', 'from_phone',
            'message_type', 'status', 'last_error', 'handled_at', 'created_at', 'updated_at',
        ]);

        // Use short explicit names: MySQL limits FK/index identifiers to 64 chars.
        $this->ensureIndex('meta_whatsapp_connections', ['organization_id'], 'meta_wa_conn_org_uniq', true);
        $this->ensureIndex('meta_whatsapp_connections', ['phone_number_id'], 'meta_wa_conn_phone_uniq', true);
        $this->ensureIndex('meta_whatsapp_daily_deliveries', ['meta_whatsapp_connection_id', 'user_id', 'report_date'], 'meta_wa_delivery_unique', true);
        $this->ensureIndex('meta_whatsapp_daily_deliveries', ['organization_id', 'report_date', 'status'], 'meta_wa_delivery_lookup');
        $this->ensureIndex('meta_whatsapp_inbound_events', ['meta_message_id'], 'meta_wa_event_message_uniq', true);
        $this->ensureIndex('meta_whatsapp_inbound_events', ['organization_id', 'created_at'], 'meta_wa_inbound_org_date');

        $this->ensureForeignKey('meta_whatsapp_connections', 'organization_id', 'organizations', 'id', 'meta_wa_conn_org_fk', 'cascade');
        $this->ensureForeignKey('meta_whatsapp_daily_deliveries', 'meta_whatsapp_connection_id', 'meta_whatsapp_connections', 'id', 'meta_wa_delivery_conn_fk', 'cascade');
        $this->ensureForeignKey('meta_whatsapp_daily_deliveries', 'organization_id', 'organizations', 'id', 'meta_wa_delivery_org_fk', 'cascade');
        $this->ensureForeignKey('meta_whatsapp_daily_deliveries', 'user_id', 'users', 'id', 'meta_wa_delivery_user_fk', 'cascade');
        $this->ensureForeignKey('meta_whatsapp_inbound_events', 'meta_whatsapp_connection_id', 'meta_whatsapp_connections', 'id', 'meta_wa_event_conn_fk', 'cascade');
        $this->ensureForeignKey('meta_whatsapp_inbound_events', 'organization_id', 'organizations', 'id', 'meta_wa_event_org_fk', 'cascade');
        $this->ensureForeignKey('meta_whatsapp_inbound_events', 'user_id', 'users', 'id', 'meta_wa_event_user_fk', 'null');
    }

    private function ensureTable(string $name, callable $definition, array $requiredColumns): void
    {
        if (! Schema::hasTable($name)) {
            Schema::create($name, $definition);
        }

        foreach ($requiredColumns as $column) {
            if (! Schema::hasColumn($name, $column)) {
                throw new RuntimeException("Cannot resume Meta WhatsApp migration: table [{$name}] is missing column [{$column}].");
            }
        }
    }

    private function ensureIndex(string $tableName, array $columns, string $name, bool $unique = false): void
    {
        $exists = collect(Schema::getIndexes($tableName))->contains(
            fn (array $index) => ($index['columns'] ?? []) === $columns && (bool) ($index['unique'] ?? false) === $unique
        );
        if ($exists) return;

        Schema::table($tableName, function (Blueprint $table) use ($columns, $name, $unique) {
            $unique ? $table->unique($columns, $name) : $table->index($columns, $name);
        });
    }

    private function ensureForeignKey(string $tableName, string $column, string $referencedTable, string $referencedColumn, string $name, string $onDelete): void
    {
        $exists = collect(Schema::getForeignKeys($tableName))->contains(
            fn (array $foreignKey) => ($foreignKey['columns'] ?? []) === [$column]
                && ($foreignKey['foreign_table'] ?? null) === $referencedTable
                && ($foreignKey['foreign_columns'] ?? []) === [$referencedColumn]
        );
        if ($exists) return;

        Schema::table($tableName, function (Blueprint $table) use ($column, $referencedTable, $referencedColumn, $name, $onDelete) {
            $foreign = $table->foreign($column, $name)->references($referencedColumn)->on($referencedTable);
            $onDelete === 'null' ? $foreign->nullOnDelete() : $foreign->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('meta_whatsapp_inbound_events');
        Schema::dropIfExists('meta_whatsapp_daily_deliveries');
        Schema::dropIfExists('meta_whatsapp_connections');
    }
};
