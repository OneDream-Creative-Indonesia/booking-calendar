<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

class Package extends Model implements HasMedia
{
    use HasFactory, InteractsWithMedia;

    public const ROOMS = [
        'Lt 1' => 'Lantai 1 (Lt 1)',
        'Lt 2' => 'Lantai 2 (Lt 2)',
    ];

    protected $fillable = [
        'title',
        'room',
        'description',
        'duration_minutes',
        'price',
        'extras_people',
        'extras_duration',
        'included_people',
        'max_people',
        'downpayment',
    ];

    protected static function booted(): void
    {
        static::saved(fn () => Cache::forget('site_booking_packages'));
        static::deleted(fn () => Cache::forget('site_booking_packages'));
    }

    public static function ensureExtraColumns(): void
    {
        static $checked = false;
        if ($checked) {
            return;
        }
        $checked = true;

        try {
            if (!Schema::hasTable('packages')) {
                return;
            }
            Schema::table('packages', function (Blueprint $table) {
                if (!Schema::hasColumn('packages', 'room')) {
                    $table->string('room', 50)->nullable()->default('Lt 1')->after('title');
                }
                if (!Schema::hasColumn('packages', 'included_people')) {
                    $table->integer('included_people')->nullable()->after('duration_minutes');
                }
                if (!Schema::hasColumn('packages', 'max_people')) {
                    $table->integer('max_people')->nullable()->after('included_people');
                }
                if (!Schema::hasColumn('packages', 'extras_duration')) {
                    $table->integer('extras_duration')->nullable()->after('extras_people');
                }
            });
        } catch (\Throwable $e) {
            // Abaikan jika koneksi DB belum siap
        }
    }

    public static function normalizeRoom(?string $room): string
    {
        $clean = strtolower(trim((string) $room));
        if (in_array($clean, ['lt 2', 'lt2', 'lantai 2', 'lt. 2', 'lt.2', '2'], true)) {
            return 'Lt 2';
        }

        return 'Lt 1';
    }

    /**
     * Ambil seluruh ID paket yang berada di ruangan/lantai yang sama dengan $packageId.
     */
    public static function packageIdsInSameRoom(int|string|null $packageId): array
    {
        self::ensureExtraColumns();

        if (!$packageId) {
            return [];
        }

        $package = self::find($packageId);
        if (!$package) {
            return [(int) $packageId];
        }

        $targetRoom = self::normalizeRoom($package->room ?? null);

        return self::query()
            ->get(['id', 'room'])
            ->filter(fn ($pkg) => self::normalizeRoom($pkg->room ?? null) === $targetRoom)
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->values()
            ->all();
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('image')->singleFile();
    }

    public function backgrounds()
    {
        return $this->belongsToMany(Background::class);
    }

    public function effectiveIncludedPeople(): int
    {
        if (!empty($this->included_people) && (int) $this->included_people > 0) {
            return (int) $this->included_people;
        }

        $desc = (string) ($this->description ?? '');
        if (preg_match('/(?:buat|untuk|include|termasuk)\s*(\d+)\s*orang/i', $desc, $m)) {
            return max(1, (int) $m[1]);
        }

        return ((int) $this->id === 2) ? 2 : 1;
    }

    public function effectiveMaxPeople(): int
    {
        if (!empty($this->max_people) && (int) $this->max_people > 0) {
            return (int) $this->max_people;
        }

        $desc = (string) ($this->description ?? '');
        if (preg_match('/(?:max(?:imal)?|maks(?:imal)?)\s*(\d+)\s*orang/i', $desc, $mMax)) {
            return max(1, (int) $mMax[1]);
        }

        return 8;
    }
}
