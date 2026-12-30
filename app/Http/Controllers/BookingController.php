<?php
namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Background;
use App\Models\Package;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;

class BookingController extends Controller
{
    public function getBookedTimes($date)
    {
        Package::ensureExtraColumns();

        $packageId = request()->query('package_id');
        $selectedPackage = $packageId ? Package::find($packageId) : null;
        $room = Package::normalizeRoom($selectedPackage?->room ?? null);
        $sameRoomPackageIds = $packageId ? Package::packageIdsInSameRoom($packageId) : [];

        $bookings = Booking::with('package:id,duration_minutes,room')
            ->whereDate('date', $date)
            ->where(function ($q) {
                $q->whereNull('status')->orWhere('status', '!=', 'canceled');
            })
            ->when(!empty($sameRoomPackageIds), fn ($q) => $q->whereIn('package_id', $sameRoomPackageIds))
            ->get(['id', 'package_id', 'time', 'status']);

        $bookedTimes = [];
        $bookedRanges = [];

        foreach ($bookings as $b) {
            $rawTime = trim((string) $b->time);
            $timeHi = substr(str_replace('.', ':', $rawTime), 0, 5);
            if ($timeHi === '') {
                continue;
            }
            $bookedTimes[] = $rawTime;
            $bookedTimes[] = $timeHi;

            [$h, $m] = array_pad(array_map('intval', explode(':', $timeHi)), 2, 0);
            $startMin = $h * 60 + $m;
            $dur = max(1, (int) ($b->package?->duration_minutes ?: 15));
            $bookedRanges[] = [
                'time' => $timeHi,
                'start' => $startMin,
                'end' => $startMin + $dur,
            ];
        }

        return response()->json([
            'room' => $room,
            'booked_times' => array_values(array_unique($bookedTimes)),
            'booked_ranges' => $bookedRanges,
        ]);
    }

    public function showCalendar()
    {
        return view('background');
    }
    public function home()
    {
        try {
            \App\Support\Site::ensureSeeded();
        } catch (\Throwable $e) {
        }

        $promos = collect();
        try {
            $promos = \Illuminate\Support\Facades\Cache::remember(
                'site_promos_running',
                180,
                fn () => \App\Models\SitePromo::running()->get()
            );
        } catch (\Throwable $e) {
            $promos = collect();
        }

        $initialPackages = collect();
        try {
            $rawPackages = \App\Models\Package::with(['media', 'backgrounds.media'])->orderBy('id')->get();
            if ($rawPackages->isEmpty()) {
                $rawPackages = \App\Support\Site::bookingPackages();
            }
            $initialPackages = PackageController::formatPackages($rawPackages);
        } catch (\Throwable $e) {
            try {
                $initialPackages = PackageController::formatPackages(\App\Support\Site::bookingPackages());
            } catch (\Throwable $e2) {
                $initialPackages = collect();
            }
        }

        $waNumber = '6285117607254';
        try {
            $waNumber = preg_replace('/\D+/', '', (string) \App\Support\Site::get('wa_number', '6285117607254')) ?: '6285117607254';
        } catch (\Throwable $e) {
        }

        return view('home', [
            'promos' => $promos,
            'initialPackages' => $initialPackages,
            'waNumber' => $waNumber,
        ]);
    }

    public function submitBooking(Request $request)
    {
        if ($request->has('name')) {
            $request->merge([
                'name' => \App\Livewire\TicketingForms::formatTitleCaseName($request->input('name')),
            ]);
        }
        if ($request->has('email')) {
            $request->merge([
                'email' => strtolower(trim((string) $request->input('email'))),
            ]);
        }

        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'email' => ['required', 'email', 'regex:/^[a-zA-Z0-9._%+\-]+@(gmail\.com|icloud\.com)$/i'],
            'whatsapp' => 'required|string|max:20',
            'people_count' => 'required|integer|min:1',
            'package_id' => 'required|exists:packages,id',
            'background_id' => 'required|exists:backgrounds,id',
            'date' => 'required|date|after_or_equal:today',
            'time' => ['required', 'string', 'regex:/^\d{1,2}[:.]\d{2}/'],
            'price' => 'required|integer|min:0',
            'voucher_id' => 'nullable|exists:vouchers,id',
            'confirmation' => 'nullable|boolean',
        ], [
            'email.regex' => 'Email hanya boleh menggunakan @gmail.com atau @icloud.com.',
            'email.email' => 'Format email tidak valid.',
        ]);

        if ($validator->fails()) {
              \Log::error('Validasi booking gagal', $validator->errors()->toArray());
            return response()->json([
                'message' => $validator->errors()->first() ?: 'Validasi gagal',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            Package::ensureExtraColumns();
            $targetPackage = Package::find($request->package_id);
            $maxPeople = $targetPackage ? $targetPackage->effectiveMaxPeople() : 8;
            if ((int) $request->people_count > $maxPeople) {
                return response()->json([
                    'message' => "Maaf, paket {$targetPackage->title} maksimal hanya untuk {$maxPeople} orang.",
                ], 422);
            }

            $targetRoom = Package::normalizeRoom($targetPackage?->room ?? null);
            $sameRoomPackageIds = Package::packageIdsInSameRoom($request->package_id);

            $reqTime = substr(str_replace('.', ':', trim((string) $request->time)), 0, 5);
            [$reqH, $reqM] = array_pad(array_map('intval', explode(':', $reqTime)), 2, 0);
            $reqStartMin = $reqH * 60 + $reqM;
            $reqDur = max(1, (int) ($targetPackage?->duration_minutes ?: 15));
            $reqEndMin = $reqStartMin + $reqDur;

            // Cek apakah tanggal/jam diblokir pada menu Studios Unavailable (termasuk rentang tanggal seharian)
            \App\Models\BlockedDate::ensureExtraColumns();
            $reqDate = \Carbon\Carbon::parse($request->date)->toDateString();
            $blockedDates = \App\Models\BlockedDate::query()
                ->where(function ($q) use ($reqDate) {
                    $q->whereDate('date', $reqDate)
                      ->orWhere(function ($q2) use ($reqDate) {
                          $q2->whereNotNull('end_date')
                             ->whereDate('date', '<=', $reqDate)
                             ->whereDate('end_date', '>=', $reqDate);
                      });
                })
                ->get();

            foreach ($blockedDates as $bd) {
                $rawIds = $bd->package_ids;
                if (is_string($rawIds) && str_starts_with($rawIds, '[')) {
                    $rawIds = json_decode($rawIds, true) ?: [];
                }
                $pkgIds = array_map('intval', (array) $rawIds);
                $appliesToRoom = empty($pkgIds) || !empty(array_intersect($pkgIds, $sameRoomPackageIds));
                if (!$appliesToRoom) {
                    continue;
                }

                $bdStartStr = substr(str_replace('.', ':', trim((string) ($bd->start_time ?? ''))), 0, 5);
                $bdEndStr = substr(str_replace('.', ':', trim((string) ($bd->end_time ?? ''))), 0, 5);
                $isFullDay = (bool) ($bd->is_full_day || !empty($bd->end_date) || !$bdStartStr || !$bdEndStr || ($bdStartStr === '00:00' && $bdEndStr === '23:59'));

                if ($isFullDay) {
                    return response()->json([
                        'message' => 'Maaf, studio tidak tersedia pada tanggal yang dipilih. Silakan pilih tanggal lain.',
                    ], 422);
                }

                [$bsH, $bsM] = array_pad(array_map('intval', explode(':', $bdStartStr)), 2, 0);
                [$beH, $beM] = array_pad(array_map('intval', explode(':', $bdEndStr)), 2, 0);
                $bdStartMin = $bsH * 60 + $bsM;
                $bdEndMin = $beH * 60 + $beM;

                if ($reqStartMin >= $bdStartMin && $reqStartMin < $bdEndMin) {
                    return response()->json([
                        'message' => "Maaf, jadwal jam {$reqTime} sedang tidak tersedia. Silakan pilih jam lain.",
                    ], 422);
                }
            }

            $booking = null;
            $errorResponse = null;

            DB::transaction(function () use (
                &$booking,
                &$errorResponse,
                $request,
                $targetPackage,
                $targetRoom,
                $sameRoomPackageIds,
                $reqTime,
                $reqStartMin,
                $reqEndMin,
                $reqDate
            ) {
                // Lock all packages in the same room to serialize concurrent bookings for that room
                if (!empty($sameRoomPackageIds)) {
                    \App\Models\Package::whereIn('id', $sameRoomPackageIds)->lockForUpdate()->get(['id']);

                    $existingBookings = Booking::with('package:id,duration_minutes,room')
                        ->whereDate('date', $reqDate)
                        ->whereIn('package_id', $sameRoomPackageIds)
                        ->where(function ($q) {
                            $q->whereNull('status')->orWhere('status', '!=', 'canceled');
                        })
                        ->get(['id', 'package_id', 'time']);

                    foreach ($existingBookings as $eb) {
                        $ebTime = substr(str_replace('.', ':', trim((string) $eb->time)), 0, 5);
                        if ($ebTime === '') {
                            continue;
                        }
                        [$ebH, $ebM] = array_pad(array_map('intval', explode(':', $ebTime)), 2, 0);
                        $ebStartMin = $ebH * 60 + $ebM;
                        $ebDur = max(1, (int) ($eb->package?->duration_minutes ?: 15));
                        $ebEndMin = $ebStartMin + $ebDur;

                        if ($ebTime === $reqTime || ($reqStartMin < $ebEndMin && $reqEndMin > $ebStartMin)) {
                            $errorResponse = response()->json([
                                'message' => "Maaf, jadwal jam {$reqTime} di ruangan {$targetRoom} sudah dibooking. Silakan pilih jam lain.",
                            ], 422);
                            return;
                        }
                    }
                }

                // Always recalculate base + extra-people price on the server (never blindly trust client price)
                $basePrice = (int) ($targetPackage?->price ?? 0);
                $extraPricePerPerson = (int) ($targetPackage?->extras_people ?? 0);
                $includedPeople = !empty($targetPackage?->included_people)
                    ? (int) $targetPackage->included_people
                    : match ((int) ($targetPackage?->id ?? 0)) {
                        2 => 2,
                        default => 1,
                    };

                $totalPrice = $basePrice;
                if ((int) $request->people_count > $includedPeople) {
                    $totalPrice += ((int) $request->people_count - $includedPeople) * $extraPricePerPerson;
                }

                $voucher = null;
                $discountAmount = 0;

                if ($request->voucher_id) {
                    $voucher = \App\Models\Voucher::where('id', $request->voucher_id)->lockForUpdate()->first();

                    if (!$voucher) {
                        $errorResponse = response()->json(['message' => 'Voucher tidak ditemukan.'], 400);
                        return;
                    }
                    if (!$voucher->is_active) {
                        $errorResponse = response()->json(['message' => 'Voucher tidak aktif.'], 400);
                        return;
                    }
                    if ($voucher->start_date && $voucher->start_date > now()->toDateString()) {
                        $errorResponse = response()->json(['message' => 'Voucher belum berlaku.'], 400);
                        return;
                    }
                    if ($voucher->end_date && $voucher->end_date < now()->toDateString()) {
                        $errorResponse = response()->json(['message' => 'Voucher sudah kedaluwarsa.'], 400);
                        return;
                    }
                    if ($voucher->usage_limit && $voucher->used_count >= $voucher->usage_limit) {
                        $errorResponse = response()->json(['message' => 'Voucher sudah mencapai batas pemakaian.'], 400);
                        return;
                    }

                    $discountAmount = intval(round($totalPrice * ($voucher->safe_discount_percent / 100)));
                }

                $finalPrice = max(0, $totalPrice - $discountAmount);

                if (abs((int) $request->price - (int) $finalPrice) > 1) {
                    Log::warning('Harga booking berbeda dari perhitungan server', [
                        'package_id' => $request->package_id,
                        'server_price' => $finalPrice,
                        'request_price' => (int) $request->price,
                    ]);
                }

                $booking = Booking::create([
                    'name' => $request->name,
                    'email' => $request->email,
                    'whatsapp' => $request->whatsapp,
                    'people_count' => $request->people_count,
                    'package_id' => $request->package_id,
                    'background_id' => $request->background_id,
                    'date' => $reqDate,
                    'time' => $reqTime,
                    'price' => $finalPrice,
                    'voucher_id' => $voucher?->id,
                    'confirmation' => $request->confirmation ?? 0,
                ]);

                if ($voucher) {
                    $voucher->increment('used_count');
                }
            });

            if ($errorResponse) {
                return $errorResponse;
            }

            return response()->json([
                'message' => 'Booking berhasil disimpan',
                'booking' => $booking
            ]);
        } catch (\Exception $e) {
             \Log::error('Gagal menyimpan booking', [
                    'message' => $e->getMessage(),
                    'trace' => $e->getTraceAsString(),
                    'request' => $request->all(),
                ]);
            return response()->json([
                'message' => 'Terjadi kesalahan saat menyimpan booking',
                'error' => config('app.debug') ? $e->getMessage() : null,
            ], 500);
        }
    }


    public function getBackgrounds(Request $request)
    {
        try {
            $packageId = $request->query('package_id');

            if (!$packageId) {
                return response()->json([
                    'success' => false,
                    'message' => 'Parameter package_id wajib diisi.'
                ], 400);
            }

            $package = \App\Models\Package::with('backgrounds.media')->find($packageId);

            if (!$package) {
                return response()->json([
                    'success' => false,
                    'message' => 'Paket tidak ditemukan.'
                ], 404);
            }

            $fallbacks = [
                asset('img/group(3).png'),
                asset('img/group(4).png'),
                asset('img/group(2).png'),
                asset('img/group(1).png'),
            ];

            $backgrounds = $package->backgrounds->values()->map(function ($bg, $idx) use ($fallbacks) {
                $url = $bg->getFirstMediaUrl('image');
                return [
                    'id' => $bg->id,
                    'name' => $bg->name,
                    'image_url' => $url ?: $fallbacks[$idx % count($fallbacks)],
                ];
            });

            return response()->json([
                'success' => true,
                'data' => $backgrounds
            ]);

        } catch (\Exception $e) {

            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat mengambil data background.',
                'error' => $e->getMessage()
            ], 500);
        }
    }


}
