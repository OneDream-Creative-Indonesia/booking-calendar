<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use App\Models\BlockedDate;
use Illuminate\Http\Request;
use App\Models\OperationalHour;
use App\Http\Controllers\Controller;

class OperationalHourController extends Controller
{
    public function getOperationalHours()
    {
        $closedDays = OperationalHour::where('is_open', false)
            ->pluck('day')
            ->toArray();

        return response()->json([
            'closed_days' => $closedDays,
        ]);
    }
    public function blockedTimes(){
        BlockedDate::ensureExtraColumns();
        return BlockedDate::all(['date', 'end_date', 'is_full_day', 'start_time', 'end_time', 'package_ids']);
    }
    public function closedDays()
    {
        $dayName = Carbon::now()->locale('id')->translatedFormat('l');
        $operationalHour = OperationalHour::where('day', $dayName)->first();

        return response()->json([
            'close_time' => optional($operationalHour)->close_time ?? '19:00'
        ]);
    }

    public function getTimeSlots(Request $request)
    {
        $date = $request->query('date');
        if (!$date) {
            return response()->json(['message' => 'Tanggal wajib diisi'], 400);
        }

        try {
            $parsedDate = Carbon::parse($date);
        } catch (\Throwable $e) {
            return response()->json(['message' => 'Format tanggal tidak valid'], 422);
        }

        // Format nama hari (Senin, Selasa, dll)
        $dayName = ucfirst($parsedDate->locale('id')->translatedFormat('l'));
        $operational = OperationalHour::where('day', $dayName)->where('is_open', true)->first();

        if (!$operational || !$operational->open_time || !$operational->close_time) {
            return response()->json([
                'slots' => [],
                'message' => 'Studio tutup pada hari ini'
            ]);
        }

        $start = Carbon::parse($operational->open_time);
        $end = Carbon::parse($operational->close_time);

        $durationMinutes = 0;
        $packageId = $request->query('package_id');
        if ($packageId) {
            $durationMinutes = (int) (\App\Models\Package::where('id', $packageId)->value('duration_minutes') ?? 0);
        }

        $slots = [];

        while ($start->lt($end)) {
            if ($durationMinutes > 0 && $start->copy()->addMinutes($durationMinutes)->gt($end)) {
                break;
            }
            $slots[] = $start->format('H:i');
            $start->addMinutes(30);
        }

        return response()->json([
            'slots' => $slots
        ]);
    }

}
