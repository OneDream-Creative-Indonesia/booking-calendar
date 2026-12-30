<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ErpUom extends Model
{
    protected $fillable = ['name'];

    public function inventories()
    {
        return $this->hasMany(ErpInventory::class);
    }
}
