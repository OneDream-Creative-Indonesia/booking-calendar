<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\ErpAsset;
use App\Models\ErpEvent;
use App\Models\ErpInventory;
use App\Models\ErpProcurementRequest;
use App\Models\Event;
use App\Models\Package;
use App\Models\Ticketing;
use Carbon\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;

class SnapFunAiService
{
    public function answer(string $question): string
    {
        $snapshot = $this->buildLiveSnapshot();
        return $this->tryLlmAnswer($question, $snapshot) ?? $this->buildLocalAnswer($question, $snapshot);
    }

    public function buildLiveSnapshot(): array
    {
        $now = Carbon::now('Asia/Jakarta');
        $startMonth = $now->copy()->startOfMonth()->toDateString();
        $endMonth = $now->copy()->endOfMonth()->toDateString();
        $today = $now->toDateString();
        $tomorrow = $now->copy()->addDay()->toDateString();

        $bookingToday = 0;
        $bookingTomorrow = 0;
        $bookingMonthCount = 0;
        $bookingMonthVisitors = 0;
        $bookingMonthRevenue = 0.0;
        $bookingAllCount = 0;
        $bookingAllRevenue = 0.0;
        $bookingAllVisitors = 0;
        $consentAllowed = 0;
        $consentDenied = 0;
        $topPackagesMonth = [];
        $topPackagesAll = [];
        $topBackgroundsMonth = [];
        $topBackgroundsAll = [];
        $roomStats = [];
        $peakHours = [];
        $voucherUsed = 0;

        if (Schema::hasTable('bookings')) {
            $all = Booking::with(['package:id,title,room', 'background:id,name'])
                ->where(fn ($q) => $q->whereNull('status')->orWhereNotIn('status', ['canceled', 'cancelled']))
                ->get(['id', 'package_id', 'background_id', 'voucher_id', 'date', 'time', 'price', 'people_count', 'confirmation', 'status']);

            $bookingAllCount = $all->count();
            $bookingAllRevenue = (float) $all->sum('price');
            $bookingAllVisitors = (int) $all->sum('people_count');
            $bookingToday = $all->filter(fn ($b) => optional($b->date)->toDateString() === $today || substr((string) $b->date, 0, 10) === $today)->count();
            $bookingTomorrow = $all->filter(fn ($b) => optional($b->date)->toDateString() === $tomorrow || substr((string) $b->date, 0, 10) === $tomorrow)->count();
            $consentAllowed = $all->filter(fn ($b) => (bool) $b->confirmation)->count();
            $consentDenied = $bookingAllCount - $consentAllowed;
            $voucherUsed = $all->filter(fn ($b) => !empty($b->voucher_id))->count();

            $month = $all->filter(function ($b) use ($startMonth, $endMonth) {
                $d = $b->date instanceof Carbon ? $b->date->toDateString() : substr((string) $b->date, 0, 10);
                return $d >= $startMonth && $d <= $endMonth;
            });

            $bookingMonthCount = $month->count();
            $bookingMonthVisitors = (int) $month->sum('people_count');
            $bookingMonthRevenue = (float) $month->sum('price');

            $topPackagesMonth = $month->groupBy(fn ($b) => $b->package?->title ?? 'Lainnya')
                ->map(fn ($g, $name) => ['name' => $name, 'count' => $g->count(), 'revenue' => (float) $g->sum('price')])
                ->sortByDesc('count')->take(5)->values()->all();

            $topPackagesAll = $all->groupBy(fn ($b) => $b->package?->title ?? 'Lainnya')
                ->map(fn ($g, $name) => ['name' => $name, 'count' => $g->count(), 'revenue' => (float) $g->sum('price')])
                ->sortByDesc('count')->take(5)->values()->all();

            $topBackgroundsMonth = $month->filter(fn ($b) => $b->background)
                ->groupBy(fn ($b) => $b->background->name)
                ->map(fn ($g, $name) => ['name' => $name, 'count' => $g->count()])
                ->sortByDesc('count')->take(8)->values()->all();

            $topBackgroundsAll = $all->filter(fn ($b) => $b->background)
                ->groupBy(fn ($b) => $b->background->name)
                ->map(fn ($g, $name) => ['name' => $name, 'count' => $g->count()])
                ->sortByDesc('count')->take(8)->values()->all();

            $roomStats = $all->groupBy(fn ($b) => Package::normalizeRoom($b->package?->room ?? null))
                ->map(fn ($g, $room) => ['room' => $room, 'count' => $g->count(), 'revenue' => (float) $g->sum('price')])
                ->sortByDesc('count')->values()->all();

            $peakHours = $all->map(fn ($b) => substr(str_replace('.', ':', trim((string) $b->time)), 0, 5))
                ->filter()
                ->countBy()
                ->sortDesc()
                ->take(5)
                ->map(fn ($cnt, $time) => ['time' => $time, 'count' => $cnt])
                ->values()
                ->all();
        }

        $pbActiveEvent = null;
        $pbTicketsCount = 0;
        $pbVisitors = 0;
        $pbPrints = 0;
        if (Schema::hasTable('events') && Schema::hasTable('ticketings')) {
            $ev = Event::where('is_active', true)->first();
            if ($ev) {
                $pbActiveEvent = $ev->nama_event . ' (' . optional($ev->tanggal_event)->format('d M Y') . ')';
                $tix = Ticketing::where('event_id', $ev->id)->get(['jumlah', 'cetak']);
                $pbTicketsCount = $tix->count();
                $pbVisitors = (int) $tix->sum('jumlah');
                $pbPrints = (int) $tix->sum('cetak');
            }
        }

        $assetCount = 0;
        $assetUnits = 0;
        $assetValue = 0.0;
        $assetDamaged = 0;
        if (Schema::hasTable('erp_assets')) {
            $assets = ErpAsset::all();
            $assetCount = $assets->count();
            $assetUnits = (int) $assets->sum('stock');
            $assetValue = (float) $assets->sum(fn ($a) => (float) ($a->purchase_price ?? 0) * (int) $a->stock);
            $assetDamaged = (int) $assets->whereIn('condition', ['repair', 'broken'])->count();
        }

        $lowStock = [];
        $invValue = 0.0;
        if (Schema::hasTable('erp_inventories')) {
            $invs = ErpInventory::all();
            $invValue = (float) $invs->sum(fn ($i) => (float) $i->unit_price * (int) $i->stock);
            $lowStock = $invs->filter(fn ($i) => (int) $i->stock <= (int) $i->min_stock)
                ->map(fn ($i) => "{$i->name} (stok {$i->stock}, min {$i->min_stock})")
                ->values()
                ->all();
        }

        $poPending = 0;
        $poApprovedMonth = 0.0;
        if (Schema::hasTable('erp_procurement_requests')) {
            $poPending = (int) ErpProcurementRequest::whereIn('status', ['Draft', 'Waiting Approval'])->count();
            $poApprovedMonth = (float) ErpProcurementRequest::whereIn('status', ['Approved', 'Received'])
                ->whereDate('created_at', '>=', $startMonth)
                ->whereDate('created_at', '<=', $endMonth)
                ->sum('total_cost');
        }

        $upcomingEvents = [];
        $erpEventRevMonth = 0.0;
        if (Schema::hasTable('erp_events')) {
            $erpEventRevMonth = (float) ErpEvent::where('status', '!=', 'cancelled')
                ->whereBetween('start_date', [$startMonth, $endMonth])
                ->sum('expected_revenue');
            $upcomingEvents = ErpEvent::where('status', '!=', 'cancelled')
                ->whereDate('end_date', '>=', $today)
                ->orderBy('start_date')
                ->limit(5)
                ->get()
                ->map(fn ($e) => "{$e->name} (" . optional($e->start_date)->format('d M Y') . ", lokasi: " . ($e->location ?: '-') . ")")
                ->all();
        }

        return [
            'month_label' => $now->locale('id')->translatedFormat('F Y'),
            'today' => $now->format('d M Y'),
            'booking_today' => $bookingToday,
            'booking_tomorrow' => $bookingTomorrow,
            'booking_month_count' => $bookingMonthCount,
            'booking_month_visitors' => $bookingMonthVisitors,
            'booking_month_revenue' => $bookingMonthRevenue,
            'booking_all_count' => $bookingAllCount,
            'booking_all_visitors' => $bookingAllVisitors,
            'booking_all_revenue' => $bookingAllRevenue,
            'consent_allowed' => $consentAllowed,
            'consent_denied' => $consentDenied,
            'voucher_used' => $voucherUsed,
            'top_packages_month' => $topPackagesMonth,
            'top_packages_all' => $topPackagesAll,
            'top_backgrounds_month' => $topBackgroundsMonth,
            'top_backgrounds_all' => $topBackgroundsAll,
            'room_stats' => $roomStats,
            'peak_hours' => $peakHours,
            'pb_active_event' => $pbActiveEvent,
            'pb_tickets_count' => $pbTicketsCount,
            'pb_visitors' => $pbVisitors,
            'pb_prints' => $pbPrints,
            'asset_count' => $assetCount,
            'asset_units' => $assetUnits,
            'asset_value' => $assetValue,
            'asset_damaged' => $assetDamaged,
            'inv_value' => $invValue,
            'low_stock' => $lowStock,
            'po_pending' => $poPending,
            'po_approved_month' => $poApprovedMonth,
            'erp_event_rev_month' => $erpEventRevMonth,
            'upcoming_events' => $upcomingEvents,
            'net_profit_month' => ($bookingMonthRevenue + $erpEventRevMonth) - $poApprovedMonth,
        ];
    }

    protected function tryLlmAnswer(string $question, array $snapshot): ?string
    {
        $geminiKey = env('GEMINI_API_KEY');
        if ($geminiKey) {
            try {
                $context = json_encode($snapshot, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
                $res = Http::timeout(10)->post(
                    "https://generativelanguage.googleapis.com/v1beta/models/gemini-2.0-flash:generateContent?key={$geminiKey}",
                    [
                        'contents' => [[
                            'parts' => [[
                                'text' => "Kamu adalah asisten internal Snap Fun Studio (Studio, Photobooth & ERP). Jawab singkat, jelas, akurat dalam Bahasa Indonesia berdasarkan data JSON berikut saja.\n\nDATA LIVE:\n{$context}\n\nPERTANYAAN:\n{$question}",
                            ]],
                        ]],
                    ]
                );
                if ($res->successful()) {
                    $text = $res->json('candidates.0.content.parts.0.text');
                    if (is_string($text) && trim($text) !== '') {
                        return trim($text);
                    }
                }
            } catch (\Throwable $e) {
                // fallback lokal
            }
        }
        return null;
    }

    protected function buildLocalAnswer(string $question, array $s): string
    {
        $q = mb_strtolower($question, 'UTF-8');
        $rp = fn ($v) => 'Rp ' . number_format((float) $v, 0, ',', '.');

        // 1. Background favorit / paling disukai
        if (str_contains($q, 'background') || str_contains($q, 'bg') || str_contains($q, 'tirai') || str_contains($q, 'favorit') || str_contains($q, 'disukai')) {
            $monthLines = empty($s['top_backgrounds_month'])
                ? 'Belum ada data bulan ini.'
                : collect($s['top_backgrounds_month'])->take(5)->map(fn ($b, $i) => ($i + 1) . ". **{$b['name']}** — {$b['count']} booking")->implode("\n");
            $allLines = empty($s['top_backgrounds_all'])
                ? 'Belum ada data.'
                : collect($s['top_backgrounds_all'])->take(5)->map(fn ($b, $i) => ($i + 1) . ". **{$b['name']}** — {$b['count']} booking")->implode("\n");

            return "Background Paling Disukai (**{$s['month_label']}**):\n{$monthLines}\n\nSepanjang Waktu:\n{$allLines}";
        }

        // 2. Ruangan (Lt 1 vs Lt 2)
        if (str_contains($q, 'ruang') || str_contains($q, 'lantai') || str_contains($q, 'lt 1') || str_contains($q, 'lt 2')) {
            $lines = empty($s['room_stats'])
                ? 'Belum ada data ruangan.'
                : collect($s['room_stats'])->map(fn ($r) => "• **{$r['room']}**: {$r['count']} booking ({$rp($r['revenue'])})")->implode("\n");
            return "Statistik Ruangan Studio:\n{$lines}";
        }

        // 3. Jam ramai / peak hour
        if (str_contains($q, 'jam') || str_contains($q, 'ramai') || str_contains($q, 'sibuk') || str_contains($q, 'waktu')) {
            $lines = empty($s['peak_hours'])
                ? 'Belum ada data jam booking.'
                : collect($s['peak_hours'])->map(fn ($h, $i) => ($i + 1) . ". Jam **{$h['time']}** — {$h['count']} booking")->implode("\n");
            return "Jam Booking Paling Ramai:\n{$lines}";
        }

        // 4. Izin konten
        if (str_contains($q, 'izin') || str_contains($q, 'konten') || str_contains($q, 'upload')) {
            return "Status Izin Konten Customer:\n• **Diizinkan:** {$s['consent_allowed']} booking\n• **Tidak Diizinkan:** {$s['consent_denied']} booking";
        }

        // 5. Voucher
        if (str_contains($q, 'voucher') || str_contains($q, 'promo') || str_contains($q, 'diskon')) {
            return "Total booking yang menggunakan kode voucher: **{$s['voucher_used']}** dari **{$s['booking_all_count']}** booking aktif.";
        }

        // 6. Keuangan / pendapatan / omzet / laba
        if (str_contains($q, 'pendapatan') || str_contains($q, 'omzet') || str_contains($q, 'laba') || str_contains($q, 'keuangan') || str_contains($q, 'uang') || str_contains($q, 'untung')) {
            return "Ringkasan Keuangan (**{$s['month_label']}**):\n"
                . "• Pendapatan Booking Studio: **{$rp($s['booking_month_revenue'])}** ({$s['booking_month_count']} booking, {$s['booking_month_visitors']} orang)\n"
                . "• Estimasi Event ERP: **{$rp($s['erp_event_rev_month'])}**\n"
                . "• Pengeluaran Procurement (PO): **{$rp($s['po_approved_month'])}**\n"
                . "• Estimasi Laba Bersih: **{$rp($s['net_profit_month'])}**\n"
                . "• Total Pendapatan Studio Sepanjang Waktu: **{$rp($s['booking_all_revenue'])}** ({$s['booking_all_count']} booking)";
        }

        // 7. Stok / inventori
        if (str_contains($q, 'stok') || str_contains($q, 'inventori') || str_contains($q, 'habis') || str_contains($q, 'menipis')) {
            if (empty($s['low_stock'])) {
                return "Semua stok inventori saat ini **aman**. Total nilai stok: **{$rp($s['inv_value'])}**.";
            }
            return "Terdapat **" . count($s['low_stock']) . " item stok menipis**:\n• " . implode("\n• ", $s['low_stock'])
                . "\n\nTotal nilai stok: **{$rp($s['inv_value'])}**.";
        }

        // 8. Aset / peralatan
        if (str_contains($q, 'aset') || str_contains($q, 'peralatan') || str_contains($q, 'kamera') || str_contains($q, 'rusak')) {
            return "Ringkasan Aset & Peralatan:\n"
                . "• Total jenis aset: **{$s['asset_count']}** ({$s['asset_units']} unit)\n"
                . "• Perlu perbaikan/rusak: **{$s['asset_damaged']}**\n"
                . "• Total nilai aset: **{$rp($s['asset_value'])}**";
        }

        // 9. Procurement / PO
        if (str_contains($q, 'po') || str_contains($q, 'procurement') || str_contains($q, 'pengadaan') || str_contains($q, 'belanja')) {
            return "Ringkasan Procurement (PO):\n"
                . "• PO Draft / Menunggu Approval: **{$s['po_pending']}**\n"
                . "• Total PO disetujui/diterima bulan {$s['month_label']}: **{$rp($s['po_approved_month'])}**";
        }

        // 10. Event / photobooth
        if (str_contains($q, 'event') || str_contains($q, 'jadwal') || str_contains($q, 'photobooth') || str_contains($q, 'cetak') || str_contains($q, 'registrasi')) {
            $pbLine = $s['pb_active_event']
                ? "Event Photobooth aktif: **{$s['pb_active_event']}**\n• {$s['pb_tickets_count']} antrean | {$s['pb_visitors']} pengunjung | {$s['pb_prints']} cetak"
                : "Saat ini belum ada event photobooth yang diaktifkan.";
            $evLines = empty($s['upcoming_events'])
                ? "Belum ada Jadwal Event mendatang."
                : "Jadwal Event terdekat:\n• " . implode("\n• ", $s['upcoming_events']);
            return "{$pbLine}\n\n{$evLines}";
        }

        // 11. Booking / paket / pengunjung / hari ini / besok
        if (str_contains($q, 'booking') || str_contains($q, 'paket') || str_contains($q, 'hari ini') || str_contains($q, 'besok') || str_contains($q, 'pengunjung') || str_contains($q, 'orang') || str_contains($q, 'laris') || str_contains($q, 'populer')) {
            $pkgLines = empty($s['top_packages_month'])
                ? 'Belum ada data paket bulan ini.'
                : collect($s['top_packages_month'])->map(fn ($p, $i) => ($i + 1) . ". **{$p['name']}** — {$p['count']} booking ({$rp($p['revenue'])})")->implode("\n");
            return "Ringkasan Booking ({$s['today']}):\n"
                . "• Hari ini: **{$s['booking_today']}** booking | Besok: **{$s['booking_tomorrow']}** booking\n"
                . "• Bulan {$s['month_label']}: **{$s['booking_month_count']}** booking | **{$s['booking_month_visitors']}** orang | **{$rp($s['booking_month_revenue'])}**\n\n"
                . "Paket terpopuler bulan ini:\n{$pkgLines}";
        }

        // Default summary with top background & top package included!
        $topBg = $s['top_backgrounds_month'][0]['name'] ?? ($s['top_backgrounds_all'][0]['name'] ?? '-');
        $topPkg = $s['top_packages_month'][0]['name'] ?? ($s['top_packages_all'][0]['name'] ?? '-');
        $topHour = $s['peak_hours'][0]['time'] ?? '-';

        return "Ringkasan Data Live (**{$s['month_label']}**):\n"
            . "• Booking: **{$s['booking_today']}** hari ini | **{$s['booking_month_count']}** bulan ini (**{$rp($s['booking_month_revenue'])}**)\n"
            . "• Pengunjung bulan ini: **{$s['booking_month_visitors']}** orang\n"
            . "• Paket terlaris: **{$topPkg}**\n"
            . "• Background favorit: **{$topBg}**\n"
            . "• Jam paling ramai: **{$topHour}**\n"
            . "• Estimasi Laba Bersih: **{$rp($s['net_profit_month'])}**\n"
            . "• Event ERP mendatang: **" . count($s['upcoming_events']) . "** | PO pending: **{$s['po_pending']}**\n"
            . "• Aset: **{$s['asset_count']}** jenis | Stok menipis: **" . count($s['low_stock']) . "** item";
    }
}
