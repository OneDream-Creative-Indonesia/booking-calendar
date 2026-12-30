<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('erp_events')) {
            Schema::table('erp_events', function (Blueprint $table) {
                if (!Schema::hasColumn('erp_events', 'assigned_staff')) {
                    $table->json('assigned_staff')->nullable()->after('notes');
                }
                if (!Schema::hasColumn('erp_events', 'linked_event_id')) {
                    $table->unsignedBigInteger('linked_event_id')->nullable()->after('assigned_staff');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('erp_events')) {
            Schema::table('erp_events', function (Blueprint $table) {
                if (Schema::hasColumn('erp_events', 'linked_event_id')) {
                    $table->dropColumn('linked_event_id');
                }
                if (Schema::hasColumn('erp_events', 'assigned_staff')) {
                    $table->dropColumn('assigned_staff');
                }
            });
        }
    }
};
