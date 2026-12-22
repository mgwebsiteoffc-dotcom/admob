<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->unsignedSmallInteger('tour_completed_version')->default(0)->after('accepted_at');
            $table->timestamp('tour_completed_at')->nullable()->after('tour_completed_version');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['tour_completed_version', 'tour_completed_at']);
        });
    }
};
