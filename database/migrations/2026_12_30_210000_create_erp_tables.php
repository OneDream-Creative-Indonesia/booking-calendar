<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('erp_categories')) {
            Schema::create('erp_categories', function (Blueprint $table) {
                $table->id();
                $table->string('name', 100)->unique();
                $table->timestamps();
            });

            DB::table('erp_categories')->insertOrIgnore([
                ['name' => 'Kamera & Lensa', 'created_at' => now(), 'updated_at' => now()],
                ['name' => 'Lighting', 'created_at' => now(), 'updated_at' => now()],
                ['name' => 'Printer & Kertas', 'created_at' => now(), 'updated_at' => now()],
                ['name' => 'Properti & Booth', 'created_at' => now(), 'updated_at' => now()],
                ['name' => 'Supplies / Habis Pakai', 'created_at' => now(), 'updated_at' => now()],
            ]);
        }

        if (!Schema::hasTable('erp_uoms')) {
            Schema::create('erp_uoms', function (Blueprint $table) {
                $table->id();
                $table->string('name', 50)->unique();
                $table->timestamps();
            });

            DB::table('erp_uoms')->insertOrIgnore([
                ['name' => 'pcs', 'created_at' => now(), 'updated_at' => now()],
                ['name' => 'unit', 'created_at' => now(), 'updated_at' => now()],
                ['name' => 'box', 'created_at' => now(), 'updated_at' => now()],
                ['name' => 'roll', 'created_at' => now(), 'updated_at' => now()],
                ['name' => 'set', 'created_at' => now(), 'updated_at' => now()],
                ['name' => 'pack', 'created_at' => now(), 'updated_at' => now()],
            ]);
        }

        if (!Schema::hasTable('erp_vendors')) {
            Schema::create('erp_vendors', function (Blueprint $table) {
                $table->id();
                $table->string('name', 255);
                $table->string('contact_person', 255)->nullable();
                $table->string('phone', 50)->nullable();
                $table->string('email', 255)->nullable();
                $table->string('marketplace_link', 500)->nullable();
                $table->text('address')->nullable();
                $table->text('notes')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('erp_assets')) {
            Schema::create('erp_assets', function (Blueprint $table) {
                $table->id();
                $table->string('code', 20)->unique();
                $table->string('name', 255);
                $table->foreignId('erp_category_id')->nullable()->constrained('erp_categories')->nullOnDelete();
                $table->unsignedInteger('stock')->default(1);
                $table->enum('condition', ['good', 'repair', 'broken'])->default('good');
                $table->enum('status', ['active', 'inactive'])->default('active');
                $table->string('location', 255)->nullable();
                $table->decimal('purchase_price', 15, 2)->nullable();
                $table->string('photo_path', 500)->nullable();
                $table->text('notes')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('erp_inventories')) {
            Schema::create('erp_inventories', function (Blueprint $table) {
                $table->id();
                $table->string('code', 20)->unique();
                $table->string('name', 255);
                $table->foreignId('erp_category_id')->nullable()->constrained('erp_categories')->nullOnDelete();
                $table->foreignId('erp_uom_id')->nullable()->constrained('erp_uoms')->nullOnDelete();
                $table->integer('stock')->default(0);
                $table->integer('min_stock')->default(5);
                $table->decimal('unit_price', 15, 2)->default(0);
                $table->string('photo_path', 500)->nullable();
                $table->text('notes')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('erp_customers')) {
            Schema::create('erp_customers', function (Blueprint $table) {
                $table->id();
                $table->string('name', 255);
                $table->string('phone', 30)->nullable();
                $table->string('email', 255)->nullable();
                $table->unsignedInteger('total_visits')->default(0);
                $table->date('last_visit_date')->nullable();
                $table->decimal('total_spending', 15, 2)->default(0);
                $table->text('notes')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('erp_events')) {
            Schema::create('erp_events', function (Blueprint $table) {
                $table->id();
                $table->string('code', 20)->unique();
                $table->string('name', 255);
                $table->date('start_date');
                $table->date('end_date');
                $table->string('location', 255)->nullable();
                $table->foreignId('erp_customer_id')->nullable()->constrained('erp_customers')->nullOnDelete();
                $table->string('customer_name', 255)->nullable();
                $table->text('booth_setup')->nullable();
                $table->decimal('expected_revenue', 15, 2)->nullable();
                $table->enum('status', ['upcoming', 'in_progress', 'completed', 'cancelled'])->default('upcoming');
                $table->text('notes')->nullable();
                $table->timestamps();
                $table->index(['start_date', 'end_date', 'status'], 'idx_erp_events_dates_status');
            });
        }

        if (!Schema::hasTable('erp_event_assets')) {
            Schema::create('erp_event_assets', function (Blueprint $table) {
                $table->id();
                $table->foreignId('erp_event_id')->constrained('erp_events')->cascadeOnDelete();
                $table->foreignId('erp_asset_id')->constrained('erp_assets')->cascadeOnDelete();
                $table->unsignedInteger('quantity')->default(1);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('erp_event_inventories')) {
            Schema::create('erp_event_inventories', function (Blueprint $table) {
                $table->id();
                $table->foreignId('erp_event_id')->constrained('erp_events')->cascadeOnDelete();
                $table->foreignId('erp_inventory_id')->constrained('erp_inventories')->cascadeOnDelete();
                $table->unsignedInteger('quantity')->default(1);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('erp_procurement_requests')) {
            Schema::create('erp_procurement_requests', function (Blueprint $table) {
                $table->id();
                $table->string('code', 20)->unique();
                $table->string('requested_by', 255);
                $table->foreignId('erp_vendor_id')->nullable()->constrained('erp_vendors')->nullOnDelete();
                $table->string('supplier_name', 255)->nullable();
                $table->string('marketplace_link', 500)->nullable();
                $table->string('attachment_path', 500)->nullable();
                $table->enum('status', ['Draft', 'Waiting Approval', 'Approved', 'Rejected', 'Received'])->default('Draft');
                $table->text('rejection_reason')->nullable();
                $table->decimal('total_cost', 15, 2)->default(0);
                $table->string('approved_by', 255)->nullable();
                $table->timestamp('received_at')->nullable();
                $table->text('notes')->nullable();
                $table->timestamps();
                $table->index('status', 'idx_erp_pr_status');
            });
        }

        if (!Schema::hasTable('erp_procurement_items')) {
            Schema::create('erp_procurement_items', function (Blueprint $table) {
                $table->id();
                $table->foreignId('erp_procurement_request_id')->constrained('erp_procurement_requests')->cascadeOnDelete();
                $table->enum('item_classification', ['Supplies', 'Equipment'])->default('Supplies');
                $table->foreignId('erp_inventory_id')->nullable()->constrained('erp_inventories')->nullOnDelete();
                $table->string('item_name', 255);
                $table->unsignedInteger('quantity')->default(1);
                $table->decimal('cost', 15, 2)->default(0);
                $table->string('additional_charge', 255)->nullable();
                $table->decimal('additional_cost', 15, 2)->default(0);
                $table->decimal('total_cost', 15, 2)->default(0);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('erp_calendar_activities')) {
            Schema::create('erp_calendar_activities', function (Blueprint $table) {
                $table->id();
                $table->string('code', 20)->unique();
                $table->string('title', 255);
                $table->text('notes')->nullable();
                $table->date('activity_date');
                $table->enum('repeat_type', ['none', 'daily', 'weekly', 'monthly', 'yearly'])->default('none');
                $table->string('created_by', 100)->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('erp_calendar_activities');
        Schema::dropIfExists('erp_procurement_items');
        Schema::dropIfExists('erp_procurement_requests');
        Schema::dropIfExists('erp_event_inventories');
        Schema::dropIfExists('erp_event_assets');
        Schema::dropIfExists('erp_events');
        Schema::dropIfExists('erp_customers');
        Schema::dropIfExists('erp_inventories');
        Schema::dropIfExists('erp_assets');
        Schema::dropIfExists('erp_vendors');
        Schema::dropIfExists('erp_uoms');
        Schema::dropIfExists('erp_categories');
    }
};
