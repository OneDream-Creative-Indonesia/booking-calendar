<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ErpCustomer extends Model
{
    protected $fillable = [
        'name',
        'phone',
        'email',
        'total_visits',
        'last_visit_date',
        'total_spending',
        'notes',
    ];

    protected $casts = [
        'total_visits' => 'integer',
        'last_visit_date' => 'date',
        'total_spending' => 'decimal:2',
    ];

    public function events()
    {
        return $this->hasMany(ErpEvent::class);
    }
}
