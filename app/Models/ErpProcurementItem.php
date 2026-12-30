<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ErpProcurementItem extends Model
{
    protected $fillable = [
        'erp_procurement_request_id',
        'item_classification',
        'erp_inventory_id',
        'item_name',
        'quantity',
        'cost',
        'additional_charge',
        'additional_cost',
        'total_cost',
    ];

    protected $casts = [
        'quantity' => 'integer',
        'cost' => 'decimal:2',
        'additional_cost' => 'decimal:2',
        'total_cost' => 'decimal:2',
    ];

    protected static function booted(): void
    {
        static::saving(function (self $model) {
            $qty = max(0, (int) ($model->quantity ?? 0));
            $cost = (float) ($model->cost ?? 0);
            $extra = (float) ($model->additional_cost ?? 0);
            $model->total_cost = ($qty * $cost) + $extra;
        });

        static::saved(function (self $model) {
            $model->procurementRequest?->recalculateTotal();
        });

        static::deleted(function (self $model) {
            $model->procurementRequest?->recalculateTotal();
        });
    }

    public function procurementRequest()
    {
        return $this->belongsTo(ErpProcurementRequest::class, 'erp_procurement_request_id');
    }

    public function inventory()
    {
        return $this->belongsTo(ErpInventory::class, 'erp_inventory_id');
    }
}
