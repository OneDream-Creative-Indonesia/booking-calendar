<?php

namespace App\Mail;

use App\Models\ErpEvent;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ErpEventAssignedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public ErpEvent $event,
        public string $assigneeName = 'Tim'
    ) {}

    public function envelope(): Envelope
    {
        $dateStr = $this->event->start_date ? $this->event->start_date->format('d M Y') : '-';
        return new Envelope(
            subject: "Penugasan Event: {$this->event->name} ({$dateStr})",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.erp_event_assigned',
        );
    }
}
