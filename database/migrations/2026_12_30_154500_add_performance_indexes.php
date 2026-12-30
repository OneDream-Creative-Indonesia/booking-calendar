<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('bookings')) {
            $hasIdx = collect(DB::select("SHOW INDEX FROM `bookings` WHERE Key_name = 'idx_bookings_date_pkg_status'"))->isNotEmpty();
            if (!$hasIdx) {
                Schema::table('bookings', function (Blueprint $table) {
                    $table->index(['date', 'package_id', 'status'], 'idx_bookings_date_pkg_status');
                });
            }
        }

        if (Schema::hasTable('albums')) {
            $hasIdx = collect(DB::select("SHOW INDEX FROM `albums` WHERE Key_name = 'idx_albums_group_name'"))->isNotEmpty();
            if (!$hasIdx) {
                Schema::table('albums', function (Blueprint $table) {
                    $table->index('group_name', 'idx_albums_group_name');
                });
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('bookings')) {
            Schema::table('bookings', function (Blueprint $table) {
                $table->dropIndex('idx_bookings_date_pkg_status');
            });
        }
        if (Schema::hasTable('albums')) {
            Schema::table('albums', function (Blueprint $table) {
                $table->dropIndex('idx_albums_group_name');
            });
        }
    }
};
