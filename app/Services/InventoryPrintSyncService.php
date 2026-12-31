<?php

namespace App\Services;

use App\Models\ErpInventory;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class InventoryPrintSyncService
{
    /**
     * Sesuaikan stok Kertas & Plastik di Inventori ERP berdasarkan selisih jumlah cetak.
     *
     * @param string $scope  'studio' (dari Booking) atau 'event' (dari Registrasi/Ticketing)
     * @param int    $delta  > 0 mengurangi stok, < 0 mengembalikan stok
     */
    public static function syncByScope(string $scope, int $delta): void
    {
        if ($delta === 0) {
            return;
        }

        $scopeKey = strtolower(trim($scope));
        if (!in_array($scopeKey, ['studio', 'event'], true)) {
            return;
        }

        try {
            if (!Schema::hasTable('erp_inventories')) {
                return;
            }

            DB::transaction(function () use ($scopeKey, $delta) {
                $items = ErpInventory::query()
                    ->whereRaw("LOWER(COALESCE(notes, '')) LIKE ?", ['%' . $scopeKey . '%'])
                    ->where(function ($q) {
                        $q->whereRaw('LOWER(name) LIKE ?', ['%kertas%'])
                          ->orWhereRaw('LOWER(name) LIKE ?', ['%plastik%']);
                    })
                    ->lockForUpdate()
                    ->get(['id', 'name', 'stock']);

                foreach ($items as $item) {
                    $newStock = max(0, (int) $item->stock - $delta);
                    if ($newStock !== (int) $item->stock) {
                        DB::table('erp_inventories')
                            ->where('id', $item->id)
                            ->update([
                                'stock' => $newStock,
                                'updated_at' => now(),
                            ]);
                    }
                }
            });
        } catch (\Throwable $e) {
            Log::warning("Gagal sinkron stok inventori ({$scopeKey}, delta={$delta}): " . $e->getMessage());
        }
    }
}
