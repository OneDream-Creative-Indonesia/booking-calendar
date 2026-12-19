<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('events')) {
            Schema::table('events', function (Blueprint $table) {
                if (!Schema::hasColumn('events', 'is_email_active')) {
                    $table->boolean('is_email_active')->default(true);
                }
                if (!Schema::hasColumn('events', 'is_wa_active')) {
                    $table->boolean('is_wa_active')->default(true);
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('events')) {
            Schema::table('events', function (Blueprint $table) {
                if (Schema::hasColumn('events', 'is_email_active')) {
                    $table->dropColumn('is_email_active');
                }
                if (Schema::hasColumn('events', 'is_wa_active')) {
                    $table->dropColumn('is_wa_active');
                }
            });
        }
    }
};
