<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ErpEventAsset extends Model
{
    protected $fillable = [
        'erp_event_id',
        'erp_asset_id',
        'quantity',
    ];

    protected $casts = [
        'quantity' => 'integer',
    ];

    public function event()
    {
        return $this->belongsTo(ErpEvent::class, 'erp_event_id');
    }

    public function asset()
    {
        return $this->belongsTo(ErpAsset::class, 'erp_asset_id');
    }
}
