<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ErpInventory extends Model
{
    protected $fillable = [
        'code',
        'name',
        'erp_category_id',
        'erp_uom_id',
        'stock',
        'min_stock',
        'unit_price',
        'photo_path',
        'notes',
    ];

    protected $casts = [
        'stock' => 'integer',
        'min_stock' => 'integer',
        'unit_price' => 'decimal:2',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $model) {
            if (empty($model->code)) {
                $next = ((int) static::max('id')) + 1;
                $model->code = 'INV-' . str_pad((string) $next, 3, '0', STR_PAD_LEFT);
            }
        });

        static::updated(function (self $model) {
            if ($model->wasChanged('stock')) {
                $oldStock = (int) $model->getOriginal('stock');
                $newStock = (int) $model->stock;
                $minStock = (int) $model->min_stock;

                if ($oldStock > $minStock && $newStock <= $minStock) {
                    \App\Services\InventoryPrintSyncService::sendLowStockAlert($model->id, $oldStock, 'edit manual inventori');
                }
            }
        });
    }

    public function category()
    {
        return $this->belongsTo(ErpCategory::class, 'erp_category_id');
    }

    public function uom()
    {
        return $this->belongsTo(ErpUom::class, 'erp_uom_id');
    }

    public function isLowStock(): bool
    {
        return (int) $this->stock <= (int) $this->min_stock;
    }
}
