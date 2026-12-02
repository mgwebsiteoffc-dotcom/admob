<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('leads', function (Blueprint $table) {
            $table->boolean('call_requested')->default(false)->after('interest');
            $table->date('preferred_call_date')->nullable()->after('call_requested');
            $table->string('preferred_call_slot', 40)->nullable()->after('preferred_call_date');
            $table->json('selling_platforms')->nullable()->after('company');
            $table->string('monthly_revenue_range', 60)->nullable()->after('selling_platforms');
        });
    }

    public function down(): void
    {
        Schema::table('leads', function (Blueprint $table) {
            $table->dropColumn([
                'call_requested',
                'preferred_call_date',
                'preferred_call_slot',
                'selling_platforms',
                'monthly_revenue_range',
            ]);
        });
    }
};
