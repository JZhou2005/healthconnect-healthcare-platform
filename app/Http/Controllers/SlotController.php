<?php

namespace App\Http\Controllers;

use App\Models\MedicalProviderSlot;
use App\Models\User;
use Illuminate\Http\Request;
use Carbon\Carbon;

class SlotController extends Controller
{
    // Display list of slots created by or assigned to doctors
    public function index()
    {
        // Block non-doctors
        if (auth()->check() && auth()->user()->role !== 'doctor') {
            abort(403, 'Unauthorized access. Only doctors can manage schedule slots.');
        }

        $user = auth()->user();

        // Doctors see their own slots
        $slots = MedicalProviderSlot::where('doctor_id', $user->id)
            ->orderBy('start_time', 'asc')
            ->get();

        return view('slots.index', compact('slots', 'user'));
    }

    // Store doctor shift, enforce doctor department, check overlaps, and exclude break hours
    public function store(Request $request)
    {
        $request->validate([
            'start_time' => 'required|date|after:now',
            'end_time'   => 'required|date|after:start_time',
            'duration'   => 'nullable|integer|min:5|max:120',
        ]);

        $user = auth()->user();
abort_if(!$user, 401, 'Unauthorized: no authenticated doctor session found.');

$doctorId   = $user->id;
$department = $user->department ?? $request->input('department', 'General Practice');



        $startTime = Carbon::parse($request->start_time);
        $endTime   = Carbon::parse($request->end_time);
        $duration  = (int) ($request->duration ?? 15);

        // 1. OVERLAP CHECK: Verify doctor has no existing slots overlapping with this time range
        $hasOverlap = MedicalProviderSlot::where('doctor_id', $doctorId)
            ->where(function ($query) use ($startTime, $endTime) {
                $query->where('start_time', '<', $endTime->toDateTimeString())
                      ->where('end_time', '>', $startTime->toDateTimeString());
            })
            ->exists();

        if ($hasOverlap) {
            return redirect()->back()->with('error', 'You already have existing slots generated that overlap with this time window!');
        }

        $createdCount = 0;
        $currentStart = $startTime->copy();

        // 2. Loop & Generate 15-min slots excluding Lunch (1-2 PM) and Dinner (5-6 PM)
        while ($currentStart->copy()->addMinutes($duration)->lte($endTime)) {
            $currentEnd = $currentStart->copy()->addMinutes($duration);

            $lunchStart  = $currentStart->copy()->setTime(13, 0, 0); // 1:00 PM
            $lunchEnd    = $currentStart->copy()->setTime(14, 0, 0); // 2:00 PM
            $dinnerStart = $currentStart->copy()->setTime(17, 0, 0); // 5:00 PM
            $dinnerEnd   = $currentStart->copy()->setTime(18, 0, 0); // 6:00 PM

            $overlapsLunch  = ($currentStart < $lunchEnd && $currentEnd > $lunchStart);
            $overlapsDinner = ($currentStart < $dinnerEnd && $currentEnd > $dinnerStart);

            if (!$overlapsLunch && !$overlapsDinner) {
                MedicalProviderSlot::create([
                    'doctor_id'  => $doctorId,
                    'department' => $department,
                    'start_time' => $currentStart->toDateTimeString(),
                    'end_time'   => $currentEnd->toDateTimeString(),
                    'is_booked'  => false,
                ]);

                $createdCount++;
            }

            $currentStart->addMinutes($duration);
        }

        if ($createdCount === 0) {
            return redirect()->back()->with('error', 'No slots were created. The selected time window falls entirely inside break hours.');
        }

        return redirect()->route('slots.index')->with('success', "Successfully generated {$createdCount} slots for {$department} (excluding Lunch & Dinner breaks)!");
    }

    // Modify an existing unbooked time slot
    public function update(Request $request, MedicalProviderSlot $slot)
    {
        // Block non-doctors
        if (auth()->check() && auth()->user()->role !== 'doctor') {
            abort(403, 'Unauthorized access.');
        }

        // Prevent doctor from editing someone else's slot
        if ($slot->doctor_id !== auth()->id()) {
            return redirect()->back()->with('error', 'You can only modify your own slots.');
        }

        // Prevent modifying if already booked
        if ($slot->is_booked) {
            return redirect()->back()->with('error', 'Cannot modify a slot that is already booked by a patient!');
        }

        $request->validate([
            'start_time' => 'required|date',
            'end_time'   => 'required|date|after:start_time',
        ]);

        $startTime = Carbon::parse($request->start_time);
        $endTime   = Carbon::parse($request->end_time);

        // Check if new time window overlaps with other existing slots (excluding current slot)
        $hasOverlap = MedicalProviderSlot::where('doctor_id', auth()->id())
            ->where('id', '!=', $slot->id)
            ->where(function ($query) use ($startTime, $endTime) {
                $query->where('start_time', '<', $endTime->toDateTimeString())
                      ->where('end_time', '>', $startTime->toDateTimeString());
            })
            ->exists();

        if ($hasOverlap) {
            return redirect()->back()->with('error', 'The updated time window overlaps with another existing slot!');
        }

        $slot->update([
            'start_time' => $startTime->toDateTimeString(),
            'end_time'   => $endTime->toDateTimeString(),
        ]);

        return redirect()->route('slots.index')->with('success', 'Time slot modified successfully!');
    }

    // Delete an unbooked slot
    public function destroy(MedicalProviderSlot $slot)
    {
        if ($slot->is_booked) {
            return redirect()->back()->with('error', 'Cannot delete a slot that is already booked!');
        }

        $slot->delete();
        return redirect()->route('slots.index')->with('success', 'Slot deleted successfully.');
    }
}