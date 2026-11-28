<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class Ticketing extends Model
{
    protected $fillable = [
        'event_id',
        'nama',
        'email',
        'jumlah',
        'cetak',
        'additional',
        'bg_choice',
        'telpon',
        'transaction_type',
        'queue_number',
        'status',
        'is_foto',
        'is_export',
        'is_print',
        'total_price',
    ];
    
    protected static function booted(): void
    {
        static::saving(function (self $ticket) {
            if ($ticket->nama !== null) {
                $ticket->nama = \App\Livewire\TicketingForms::formatTitleCaseName($ticket->nama);
            }
            if ($ticket->email !== null) {
                $ticket->email = strtolower(trim((string) $ticket->email));
            }
        });
    }

    public function event()
    {
        return $this->belongsTo(Event::class, 'event_id');
    }
}