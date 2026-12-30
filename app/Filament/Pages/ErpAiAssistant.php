<?php

namespace App\Filament\Pages;

use App\Models\Booking;
use App\Models\ErpAsset;
use App\Models\ErpEvent;
use App\Models\ErpInventory;
use App\Models\ErpProcurementRequest;
use App\Models\Event;
use App\Models\Ticketing;
use Carbon\Carbon;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;

class ErpAiAssistant extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-sparkles';
    protected static ?string $navigationLabel = 'Asisten AI';
    protected static ?string $title = 'Asisten AI — Snap Fun ERP & Studio';
    protected static ?string $navigationGroup = 'Keuangan';
    protected static ?int $navigationSort = 0;
    protected static string $view = 'filament.pages.erp-ai-assistant';

    public string $question = '';
    public array $messages = [];

    public static function canAccess(): bool
    {
        return auth()->user()?->hasRole('super_admin') ?? false;
    }

    public function mount(): void
    {
        $this->messages = [
            [
                'role' => 'assistant',
                'text' => "Halo! Saya Asisten AI Snap Fun Studio. Tanyakan apa saja tentang **pendapatan**, **booking studio**, **event & registrasi photobooth**, **aset**, **stok menipis**, atau **procurement (PO)** — saya jawab berdasarkan data real-time dari database.",
                'time' => Carbon::now('Asia/Jakarta')->format('H:i'),
            ],
        ];
    }

    public function askQuick(string $prompt): void
    {
        $this->question = $prompt;
        $this->send();
    }

    public function clearChat(): void
    {
        $this->mount();
    }

    public function send(): void
    {
        $q = trim($this->question);
        if ($q === '') {
            return;
        }

        $this->messages[] = [
            'role' => 'user',
            'text' => $q,
            'time' => Carbon::now('Asia/Jakarta')->format('H:i'),
        ];

        $this->question = '';
        $snapshot = $this->buildLiveSnapshot();
        $answer = $this->tryLlmAnswer($q, $snapshot) ?? $this->buildLocalAnswer($q, $snapshot);

        $this->messages[] = [
            'role' => 'assistant',
            'text' => $answer,
            'time' => Carbon::now('Asia/Jakarta')->format('H:i'),
        ];
    }

    protected function buildLiveSnapshot(): array
    {
        $now = Carbon::now('Asia/Jakarta');
        $startMonth = $now->copy()->startOfMonth()->toDateString();
        $endMonth = $now->copy()->endOfMonth()->toDateString();
        $today = $now->toDateString();

        $bookingToday = 0;
        $bookingMonthCount = 0;
        $bookingMonthRevenue = 0;
        $topPackages = [];

        if (Schema::hasTable('bookings')) {
            $bookingToday = (int) Booking::whereDate('date', $today)
                ->where(fn ($q) => $q->whereNull('status')->orWhere('status', '!=', 'canceled'))
                ->count();

            $bMonth = Booking::with('package:id,title')
                ->whereBetween('date', [$startMonth, $endMonth])
                ->where(fn ($q) => $q->whereNull('status')->orWhere('status', '!=', 'canceled'))
                ->get(['id', 'package_id', 'price', 'people_count']);

            $bookingMonthCount = $bMonth->count();
            $bookingMonthRevenue = (float) $bMonth->sum('price');
            $topPackages = $bMonth->groupBy(fn ($b) => $b->package?->title ?? 'Lainnya')
                ->map(fn ($g, $name) => ['name' => $name, 'count' => $g->count(), 'revenue' => (float) $g->sum('price')])
                ->sortByDesc('count')
                ->take(5)
                ->values()
                ->all();
        }

        $pbActiveEvent = null;
        $pbTicketsCount = 0;
        if (Schema::hasTable('events') && Schema::hasTable('ticketings')) {
            $ev = Event::where('is_active', true)->first();
            if ($ev) {
                $pbActiveEvent = $ev->nama_event . ' (' . optional($ev->tanggal_event)->format('d M Y') . ')';
                $pbTicketsCount = (int) Ticketing::where('event_id', $ev->id)->count();
            }
        }

        $assetCount = 0;
        $assetUnits = 0;
        $assetValue = 0;
        $assetDamaged = 0;
        if (Schema::hasTable('erp_assets')) {
            $assets = ErpAsset::all();
            $assetCount = $assets->count();
            $assetUnits = (int) $assets->sum('stock');
            $assetValue = (float) $assets->sum(fn ($a) => (float) ($a->purchase_price ?? 0) * (int) $a->stock);
            $assetDamaged = (int) $assets->whereIn('condition', ['repair', 'broken'])->count();
        }

        $lowStock = [];
        $invValue = 0;
        if (Schema::hasTable('erp_inventories')) {
            $invs = ErpInventory::all();
            $invValue = (float) $invs->sum(fn ($i) => (float) $i->unit_price * (int) $i->stock);
            $lowStock = $invs->filter(fn ($i) => (int) $i->stock <= (int) $i->min_stock)
                ->map(fn ($i) => "{$i->name} (stok {$i->stock}, min {$i->min_stock})")
                ->values()
                ->all();
        }

        $poPending = 0;
        $poApprovedMonth = 0;
        if (Schema::hasTable('erp_procurement_requests')) {
            $poPending = (int) ErpProcurementRequest::whereIn('status', ['Draft', 'Waiting Approval'])->count();
            $poApprovedMonth = (float) ErpProcurementRequest::whereIn('status', ['Approved', 'Received'])
                ->whereDate('created_at', '>=', $startMonth)
                ->whereDate('created_at', '<=', $endMonth)
                ->sum('total_cost');
        }

        $upcomingEvents = [];
        $erpEventRevMonth = 0;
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
            'booking_month_count' => $bookingMonthCount,
            'booking_month_revenue' => $bookingMonthRevenue,
            'top_packages' => $topPackages,
            'pb_active_event' => $pbActiveEvent,
            'pb_tickets_count' => $pbTicketsCount,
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
                                'text' => "Kamu adalah asisten internal ERP & Studio Snap Fun Studio. Jawab ringkas, jelas, dalam Bahasa Indonesia hanya berdasarkan data JSON berikut (jangan mengarang angka).\n\nDATA LIVE:\n{$context}\n\nPERTANYAAN:\n{$question}",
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
                // fallback ke local engine
            }
        }

        return null;
    }

    protected function buildLocalAnswer(string $question, array $s): string
    {
        $q = mb_strtolower($question, 'UTF-8');
        $rp = fn ($v) => 'Rp ' . number_format((float) $v, 0, ',', '.');

        if (str_contains($q, 'pendapatan') || str_contains($q, 'omzet') || str_contains($q, 'laba') || str_contains($q, 'keuangan') || str_contains($q, 'uang')) {
            return "Ringkasan Keuangan Bulan **{$s['month_label']}**:\n"
                . "• Pendapatan Booking Studio: **{$rp($s['booking_month_revenue'])}** ({$s['booking_month_count']} booking)\n"
                . "• Estimasi Pendapatan Event ERP: **{$rp($s['erp_event_rev_month'])}**\n"
                . "• Pengeluaran Procurement (PO Approved/Received): **{$rp($s['po_approved_month'])}**\n"
                . "• Estimasi Laba Bersih: **{$rp($s['net_profit_month'])}**";
        }

        if (str_contains($q, 'stok') || str_contains($q, 'inventori') || str_contains($q, 'habis') || str_contains($q, 'menipis')) {
            if (empty($s['low_stock'])) {
                return "Semua stok inventori saat ini **aman** di atas batas minimum. Total nilai stok inventori: **{$rp($s['inv_value'])}**.";
            }
            return "Terdapat **" . count($s['low_stock']) . " item stok menipis**:\n• " . implode("\n• ", $s['low_stock'])
                . "\n\nTotal nilai stok saat ini: **{$rp($s['inv_value'])}**.";
        }

        if (str_contains($q, 'aset') || str_contains($q, 'peralatan') || str_contains($q, 'kamera') || str_contains($q, 'rusak')) {
            return "Ringkasan Aset & Peralatan:\n"
                . "• Total jenis aset: **{$s['asset_count']}** ({$s['asset_units']} unit)\n"
                . "• Aset perlu perbaikan/rusak: **{$s['asset_damaged']}**\n"
                . "• Total nilai aset: **{$rp($s['asset_value'])}**";
        }

        if (str_contains($q, 'po') || str_contains($q, 'procurement') || str_contains($q, 'pengadaan') || str_contains($q, 'belanja')) {
            return "Ringkasan Procurement (PO):\n"
                . "• PO Draft / Menunggu Approval: **{$s['po_pending']}**\n"
                . "• Total PO disetujui/diterima bulan {$s['month_label']}: **{$rp($s['po_approved_month'])}**";
        }

        if (str_contains($q, 'event') || str_contains($q, 'jadwal') || str_contains($q, 'photobooth')) {
            $pbLine = $s['pb_active_event']
                ? "Event Photobooth aktif: **{$s['pb_active_event']}** ({$s['pb_tickets_count']} registrasi)."
                : "Saat ini belum ada event photobooth yang diaktifkan.";
            $evLines = empty($s['upcoming_events'])
                ? "Belum ada Jadwal Event ERP mendatang."
                : "Jadwal Event ERP terdekat:\n• " . implode("\n• ", $s['upcoming_events']);
            return "{$pbLine}\n\n{$evLines}";
        }

        if (str_contains($q, 'booking') || str_contains($q, 'paket') || str_contains($q, 'hari ini')) {
            $pkgLines = empty($s['top_packages'])
                ? 'Belum ada data paket bulan ini.'
                : collect($s['top_packages'])->map(fn ($p) => "• {$p['name']}: {$p['count']} booking ({$rp($p['revenue'])})")->implode("\n");
            return "Ringkasan Booking ({$s['today']} & {$s['month_label']}):\n"
                . "• Booking hari ini: **{$s['booking_today']}**\n"
                . "• Total booking bulan ini: **{$s['booking_month_count']}** ({$rp($s['booking_month_revenue'])})\n\n"
                . "Paket terpopuler:\n{$pkgLines}";
        }

        return "Ringkasan Lengkap Data Live (**{$s['month_label']}**):\n"
            . "• Booking hari ini: **{$s['booking_today']}** | Bulan ini: **{$s['booking_month_count']}** (**{$rp($s['booking_month_revenue'])}**)\n"
            . "• Event ERP mendatang: **" . count($s['upcoming_events']) . "** (est. **{$rp($s['erp_event_rev_month'])}**)\n"
            . "• Procurement (PO) bulan ini: **{$rp($s['po_approved_month'])}** ({$s['po_pending']} pending)\n"
            . "• Estimasi Laba Bersih: **{$rp($s['net_profit_month'])}**\n"
            . "• Aset: **{$s['asset_count']}** jenis ({$s['asset_units']} unit, {$s['asset_damaged']} rusak/repair)\n"
            . "• Stok menipis: **" . count($s['low_stock']) . "** item\n\n"
            . "_Tip: Coba tanya spesifik seperti \"pendapatan bulan ini\", \"stok menipis\", \"booking hari ini\", \"total PO\", atau \"jadwal event\"._";
    }
}
