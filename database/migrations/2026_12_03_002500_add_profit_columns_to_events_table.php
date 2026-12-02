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
                if (!Schema::hasColumn('events', 'modal_per_cetak')) {
                    $table->decimal('modal_per_cetak', 12, 2)->default(0);
                }
                if (!Schema::hasColumn('events', 'pengeluaran_items')) {
                    $table->longText('pengeluaran_items')->nullable();
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('events')) {
            Schema::table('events', function (Blueprint $table) {
                if (Schema::hasColumn('events', 'modal_per_cetak')) {
                    $table->dropColumn('modal_per_cetak');
                }
                if (Schema::hasColumn('events', 'pengeluaran_items')) {
                    $table->dropColumn('pengeluaran_items');
                }
            });
        }
    }
};
