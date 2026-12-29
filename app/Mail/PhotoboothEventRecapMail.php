<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class PhotoboothEventRecapMail extends Mailable
{
    use Queueable, SerializesModels;

    public array $summary;
    public string $csvPath;
    public string $csvFileName;

    public function __construct(array $summary, string $csvPath, string $csvFileName)
    {
        $this->summary = $summary;
        $this->csvPath = $csvPath;
        $this->csvFileName = $csvFileName;
    }

    public function build()
    {
        $eventName = $this->summary['nama_event'] ?? 'Event';
        $eventDate = $this->summary['tanggal_event'] ?? '-';

        return $this->subject("Rekap & Laba Bersih Photobooth - {$eventName} ({$eventDate})")
            ->view('emails.photobooth_event_recap')
            ->attach($this->csvPath, [
                'as' => $this->csvFileName,
                'mime' => 'text/csv; charset=UTF-8',
            ]);
    }
}
