<?php
namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class Booking extends Model
{
    use HasFactory;
    protected $casts = [
        'price' => 'decimal:2',
        'price_notes' => 'decimal:2',
        'people_count' => 'integer',
        'print_count' => 'integer',
        'confirmation' => 'boolean',
        'dashboard_archived_at' => 'datetime',
    ];

    protected $fillable = ['name', 'whatsapp', 'people_count', 'print_count', 'date', 'time', 'package', 'package_id','email','confirmation','status', 'background_id','price', 'voucher_code', 'voucher_id', 'keychain_notes', 'price_notes', 'dashboard_archived_at'];

    protected static function booted(): void
    {
        static::created(function (self $booking) {
            $initialPrints = (int) ($booking->print_count ?? 0);
            if ($initialPrints > 0) {
                \App\Services\InventoryPrintSyncService::syncByScope('studio', $initialPrints);
            }

            $bookingId = $booking->id;

            dispatch(function () use ($bookingId) {
                try {
                    $config = \App\Filament\Pages\BookingNotificationSettings::getConfig();
                    if (!$config['enabled'] || empty($config['emails'])) {
                        return;
                    }

                    $freshBooking = self::with(['package', 'background', 'voucher'])->find($bookingId);
                    if (!$freshBooking) {
                        return;
                    }

                    \Illuminate\Support\Facades\Mail::to($config['emails'])
                        ->send(new \App\Mail\NewBookingNotificationMail($freshBooking));
                } catch (\Throwable $e) {
                    \Illuminate\Support\Facades\Log::warning('Gagal kirim email notifikasi booking baru: ' . $e->getMessage());
                }
            })->afterResponse();
        });

        static::updated(function (self $booking) {
            if ($booking->wasChanged('print_count')) {
                $old = (int) $booking->getOriginal('print_count');
                $new = (int) ($booking->print_count ?? 0);
                $delta = $new - $old;
                if ($delta !== 0) {
                    \App\Services\InventoryPrintSyncService::syncByScope('studio', $delta);
                }
            }
        });

        static::deleted(function (self $booking) {
            $prints = (int) ($booking->print_count ?? 0);
            if ($prints > 0) {
                \App\Services\InventoryPrintSyncService::syncByScope('studio', -$prints);
            }
        });
    }

    public static function ensurePrintCountColumn(): bool
    {
        static $hasCol = null;
        if ($hasCol !== null) {
            return $hasCol;
        }
        try {
            if (!Schema::hasTable('bookings')) {
                return $hasCol = false;
            }
            if (!Schema::hasColumn('bookings', 'print_count')) {
                Schema::table('bookings', function ($table) {
                    $table->unsignedInteger('print_count')->default(0)->after('people_count');
                });
            }
            return $hasCol = true;
        } catch (\Throwable $e) {
            return $hasCol = false;
        }
    }

    public static function ensureArchiveColumn(): bool
    {
        static $hasCol = null;
        if ($hasCol !== null) {
            return $hasCol;
        }
        try {
            if (!Schema::hasTable('bookings')) {
                return $hasCol = false;
            }
            if (!Schema::hasColumn('bookings', 'dashboard_archived_at')) {
                Schema::table('bookings', function ($table) {
                    $table->timestamp('dashboard_archived_at')->nullable()->index();
                });
            }
            return $hasCol = true;
        } catch (\Throwable $e) {
            return $hasCol = false;
        }
    }

    /**
     * Otomatis arsipkan booking bulan lalu dari Dashboard & List Booking (sekali per bulan)
     * agar tidak pernah menumpuk meski cron tanggal 1 terlewat.
     * Data tetap aman 100% di E-Statement Booking.
     */
    public static function autoArchivePreviousMonths(): int
    {
        if (!self::ensureArchiveColumn()) {
            return 0;
        }

        $now = Carbon::now('Asia/Jakarta');
        $cacheKey = 'bookings_auto_archived_' . $now->format('Y_m');
        if (Cache::get($cacheKey)) {
            return 0;
        }

        try {
            $startOfMonth = $now->copy()->startOfMonth()->toDateString();
            $count = static::query()
                ->whereNull('dashboard_archived_at')
                ->whereDate('date', '<', $startOfMonth)
                ->update(['dashboard_archived_at' => $now]);

            Cache::put($cacheKey, true, now()->addHours(6));
            return $count;
        } catch (\Throwable $e) {
            return 0;
        }
    }

    public function scopeActiveOnDashboard(Builder $query): Builder
    {
        if (self::ensureArchiveColumn()) {
            return $query->whereNull('dashboard_archived_at');
        }
        return $query;
    }

    public function package()
    {
        return $this->belongsTo(\App\Models\Package::class);
    }
    public function background()
    {
        return $this->belongsTo(\App\Models\Background::class);
    }
    public function voucher()
    {
        return $this->belongsTo(\App\Models\Voucher::class);
    }
    public function bookingAddons()
    {
        return $this->hasMany(BookingAddon::class);
    }

}
