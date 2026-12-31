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
     * Aturan:
     * - Scope 'studio' (Booking): Kertas & Plastik dikurangi 1:1 sesuai jumlah cetak.
     * - Scope 'event' (Registrasi/Ticketing):
     *   - Plastik dikurangi 1:1 per strip.
     *   - Kertas (4R) dikurangi 1 lembar setiap 2 strip (intdiv(total_strip, 2)),
     *     dihitung dari selisih total strip sebelum vs sesudah mutasi agar akurat saat +/- 1 strip.
     *
     * @param string $scope  'studio' atau 'event'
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
                $paperDelta = $delta;

                if ($scopeKey === 'event' && Schema::hasTable('ticketings')) {
                    // Mutasi pada ticketings sudah disimpan saat syncByScope dipanggil
                    $currentTotalStrips = (int) DB::table('ticketings')->sum('cetak');
                    $previousTotalStrips = max(0, $currentTotalStrips - $delta);
                    $paperDelta = intdiv($currentTotalStrips, 2) - intdiv($previousTotalStrips, 2);
                }

                $items = ErpInventory::query()
                    ->whereRaw("LOWER(COALESCE(notes, '')) LIKE ?", ['%' . $scopeKey . '%'])
                    ->where(function ($q) {
                        $q->whereRaw('LOWER(name) LIKE ?', ['%kertas%'])
                          ->orWhereRaw('LOWER(name) LIKE ?', ['%plastik%']);
                    })
                    ->lockForUpdate()
                    ->get(['id', 'name', 'stock']);

                foreach ($items as $item) {
                    $nameLower = mb_strtolower((string) $item->name, 'UTF-8');
                    $isPaper = str_contains($nameLower, 'kertas');
                    $applyDelta = ($scopeKey === 'event' && $isPaper) ? $paperDelta : $delta;

                    if ($applyDelta === 0) {
                        continue;
                    }

                    $newStock = max(0, (int) $item->stock - $applyDelta);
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
