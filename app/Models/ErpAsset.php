<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ErpAsset extends Model
{
    protected $fillable = [
        'code',
        'name',
        'erp_category_id',
        'stock',
        'condition',
        'status',
        'location',
        'purchase_price',
        'photo_path',
        'notes',
    ];

    protected $casts = [
        'stock' => 'integer',
        'purchase_price' => 'decimal:2',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $model) {
            if (empty($model->code)) {
                $next = ((int) static::max('id')) + 1;
                $model->code = 'AST-' . str_pad((string) $next, 3, '0', STR_PAD_LEFT);
            }
        });
    }

    public function category()
    {
        return $this->belongsTo(ErpCategory::class, 'erp_category_id');
    }

    public function eventAssets()
    {
        return $this->hasMany(ErpEventAsset::class);
    }
}
