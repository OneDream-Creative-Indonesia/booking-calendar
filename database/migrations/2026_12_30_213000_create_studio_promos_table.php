<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('studio_promos')) {
            Schema::create('studio_promos', function (Blueprint $table) {
                $table->id();
                $table->string('title', 255);
                $table->string('promo_code', 100)->nullable();
                $table->text('info')->nullable();
                $table->date('start_date')->nullable();
                $table->date('end_date')->nullable();
                $table->enum('discount_type', ['percent', 'nominal'])->default('percent');
                $table->decimal('discount_value', 15, 2)->default(0);
                $table->text('terms')->nullable();
                $table->text('calculation_guide')->nullable();
                $table->boolean('is_active')->default(true);
                $table->string('created_by', 255)->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('studio_promos');
    }
};
