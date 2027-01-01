<?php

namespace App\Mail;

use App\Models\ErpInventory;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class LowInventoryAlertMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public ErpInventory $inventory,
        public int $previousStock = 0,
        public string $source = 'sistem'
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "Peringatan Stok Menipis: {$this->inventory->name} (Sisa {$this->inventory->stock})",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.low_inventory_alert',
        );
    }
}
