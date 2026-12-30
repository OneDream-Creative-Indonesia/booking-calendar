<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ErpEvent extends Model
{
    protected $fillable = [
        'code',
        'name',
        'start_date',
        'end_date',
        'location',
        'erp_customer_id',
        'customer_name',
        'booth_setup',
        'expected_revenue',
        'status',
        'notes',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'expected_revenue' => 'decimal:2',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $model) {
            if (empty($model->code)) {
                $next = ((int) static::max('id')) + 1;
                $model->code = 'EVT-' . str_pad((string) $next, 3, '0', STR_PAD_LEFT);
            }
        });
    }

    public function customer()
    {
        return $this->belongsTo(ErpCustomer::class, 'erp_customer_id');
    }

    public function eventAssets()
    {
        return $this->hasMany(ErpEventAsset::class);
    }

    public function eventInventories()
    {
        return $this->hasMany(ErpEventInventory::class);
    }

    /**
     * Cek bentrok penggunaan aset pada rentang tanggal yang overlap dengan event lain.
     *
     * @return array<int, string> Daftar pesan konflik
     */
    public function checkAssetConflicts(): array
    {
        if (!$this->start_date || !$this->end_date || $this->status === 'cancelled') {
            return [];
        }

        $conflicts = [];
        $this->loadMissing('eventAssets.asset');

        foreach ($this->eventAssets as $ea) {
            $asset = $ea->asset;
            if (!$asset) {
                continue;
            }

            $usedElsewhere = (int) ErpEventAsset::query()
                ->where('erp_asset_id', $asset->id)
                ->whereHas('event', function ($q) {
                    $q->where('id', '!=', $this->id)
                        ->where('status', '!=', 'cancelled')
                        ->whereDate('start_date', '<=', $this->end_date)
                        ->whereDate('end_date', '>=', $this->start_date);
                })
                ->sum('quantity');

            $totalRequested = $usedElsewhere + (int) $ea->quantity;
            if ($totalRequested > (int) $asset->stock) {
                $conflicts[] = "{$asset->name}: dibutuhkan {$totalRequested}, stok tersedia {$asset->stock}";
            }
        }

        return $conflicts;
    }
}
