<?php

namespace App\Filament\Pages;

use App\Models\Booking;
use App\Models\ErpAsset;
use App\Models\ErpEvent;
use App\Models\ErpInventory;
use App\Models\ErpProcurementRequest;
use Carbon\Carbon;
use Filament\Actions\Action;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Schema;

class ErpFinanceReport extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-banknotes';
    protected static ?string $navigationLabel = 'Laporan Keuangan ERP';
    protected static ?string $title = 'Laporan Keuangan & Ringkasan ERP';
    protected static ?string $navigationGroup = 'Keuangan';
    protected static ?int $navigationSort = 1;
    protected static string $view = 'filament.pages.erp-finance-report';

    public string $startDate = '';
    public string $endDate = '';

    public static function canAccess(): bool
    {
        return auth()->user()?->hasRole('super_admin') ?? false;
    }

    public function mount(): void
    {
        $this->startDate = Carbon::now('Asia/Jakarta')->startOfMonth()->toDateString();
        $this->endDate = Carbon::now('Asia/Jakarta')->endOfMonth()->toDateString();
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('export_csv')
                ->label('Export CSV')
                ->icon('heroicon-o-arrow-down-tray')
                ->color('primary')
                ->action(fn () => $this->exportCsv()),
        ];
    }

    public function getSummaryProperty(): array
    {
        $start = $this->startDate ?: Carbon::now('Asia/Jakarta')->startOfMonth()->toDateString();
        $end = $this->endDate ?: Carbon::now('Asia/Jakarta')->endOfMonth()->toDateString();

        $bookingRevenue = 0.0;
        $bookingCount = 0;
        if (Schema::hasTable('bookings')) {
            $bQuery = Booking::query()
                ->whereBetween('date', [$start, $end])
                ->where(fn ($q) => $q->whereNull('status')->orWhere('status', '!=', 'canceled'));
            $bookingCount = (int) (clone $bQuery)->count();
            $bookingRevenue = (float) (clone $bQuery)->sum('price');
        }

        $erpEventRevenue = 0.0;
        $erpEventCount = 0;
        $upcomingEvents = collect();
        if (Schema::hasTable('erp_events')) {
            $eQuery = ErpEvent::query()
                ->where('status', '!=', 'cancelled')
                ->whereBetween('start_date', [$start, $end]);
            $erpEventCount = (int) (clone $eQuery)->count();
            $erpEventRevenue = (float) (clone $eQuery)->sum('expected_revenue');
            $upcomingEvents = ErpEvent::query()
                ->where('status', '!=', 'cancelled')
                ->whereDate('end_date', '>=', Carbon::now('Asia/Jakarta')->toDateString())
                ->orderBy('start_date')
                ->limit(5)
                ->get();
        }

        $procurementExpense = 0.0;
        $procurementCount = 0;
        if (Schema::hasTable('erp_procurement_requests')) {
            $pQuery = ErpProcurementRequest::query()
                ->whereIn('status', ['Approved', 'Received'])
                ->whereDate('created_at', '>=', $start)
                ->whereDate('created_at', '<=', $end);
            $procurementCount = (int) (clone $pQuery)->count();
            $procurementExpense = (float) (clone $pQuery)->sum('total_cost');
        }

        $totalAssetValue = 0.0;
        if (Schema::hasTable('erp_assets')) {
            $totalAssetValue = (float) ErpAsset::where('status', 'active')
                ->selectRaw('COALESCE(SUM(COALESCE(purchase_price, 0) * stock), 0) as total')
                ->value('total');
        }

        $totalInventoryValue = 0.0;
        $lowStockItems = collect();
        if (Schema::hasTable('erp_inventories')) {
            $totalInventoryValue = (float) ErpInventory::query()
                ->selectRaw('COALESCE(SUM(unit_price * stock), 0) as total')
                ->value('total');
            $lowStockItems = ErpInventory::with('uom')
                ->whereColumn('stock', '<=', 'min_stock')
                ->orderBy('stock')
                ->limit(10)
                ->get();
        }

        $totalIncome = $bookingRevenue + $erpEventRevenue;
        $netProfit = $totalIncome - $procurementExpense;

        return [
            'start' => $start,
            'end' => $end,
            'booking_revenue' => $bookingRevenue,
            'booking_count' => $bookingCount,
            'erp_event_revenue' => $erpEventRevenue,
            'erp_event_count' => $erpEventCount,
            'procurement_expense' => $procurementExpense,
            'procurement_count' => $procurementCount,
            'total_income' => $totalIncome,
            'net_profit' => $netProfit,
            'total_asset_value' => $totalAssetValue,
            'total_inventory_value' => $totalInventoryValue,
            'low_stock_items' => $lowStockItems,
            'upcoming_events' => $upcomingEvents,
        ];
    }

    public function exportCsv()
    {
        abort_unless(auth()->user()?->hasRole('super_admin'), 403);
        $s = $this->summary;
        $fileName = 'laporan-keuangan-erp-' . $s['start'] . '-sd-' . $s['end'] . '.csv';

        return response()->streamDownload(function () use ($s) {
            $h = fopen('php://output', 'w');
            fprintf($h, chr(0xEF) . chr(0xBB) . chr(0xBF));
            fputcsv($h, ['Komponen', 'Jumlah / Transaksi', 'Nominal (IDR)']);
            fputcsv($h, ['Pendapatan Booking Studio', $s['booking_count'], $s['booking_revenue']]);
            fputcsv($h, ['Estimasi Pendapatan Event ERP', $s['erp_event_count'], $s['erp_event_revenue']]);
            fputcsv($h, ['Total Pendapatan', '-', $s['total_income']]);
            fputcsv($h, ['Pengeluaran Procurement (Approved/Received)', $s['procurement_count'], $s['procurement_expense']]);
            fputcsv($h, ['Laba Bersih Estimasi', '-', $s['net_profit']]);
            fputcsv($h, ['Total Nilai Aset Aktif', '-', $s['total_asset_value']]);
            fputcsv($h, ['Total Nilai Stok Inventori', '-', $s['total_inventory_value']]);
            fclose($h);
        }, $fileName, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
