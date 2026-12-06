<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class BlockedDate extends Model
{
    use HasFactory;

    protected $fillable = [
        'date',
        'end_date',
        'is_full_day',
        'start_time',
        'end_time',
        'package_ids',
    ];

    protected $casts = [
        'package_ids' => 'array',
        'is_full_day' => 'boolean',
    ];

    public static function ensureExtraColumns(): void
    {
        static $checked = false;
        if ($checked) {
            return;
        }
        $checked = true;

        try {
            if (!Schema::hasTable('blocked_dates')) {
                return;
            }
            Schema::table('blocked_dates', function (Blueprint $table) {
                if (!Schema::hasColumn('blocked_dates', 'end_date')) {
                    $table->date('end_date')->nullable()->after('date');
                }
                if (!Schema::hasColumn('blocked_dates', 'is_full_day')) {
                    $table->boolean('is_full_day')->default(false)->after('end_date');
                }
            });
        } catch (\Throwable $e) {
            // Abaikan jika koneksi DB belum siap
        }
    }
}
