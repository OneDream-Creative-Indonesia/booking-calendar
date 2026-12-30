<?php

namespace App\Models;

use App\Mail\ErpEventAssignedMail;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class ErpEvent extends Model
{
    protected $fillable = [
        'code',
        'name',
        'start_date',
        'end_date',
        'location',
        'erp_customer_id',
        'customer_name',
        'booth_setup',
        'expected_revenue',
        'status',
        'notes',
        'assigned_staff',
        'linked_event_id',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'expected_revenue' => 'decimal:2',
        'assigned_staff' => 'array',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $model) {
            if (empty($model->code)) {
                $next = ((int) static::max('id')) + 1;
                $model->code = 'EVT-' . str_pad((string) $next, 3, '0', STR_PAD_LEFT);
            }
        });

        static::saved(function (self $model) {
            $model->syncToPhotoboothRegister();
        });
    }

    public static function ensureExtraColumns(): void
    {
        static $checked = false;
        if ($checked) {
            return;
        }
        $checked = true;

        try {
            if (!Schema::hasTable('erp_events')) {
                return;
            }
            Schema::table('erp_events', function (Blueprint $table) {
                if (!Schema::hasColumn('erp_events', 'assigned_staff')) {
                    $table->json('assigned_staff')->nullable();
                }
                if (!Schema::hasColumn('erp_events', 'linked_event_id')) {
                    $table->unsignedBigInteger('linked_event_id')->nullable();
                }
            });
        } catch (\Throwable $e) {
            // Abaikan jika DB belum siap
        }
    }

    /**
     * Sinkronkan otomatis ke tabel `events` (List Register Photobooth).
     */
    public function syncToPhotoboothRegister(): void
    {
        if (!Schema::hasTable('events') || $this->status === 'cancelled') {
            return;
        }

        try {
            $eventDate = $this->start_date ? $this->start_date->toDateString() : now()->toDateString();
            $slugBase = Str::slug($this->name . '-' . $eventDate);

            $pbEvent = null;
            if (!empty($this->linked_event_id)) {
                $pbEvent = Event::find($this->linked_event_id);
            }
            if (!$pbEvent) {
                $pbEvent = Event::query()
                    ->where('nama_event', $this->name)
                    ->whereDate('tanggal_event', $eventDate)
                    ->first();
            }

            if ($pbEvent) {
                $pbEvent->update([
                    'nama_event' => $this->name,
                    'tanggal_event' => $eventDate,
                ]);
            } else {
                $slug = $slugBase ?: ('event-' . $this->id);
                $i = 1;
                while (Event::where('slug', $slug)->exists()) {
                    $slug = $slugBase . '-' . $i;
                    $i++;
                }

                $pbEvent = Event::create([
                    'nama_event' => $this->name,
                    'tanggal_event' => $eventDate,
                    'slug' => $slug,
                    'is_active' => $this->status === 'in_progress',
                ]);
            }

            if (Schema::hasColumn('erp_events', 'linked_event_id') && (int) $this->linked_event_id !== (int) $pbEvent->id) {
                static::withoutEvents(function () use ($pbEvent) {
                    static::where('id', $this->id)->update(['linked_event_id' => $pbEvent->id]);
                });
                $this->linked_event_id = $pbEvent->id;
            }
        } catch (\Throwable $e) {
            Log::warning('Gagal sinkron Jadwal Event ke Register Photobooth: ' . $e->getMessage());
        }
    }

    /**
     * Kirim email penugasan ke semua staff yang ditugaskan (berjalan di background via afterResponse).
     */
    public function sendAssignmentEmails(): int
    {
        $staffList = is_array($this->assigned_staff) ? $this->assigned_staff : [];
        $recipients = [];

        foreach ($staffList as $item) {
            $email = strtolower(trim((string) ($item['email'] ?? '')));
            $name = trim((string) ($item['name'] ?? '')) ?: 'Tim';
            if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $recipients[$email] = $name;
            }
        }

        if (empty($recipients)) {
            return 0;
        }

        $eventSnapshot = $this->fresh() ?? $this;

        dispatch(function () use ($eventSnapshot, $recipients) {
            foreach ($recipients as $email => $name) {
                try {
                    Mail::to($email)->send(new ErpEventAssignedMail($eventSnapshot, $name));
                } catch (\Throwable $e) {
                    Log::error("Gagal kirim email penugasan event ke {$email}: " . $e->getMessage());
                }
            }
        })->afterResponse();

        return count($recipients);
    }

    public function eventAssets()
    {
        return $this->hasMany(ErpEventAsset::class);
    }

    public function eventInventories()
    {
        return $this->hasMany(ErpEventInventory::class);
    }

    public function linkedRegisterEvent()
    {
        return $this->belongsTo(Event::class, 'linked_event_id');
    }

    /**
     * Cek bentrok penggunaan aset pada rentang tanggal yang overlap dengan event lain.
     */
    public function checkAssetConflicts(): array
    {
        if (!$this->start_date || !$this->end_date || $this->status === 'cancelled') {
            return [];
        }

        $conflicts = [];
        $this->loadMissing('eventAssets.asset');

        foreach ($this->eventAssets as $ea) {
            $asset = $ea->asset;
            if (!$asset) {
                continue;
            }

            $usedElsewhere = (int) ErpEventAsset::query()
                ->where('erp_asset_id', $asset->id)
                ->whereHas('event', function ($q) {
                    $q->where('id', '!=', $this->id)
                        ->where('status', '!=', 'cancelled')
                        ->whereDate('start_date', '<=', $this->end_date)
                        ->whereDate('end_date', '>=', $this->start_date);
                })
                ->sum('quantity');

            $totalRequested = $usedElsewhere + (int) $ea->quantity;
            if ($totalRequested > (int) $asset->stock) {
                $conflicts[] = "{$asset->name}: dibutuhkan {$totalRequested}, stok tersedia {$asset->stock}";
            }
        }

        return $conflicts;
    }
}
