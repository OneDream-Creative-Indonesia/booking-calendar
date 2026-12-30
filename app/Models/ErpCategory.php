<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ErpCategory extends Model
{
    protected $fillable = ['name'];

    public function assets()
    {
        return $this->hasMany(ErpAsset::class);
    }

    public function inventories()
    {
        return $this->hasMany(ErpInventory::class);
    }
}
