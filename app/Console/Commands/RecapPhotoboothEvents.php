<?php

namespace App\Console\Commands;

use App\Http\Controllers\PanitiaDashboardController;
use App\Mail\PhotoboothEventRecapMail;
use App\Models\Event;
use App\Models\Ticketing;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class RecapPhotoboothEvents extends Command
{
    protected $signature = 'photobooth:recap-events
        {--event= : ID event spesifik yang ingin direkap}
        {--email=aditseptian189@gmail.com : Email tujuan rekap}
        {--dry-run : Buat laporan tanpa mengirim email dan tanpa menghapus data}';

    protected $description = 'Rekap otomatis registrasi photobooth + laporan laba bersih ke CSV, kirim ke email jam 02:00 setelah event, lalu hapus list CSV & data tiket';

    public function handle(): int
    {
        PanitiaDashboardController::ensureColumnsExist();

        $recipient = trim((string) ($this->option('email') ?: 'aditseptian189@gmail.com'));
        $dryRun = (bool) $this->option('dry-run');
        $eventIdOpt = $this->option('event');

        $todayJakarta = Carbon::now('Asia/Jakarta')->toDateString();

        $query = Event::with('ticketings');
        if (!empty($eventIdOpt)) {
            $query->where('id', (int) $eventIdOpt);
        } else {
            // Rekap otomatis semua event yang tanggal event-nya sudah lewat (< hari ini)
            $query->whereDate('tanggal_event', '<', $todayJakarta);
        }

        $events = $query->orderBy('tanggal_event', 'asc')->get();

        if ($events->isEmpty()) {
            $this->info('Tidak ada event selesai yang perlu direkap.');
            $this->cleanupOldTempCsv();
            return self::SUCCESS;
        }

        $tempDir = 'temp-recaps';
        Storage::disk('local')->makeDirectory($tempDir);

        foreach ($events as $event) {
            $tickets = $event->ticketings;
            if ($tickets->isEmpty()) {
                $this->info("Lewati event '{$event->nama_event}' (tidak ada data registrasi tersisa).");
                continue;
            }

            $totalTransaksi = $tickets->count();
            $totalOrang = (int) $tickets->sum('jumlah');
            $totalCetak = (int) $tickets->sum('cetak');
            $totalAdditional = (int) $tickets->sum('additional');
            $countTunai = $tickets->filter(fn ($t) => strtolower((string) ($t->transaction_type ?? '')) === 'tunai')->count();
            $countQris = $tickets->filter(fn ($t) => strtolower((string) ($t->transaction_type ?? '')) === 'qris')->count();

            $stripPrice = (float) ($event->strip_price ?? 0);
            $additionalPrice = ($event->is_additional_active ?? false) ? (float) ($event->additional_price ?? 0) : 0;
            $pendapatanStrip = $stripPrice * $totalCetak;
            $pendapatanAdd = $additionalPrice * $totalAdditional;
            $totalPendapatan = $pendapatanStrip + $pendapatanAdd;

            $modalPerCetak = (float) ($event->modal_per_cetak ?? 0);
            $totalModalCetak = $modalPerCetak * $totalCetak;

            $rawPengeluaran = $event->pengeluaran_items ?? [];
            if (is_string($rawPengeluaran)) {
                $rawPengeluaran = json_decode($rawPengeluaran, true) ?: [];
            }
            $pengeluaranItems = is_array($rawPengeluaran) ? $rawPengeluaran : [];
            $totalPengeluaran = (float) collect($pengeluaranItems)->sum(fn ($item) => (float) ($item['nominal'] ?? 0));

            $sharePercent = (float) ($event->revenue_share_percent ?? 0);
            $bagiHasilPanitia = $sharePercent > 0 ? round($totalPendapatan * ($sharePercent / 100)) : 0;

            $labaBersih = $totalPendapatan - $bagiHasilPanitia - $totalModalCetak - $totalPengeluaran;
            $eventDateStr = $event->tanggal_event
                ? Carbon::parse($event->tanggal_event)->format('Y-m-d')
                : $todayJakarta;
            $eventDateHuman = $event->tanggal_event
                ? Carbon::parse($event->tanggal_event)->translatedFormat('d F Y')
                : $todayJakarta;

            $summary = [
                'event_id' => $event->id,
                'nama_event' => $event->nama_event,
                'tanggal_event' => $eventDateHuman,
                'total_transaksi' => $totalTransaksi,
                'total_orang' => $totalOrang,
                'total_cetak' => $totalCetak,
                'total_additional' => $totalAdditional,
                'count_tunai' => $countTunai,
                'count_qris' => $countQris,
                'strip_price' => $stripPrice,
                'additional_price' => $additionalPrice,
                'pendapatan_strip' => $pendapatanStrip,
                'pendapatan_add' => $pendapatanAdd,
                'total_pendapatan' => $totalPendapatan,
                'modal_per_cetak' => $modalPerCetak,
                'total_modal_cetak' => $totalModalCetak,
                'pengeluaran_items' => $pengeluaranItems,
                'total_pengeluaran' => $totalPengeluaran,
                'share_percent' => $sharePercent,
                'bagi_hasil_panitia' => $bagiHasilPanitia,
                'laba_bersih' => $labaBersih,
            ];

            $csvFileName = 'Rekap-' . Str::slug($event->nama_event) . '-' . $eventDateStr . '.csv';
            $relativePath = $tempDir . '/' . $csvFileName;
            $fullPath = Storage::disk('local')->path($relativePath);

            $this->writeCsv($fullPath, $summary, $tickets);

            if ($dryRun) {
                $this->info("[DRY-RUN] CSV dibuat di {$relativePath} untuk {$recipient} (Laba Bersih: Rp " . number_format($labaBersih, 0, ',', '.') . ').');
                continue;
            }

            try {
                Mail::to($recipient)->send(new PhotoboothEventRecapMail($summary, $fullPath, $csvFileName));

                // Hapus file CSV sementara setelah email berhasil terkirim
                if (Storage::disk('local')->exists($relativePath)) {
                    Storage::disk('local')->delete($relativePath);
                }

                // Hapus list registrasi (ticketings) event tersebut setelah rekap berhasil dikirim
                Ticketing::where('event_id', $event->id)->delete();

                // Nonaktifkan event yang sudah selesai
                $event->is_active = false;
                $event->save();

                $this->info("Rekap '{$event->nama_event}' terkirim ke {$recipient}, CSV sementara & list registrasi dibersihkan.");
            } catch (\Throwable $e) {
                Log::error("Gagal kirim rekap event {$event->id}: " . $e->getMessage());
                $this->error("Gagal kirim email untuk event '{$event->nama_event}': " . $e->getMessage());
                // Sengaja TIDAK menghapus data registrasi agar tidak ada data yang hilang jika SMTP bermasalah
            }
        }

        if (!$dryRun) {
            $this->cleanupOldTempCsv();
        }

        return self::SUCCESS;
    }

    protected function writeCsv(string $fullPath, array $summary, $tickets): void
    {
        $handle = fopen($fullPath, 'w');
        fprintf($handle, chr(0xEF) . chr(0xBB) . chr(0xBF)); // UTF-8 BOM untuk Excel

        // Bagian 1: Ringkasan Event & Laporan Laba Bersih
        fputcsv($handle, ['LAPORAN REKAP & LABA BERSIH PHOTOBOOTH']);
        fputcsv($handle, ['Nama Event', $summary['nama_event']]);
        fputcsv($handle, ['Tanggal Event', $summary['tanggal_event']]);
        fputcsv($handle, ['Total Registrasi (Grup)', $summary['total_transaksi']]);
        fputcsv($handle, ['Total Pengunjung (Orang)', $summary['total_orang']]);
        fputcsv($handle, ['Total Cetak (Strip)', $summary['total_cetak']]);
        fputcsv($handle, ['Total Additional', $summary['total_additional']]);
        fputcsv($handle, ['Transaksi Tunai', $summary['count_tunai']]);
        fputcsv($handle, ['Transaksi QRIS', $summary['count_qris']]);
        fputcsv($handle, []);
        fputcsv($handle, ['RINCIAN KEUANGAN']);
        fputcsv($handle, ['Harga per Cetak (Strip)', $summary['strip_price']]);
        fputcsv($handle, ['Pendapatan Cetak', $summary['pendapatan_strip']]);
        fputcsv($handle, ['Harga Additional', $summary['additional_price']]);
        fputcsv($handle, ['Pendapatan Additional', $summary['pendapatan_add']]);
        fputcsv($handle, ['Total Pendapatan (Omzet)', $summary['total_pendapatan']]);
        fputcsv($handle, ['Modal per Cetak (HPP)', $summary['modal_per_cetak']]);
        fputcsv($handle, ['Total Modal Cetak', $summary['total_modal_cetak']]);
        fputcsv($handle, ['Total Pengeluaran Event', $summary['total_pengeluaran']]);
        fputcsv($handle, ['Bagi Hasil Panitia (%)', $summary['share_percent']]);
        fputcsv($handle, ['Nominal Bagi Hasil Panitia', $summary['bagi_hasil_panitia']]);
        fputcsv($handle, ['LABA BERSIH', $summary['laba_bersih']]);

        if (!empty($summary['pengeluaran_items'])) {
            fputcsv($handle, []);
            fputcsv($handle, ['RINCIAN PENGELUARAN EVENT', 'Nominal (Rp)']);
            foreach ($summary['pengeluaran_items'] as $item) {
                fputcsv($handle, [
                    $item['keterangan'] ?? 'Pengeluaran',
                    (float) ($item['nominal'] ?? 0),
                ]);
            }
        }

        // Bagian 2: Detail List Registrasi
        fputcsv($handle, []);
        fputcsv($handle, ['DETAIL LIST REGISTRASI']);
        fputcsv($handle, [
            'No. Antrean',
            'Nama',
            'Email',
            'No. HP',
            'Jumlah Orang',
            'Jumlah Cetak',
            'Jumlah Additional',
            'Background',
            'Pembayaran',
            'Pendapatan',
            'Status',
            'Foto',
            'Print',
            'Waktu Daftar',
        ]);

        foreach ($tickets as $ticket) {
            $pendapatan = ($summary['strip_price'] * (int) $ticket->cetak)
                + ($summary['additional_price'] * (int) ($ticket->additional ?? 0));

            fputcsv($handle, [
                $ticket->queue_number ?? '#' . $ticket->id,
                $ticket->nama,
                $ticket->email,
                $ticket->telpon,
                (int) $ticket->jumlah,
                (int) $ticket->cetak,
                (int) ($ticket->additional ?? 0),
                $ticket->bg_choice ? ('BG ' . $ticket->bg_choice) : '-',
                strtoupper((string) ($ticket->transaction_type ?? '-')),
                $pendapatan,
                $ticket->status ?? 'menunggu',
                $ticket->is_foto ? 'Ya' : 'Tidak',
                $ticket->is_print ? 'Ya' : 'Tidak',
                $ticket->created_at ? $ticket->created_at->format('Y-m-d H:i:s') : '-',
            ]);
        }

        fclose($handle);
    }

    protected function cleanupOldTempCsv(): void
    {
        try {
            $files = Storage::disk('local')->files('temp-recaps');
            foreach ($files as $file) {
                if (str_ends_with(strtolower($file), '.csv')) {
                    Storage::disk('local')->delete($file);
                }
            }
        } catch (\Throwable $e) {
            Log::warning('Gagal membersihkan file CSV sementara: ' . $e->getMessage());
        }
    }
}
