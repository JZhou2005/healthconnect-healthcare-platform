<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\MedicalProviderSlot;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class SlotAvailabilityController extends Controller
{
    public function index(Request $request)
    {
        $requestId = (string) Str::uuid();
        $timestamp = now()->toIso8601String();

        $query = MedicalProviderSlot::with('doctor')
            ->where('is_booked', false)
            ->where('start_time', '>=', now());

        if ($request->filled('doctor_id')) {
            $query->where('doctor_id', $request->doctor_id);
        }

        if ($request->filled('department')) {
            $query->where('department', $request->department);
        }

        $slots = $query->orderBy('start_time', 'asc')->limit(50)->get();

        return response()->json([
            'status'    => 'success',
            'requestId' => $requestId,
            'timestamp' => $timestamp,
            'data' => $slots->map(fn ($slot) => [
                'slot_id'     => $slot->id,
                'doctor_id'   => $slot->doctor_id,
                'doctor_name' => $slot->doctor->name ?? null,
                'department'  => $slot->department,
                'start_time'  => Carbon::parse($slot->start_time)->toIso8601String(),
                'end_time'    => Carbon::parse($slot->end_time)->toIso8601String(),
            ]),
        ]);
    }
}
