<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ErpEventInventory extends Model
{
    protected $fillable = [
        'erp_event_id',
        'erp_inventory_id',
        'quantity',
    ];

    protected $casts = [
        'quantity' => 'integer',
    ];

    public function event()
    {
        return $this->belongsTo(ErpEvent::class, 'erp_event_id');
    }

    public function inventory()
    {
        return $this->belongsTo(ErpInventory::class, 'erp_inventory_id');
    }
}
