<?php

namespace App\Mail;

use App\Models\Booking;
use App\Models\Package;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class NewBookingNotificationMail extends Mailable
{
    use Queueable, SerializesModels;

    public Booking $booking;
    public bool $isTest;

    public function __construct(Booking $booking, bool $isTest = false)
    {
        $this->booking = $booking;
        $this->isTest = $isTest;
    }

    public function build()
    {
        $prefix = $this->isTest ? '[TEST] ' : '';
        $date = $this->booking->date
            ? \Carbon\Carbon::parse($this->booking->date)->translatedFormat('d M Y')
            : '-';
        $time = substr((string) ($this->booking->time ?? ''), 0, 5);
        $room = Package::normalizeRoom($this->booking->package?->room ?? null);

        return $this->subject("{$prefix}Booking Baru: {$this->booking->name} ({$date} {$time} • {$room})")
            ->view('emails.new_booking_notification');
    }
}
