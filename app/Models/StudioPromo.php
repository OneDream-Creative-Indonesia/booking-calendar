<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class StudioPromo extends Model
{
    protected $fillable = [
        'title',
        'promo_code',
        'info',
        'start_date',
        'end_date',
        'discount_type',
        'discount_value',
        'terms',
        'calculation_guide',
        'is_active',
        'created_by',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'discount_value' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $model) {
            if (empty($model->created_by) && auth()->check()) {
                $model->created_by = auth()->user()->name;
            }
        });
    }

    public static function ensureTableExists(): void
    {
        static $checked = false;
        if ($checked) {
            return;
        }
        $checked = true;

        try {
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
        } catch (\Throwable $e) {
            // Abaikan jika koneksi DB belum siap
        }
    }

    public function getFormattedDiscountAttribute(): string
    {
        $val = (float) ($this->discount_value ?? 0);
        if ($this->discount_type === 'nominal') {
            return 'Rp ' . number_format($val, 0, ',', '.');
        }
        return rtrim(rtrim(number_format($val, 2, '.', ''), '0'), '.') . '%';
    }

    public function getPeriodLabelAttribute(): string
    {
        if ($this->start_date && $this->end_date) {
            return $this->start_date->format('d M Y') . ' – ' . $this->end_date->format('d M Y');
        }
        if ($this->start_date) {
            return 'Mulai ' . $this->start_date->format('d M Y');
        }
        if ($this->end_date) {
            return 'Sampai ' . $this->end_date->format('d M Y');
        }
        return 'Selalu Berlaku';
    }

    public function getRuntimeStatusAttribute(): string
    {
        if (!$this->is_active) {
            return 'Nonaktif';
        }
        $today = Carbon::now('Asia/Jakarta')->toDateString();
        if ($this->start_date && $this->start_date->toDateString() > $today) {
            return 'Akan Datang';
        }
        if ($this->end_date && $this->end_date->toDateString() < $today) {
            return 'Berakhir';
        }
        return 'Aktif';
    }
}
