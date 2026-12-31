<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('bookings') && !Schema::hasColumn('bookings', 'print_count')) {
            Schema::table('bookings', function (Blueprint $table) {
                $table->unsignedInteger('print_count')->default(0)->after('people_count');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('bookings') && Schema::hasColumn('bookings', 'print_count')) {
            Schema::table('bookings', function (Blueprint $table) {
                $table->dropColumn('print_count');
            });
        }
    }
};
