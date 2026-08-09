<?php

namespace App\Http\Controllers;

use App\Models\AppointmentBooking;
use App\Models\MedicalProviderSlot;
use App\Models\User;
use App\Services\AppointmentBookingFactory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AppointmentBookingController extends Controller
{
    // List patient's bookings (Schedule Tracking)
    public function index()
    {
        // Get all bookings with their associated slot details
        $bookings = AppointmentBooking::with('slot')
            ->orderBy('created_at', 'desc')
            ->get();

        return view('appointments.index', compact('bookings'));
    }

    // Search & view available slots for patients
    public function create(Request $request)
    {
        $query = MedicalProviderSlot::where('is_booked', false);

        // Filter by Department if selected
        if ($request->filled('department')) {
            $query->where('department', $request->department);
        }

        $slots = $query->orderBy('start_time', 'asc')->get();

        return view('appointments.create', compact('slots'));
    }

    // Process patient booking using the Factory Pattern
    public function store(Request $request)
    {
        $request->validate([
            'slot_id' => 'required|exists:medical_provider_slots,id',
        ]);

        // Auto-create a test patient account if not logged in
        $patient = User::firstOrCreate(
            ['email' => 'patient@healthconnect.com'],
            [
                'name'     => 'Jane Doe (Patient)',
                'password' => bcrypt('password123'),
            ]
        );

        try {
            AppointmentBookingFactory::createBooking(
                $request->slot_id,
                auth()->id() ?? $patient->id
            );

            return redirect()->route('appointments.index')->with('success', 'Appointment successfully booked!');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    // Process appointment cancellation
    public function cancel($id)
    {
        try {
            DB::transaction(function () use ($id) {
                $booking = AppointmentBooking::findOrFail($id);

                // Update booking status
                $booking->update(['status' => 'Cancelled']);

                // Release the slot back to available pool
                if ($booking->slot) {
                    $booking->slot->update(['is_booked' => false]);
                }
            });

            return redirect()->back()->with('success', 'Appointment cancelled successfully!');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Failed to cancel appointment: ' . $e->getMessage());
        }
    }
}