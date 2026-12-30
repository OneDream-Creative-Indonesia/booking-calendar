<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ErpCalendarActivity extends Model
{
    protected $fillable = [
        'code',
        'title',
        'notes',
        'activity_date',
        'repeat_type',
        'created_by',
    ];

    protected $casts = [
        'activity_date' => 'date',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $model) {
            if (empty($model->code)) {
                $next = ((int) static::max('id')) + 1;
                $model->code = 'ACT-' . str_pad((string) $next, 3, '0', STR_PAD_LEFT);
            }
            if (empty($model->created_by) && auth()->check()) {
                $model->created_by = auth()->user()->name;
            }
        });
    }
}
