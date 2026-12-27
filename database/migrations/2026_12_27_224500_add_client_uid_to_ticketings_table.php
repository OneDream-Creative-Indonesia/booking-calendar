<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('ticketings') && !Schema::hasColumn('ticketings', 'client_uid')) {
            Schema::table('ticketings', function (Blueprint $table) {
                $table->string('client_uid', 64)->nullable()->index();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('ticketings') && Schema::hasColumn('ticketings', 'client_uid')) {
            Schema::table('ticketings', function (Blueprint $table) {
                $table->dropColumn('client_uid');
            });
        }
    }
};
