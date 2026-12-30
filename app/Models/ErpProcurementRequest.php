<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class ErpProcurementRequest extends Model
{
    protected $fillable = [
        'code',
        'requested_by',
        'erp_vendor_id',
        'supplier_name',
        'marketplace_link',
        'attachment_path',
        'status',
        'rejection_reason',
        'total_cost',
        'approved_by',
        'received_at',
        'notes',
    ];

    protected $casts = [
        'total_cost' => 'decimal:2',
        'received_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $model) {
            if (empty($model->code)) {
                $next = ((int) static::max('id')) + 1;
                $model->code = 'PR-' . str_pad((string) $next, 5, '0', STR_PAD_LEFT);
            }
            if (empty($model->requested_by) && auth()->check()) {
                $model->requested_by = auth()->user()->name;
            }
        });

        static::saved(function (self $model) {
            if ($model->status === 'Received' && !$model->received_at) {
                DB::transaction(function () use ($model) {
                    $fresh = static::where('id', $model->id)->lockForUpdate()->first();
                    if (!$fresh || $fresh->received_at) {
                        return;
                    }
                    foreach ($fresh->items as $item) {
                        if ($item->erp_inventory_id && (int) $item->quantity > 0) {
                            ErpInventory::where('id', $item->erp_inventory_id)->increment('stock', (int) $item->quantity);
                        }
                    }
                    static::withoutEvents(fn () => $fresh->update(['received_at' => now()]));
                });
            }
        });
    }

    public function vendor()
    {
        return $this->belongsTo(ErpVendor::class, 'erp_vendor_id');
    }

    public function items()
    {
        return $this->hasMany(ErpProcurementItem::class);
    }

    public function recalculateTotal(): void
    {
        $sum = (float) $this->items()->sum('total_cost');
        static::withoutEvents(fn () => $this->update(['total_cost' => $sum]));
    }
}
