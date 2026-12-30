<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use League\Csv\Writer;

class BookingExportController extends Controller
{
    private function safeCsvCell($value): string
    {
        $str = (string) ($value ?? '');
        if ($str !== '' && in_array($str[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'" . $str;
        }
        return $str;
    }

    public function exportCsv()
    {
        $csv = Writer::createFromFileObject(new \SplTempFileObject());

        // Header
        $csv->insertOne([
            'Nama', 'WhatsApp', 'Jumlah Orang', 'Tanggal', 'Waktu',
            'Paket', 'Kode Voucher', 'Background', 'Email', 'Status','Total Harga Booking',
            'Tambahan Keychain' ,'Tambahan Harga','Total Harga'
        ]);

        // Data
        $bookings = Booking::with(['package', 'voucher', 'background'])->get();

        foreach ($bookings as $booking) {
            $totalPrice = $booking->price + $booking->price_notes;
            $csv->insertOne([
                $this->safeCsvCell($booking->name),
                $this->safeCsvCell($booking->whatsapp),
                $booking->people_count,
                $booking->date,
                $booking->time,
                $this->safeCsvCell($booking->package?->title ?? '-'),
                $this->safeCsvCell($booking->voucher?->code_voucher ?? '-'),
                $this->safeCsvCell($booking->background?->name ?? '-'),
                $this->safeCsvCell($booking->email),
                ucfirst($booking->status),
                'Rp' . number_format($booking->price, 0, ',', '.'),
                $this->safeCsvCell($booking->keychain_notes ?? '-'),
                'Rp' . number_format($booking->price_notes, 0, ',', '.'),
                'Rp' . number_format($totalPrice, 0, ',', '.'),
            ]);
        }

        return response((string) $csv, 200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="bookings.csv"',
        ]);
    }
}
