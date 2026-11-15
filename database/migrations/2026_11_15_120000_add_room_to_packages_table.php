<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('packages') && !Schema::hasColumn('packages', 'room')) {
            Schema::table('packages', function (Blueprint $table) {
                $table->string('room', 50)->nullable()->default('Lt 1')->after('title');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('packages') && Schema::hasColumn('packages', 'room')) {
            Schema::table('packages', function (Blueprint $table) {
                $table->dropColumn('room');
            });
        }
    }
};
