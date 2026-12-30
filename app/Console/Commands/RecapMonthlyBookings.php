<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Booking;
use Carbon\Carbon;
use Illuminate\Support\Facades\Storage;
use SimpleXMLElement;

class RecapMonthlyBookings extends Command
{
    protected $signature = 'booking:recap-monthly';
    protected $description = 'Otomatis arsipkan booking bulan lalu ke XML & bersihkan dari Dashboard/List Booking (tetap tersimpan di E-Statement Booking)';

    public function handle()
    {
        Booking::ensureArchiveColumn();

        // Tentukan batas waktu: Awal bulan ini (Tanggal 1, jam 00:00:00 WIB)
        $now = Carbon::now('Asia/Jakarta');
        $startOfCurrentMonth = $now->copy()->startOfMonth()->toDateString();

        // Ambil semua booking yang tanggal sesinya sebelum awal bulan ini & belum diarsipkan dari dashboard
        $oldBookings = Booking::with(['package', 'background', 'voucher'])
            ->where('date', '<', $startOfCurrentMonth)
            ->when(
                \Illuminate\Support\Facades\Schema::hasColumn('bookings', 'dashboard_archived_at'),
                fn ($q) => $q->whereNull('dashboard_archived_at')
            )
            ->get();

        if ($oldBookings->isEmpty()) {
            $this->info("Tidak ada data booking bulan lalu yang perlu direkap/dibersihkan dari dashboard.");
            return self::SUCCESS;
        }

        // Kelompokkan data berdasarkan Tahun dan Bulan tanggal sesi booking
        $groupedBookings = $oldBookings->groupBy(function ($item) {
            return Carbon::parse($item->date)->format('Y_m');
        });

        foreach ($groupedBookings as $yearMonth => $bookings) {
            list($year, $month) = explode('_', $yearMonth);

            $xml = new SimpleXMLElement('<?xml version="1.0" encoding="UTF-8"?><Bookings/>');

            foreach ($bookings as $booking) {
                $item = $xml->addChild('Booking');
                $item->addChild('ID', $booking->id);
                foreach ([
                    'CustomerName' => $booking->name,
                    'WhatsApp' => $booking->whatsapp,
                    'Email' => $booking->email,
                    'BookingDate' => $booking->date,
                    'Time' => $booking->time,
                    'Package' => $booking->package?->title,
                    'Background' => $booking->background?->name,
                    'PeopleCount' => $booking->people_count,
                    'Voucher' => $booking->voucher?->code_voucher,
                    'Price' => $booking->price,
                    'Status' => $booking->status,
                    'CreatedAt' => optional($booking->created_at)->format('Y-m-d H:i:s'),
                ] as $tag => $value) {
                    $cleanValue = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', (string) $value);
                    $item->addChild($tag, htmlspecialchars($cleanValue, ENT_XML1 | ENT_QUOTES, 'UTF-8'));
                }
            }

            $fileName = "rekap_booking_{$year}_{$month}.xml";
            Storage::disk('local')->put("recaps/{$fileName}", $xml->asXML());

            // Arsipkan dari Dashboard & List Booking (data TETAP ada di E-Statement Booking!)
            $ids = $bookings->pluck('id')->all();
            if (\Illuminate\Support\Facades\Schema::hasColumn('bookings', 'dashboard_archived_at')) {
                Booking::whereIn('id', $ids)->update(['dashboard_archived_at' => $now]);
            }

            $this->info("Rekap XML dibuat ({$fileName}) & " . count($ids) . " booking dipindahkan ke E-Statement (bersih dari Dashboard/List Booking).");
        }

        $this->info("Arsip & pembersihan bulanan selesai.");
        return self::SUCCESS;
    }
}