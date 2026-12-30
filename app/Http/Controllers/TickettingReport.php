<?php

namespace App\Http\Controllers;

use App\Models\Ticketing;
use Illuminate\Http\Request;
use League\Csv\Writer;

class TickettingReport extends Controller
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

        $csv->insertOne(['Nama', 'email' ,'Jumlah Orang', 'Jumlah Cetak' ,'No Handphone', 'Jenis Pembayaran']);

        $reports = Ticketing::all();
        foreach ($reports as $report) {

            $csv->insertOne([
                $this->safeCsvCell($report->nama),
                $this->safeCsvCell($report->email),
                $report->jumlah,
                $report->cetak,
                $this->safeCsvCell($report->telpon),
                $this->safeCsvCell($report->transaction_type),
            ]);
        }

        return response((string) $csv, 200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="ticketing_report.csv"',
        ]);
    }
}
