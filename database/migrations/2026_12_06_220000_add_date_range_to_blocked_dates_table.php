<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('blocked_dates')) {
            Schema::table('blocked_dates', function (Blueprint $table) {
                if (!Schema::hasColumn('blocked_dates', 'end_date')) {
                    $table->date('end_date')->nullable()->after('date');
                }
                if (!Schema::hasColumn('blocked_dates', 'is_full_day')) {
                    $table->boolean('is_full_day')->default(false)->after('end_date');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('blocked_dates')) {
            Schema::table('blocked_dates', function (Blueprint $table) {
                if (Schema::hasColumn('blocked_dates', 'end_date')) {
                    $table->dropColumn('end_date');
                }
                if (Schema::hasColumn('blocked_dates', 'is_full_day')) {
                    $table->dropColumn('is_full_day');
                }
            });
        }
    }
};
