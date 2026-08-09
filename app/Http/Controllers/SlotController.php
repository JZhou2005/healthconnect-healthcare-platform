<?php

namespace App\Http\Controllers;

use App\Models\MedicalProviderSlot;
use App\Models\User;
use Illuminate\Http\Request;

class SlotController extends Controller
{
    // Display list of slots and creation form
    public function index()
    {
        // Fetch all slots ordered by start time
        $slots = MedicalProviderSlot::orderBy('start_time', 'asc')->get();

        return view('slots.index', compact('slots'));
    }

    // Store a newly created doctor slot
    public function store(Request $request)
    {
        $request->validate([
            'department' => 'required|string|max:255',
            'start_time' => 'required|date|after:now',
            'end_time'   => 'required|date|after:start_time',
        ]);

        // Auto-create a test doctor account if the database is fresh/empty
        $doctor = User::firstOrCreate(
            ['email' => 'doctor@healthconnect.com'],
            [
                'name'     => 'Dr. Smith',
                'password' => bcrypt('password123'),
            ]
        );

        MedicalProviderSlot::create([
            'doctor_id'  => auth()->id() ?? $doctor->id,
            'department' => $request->department,
            'start_time' => $request->start_time,
            'end_time'   => $request->end_time,
            'is_booked'  => false,
        ]);

        return redirect()->route('slots.index')->with('success', 'Time slot created successfully!');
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