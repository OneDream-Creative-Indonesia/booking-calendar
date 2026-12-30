<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ErpVendor extends Model
{
    protected $fillable = [
        'name',
        'contact_person',
        'phone',
        'email',
        'marketplace_link',
        'address',
        'notes',
    ];

    public function procurements()
    {
        return $this->hasMany(ErpProcurementRequest::class);
    }
}
