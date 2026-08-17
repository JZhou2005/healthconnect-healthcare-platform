<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Queue;
use App\Models\User;
use App\Models\Appointment;
use App\Models\MedicalProviderSlot;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

class AppointmentController extends Controller
{
    /**
     * Display Patient Dashboard or My Bookings list
     */
    public function index()
    {
        $patientId = Auth::id();

        // 1. Fetch active ticket for today
        $activeTicket = Queue::with('doctor')
            ->where('patient_id', $patientId)
            ->whereDate('created_at', Carbon::today())
            ->whereIn('status', ['waiting', 'in_consultation'])
            ->first();

        // 2. Fetch ONLY available doctors
        $availableDoctors = User::where('role', 'doctor')
            ->where('is_available', true)
            ->get();

        // 3. Fetch patient's scheduled appointment slot bookings
        $appointments = Appointment::with('slot')
            ->where('patient_id', $patientId)
            ->orderBy('id', 'desc')
            ->get();

        // If requesting the My Bookings page specifically
        if (request()->routeIs('appointments.index')) {
            return view('appointments.index', compact('appointments'));
        }

        // Default Patient Dashboard view
        return view('patient.dashboard', [
            'activeTicket'     => $activeTicket,
            'availableDoctors' => $availableDoctors,
            'appointments'     => $appointments,
        ]);
    }

    /**
     * Display available real-time slots for patients to book
     */
    public function create(Request $request)
    {
        $query = MedicalProviderSlot::where('is_booked', false)
            ->where('start_time', '>', now());

        if ($request->filled('department')) {
            $query->where('department', $request->department);
        }

        $slots = $query->orderBy('start_time', 'asc')->get();

        return view('appointments.create', compact('slots'));
    }

    /**
     * Store a new queue ticket OR a slot appointment booking
     */
    public function store(Request $request)
    {
        // -------------------------------------------------------------
        // BRANCH 1: Slot Appointment Booking (from appointments/create)
        // -------------------------------------------------------------
        if ($request->has('slot_id')) {
            $request->validate([
                'slot_id' => 'required|exists:medical_provider_slots,id',
            ]);

            $slot = MedicalProviderSlot::findOrFail($request->slot_id);

            // 1. Check if slot is already booked
            if ($slot->is_booked) {
                return back()->with('error', 'This time slot has already been booked by another patient.');
            }

            $patientId  = Auth::id();
            $targetDate = Carbon::parse($slot->start_time)->toDateString(); // e.g. "2026-08-10"

            // 2. Fetch ALL appointments for this patient
            $patientAppointments = Appointment::where('patient_id', $patientId)->get();

            $alreadyBookedSameDay = false;

            foreach ($patientAppointments as $app) {
                // Ignore cancelled bookings
                if (strtolower(trim($app->status ?? '')) === 'cancelled') {
                    continue;
                }

                // Retrieve slot start_time
                $existingStartTime = null;
                $existingSlot = $app->slot ?? MedicalProviderSlot::find($app->slot_id ?? null);

                if ($existingSlot && !empty($existingSlot->start_time)) {
                    $existingStartTime = $existingSlot->start_time;
                } elseif (!empty($app->appointment_date)) {
                    $existingStartTime = $app->appointment_date;
                }

                // Compare dates in PHP using Carbon
                if ($existingStartTime) {
                    $existingDate = Carbon::parse($existingStartTime)->toDateString();
                    if ($existingDate === $targetDate) {
                        $alreadyBookedSameDay = true;
                        break;
                    }
                }
            }

            // BLOCK BOOKING IF AN ACTIVE APPOINTMENT EXISTS FOR THIS DATE
            if ($alreadyBookedSameDay) {
                $formattedDate = Carbon::parse($slot->start_time)->format('M d, Y');
                return back()->with('error', "You already have an active appointment booked for {$formattedDate}. Patients are limited to 1 appointment per day.");
            }

            // 3. Store new appointment
            Appointment::create([
                'patient_id'       => $patientId,
                'slot_id'          => $slot->id,
                'doctor_id'        => $slot->doctor_id ?? null,
                'appointment_date' => $targetDate,
                'appointment_time' => Carbon::parse($slot->start_time)->format('H:i:s'),
                'status'           => 'scheduled',
            ]);

            // 4. Mark slot as booked
            $slot->update(['is_booked' => true]);

            return redirect()->route('appointments.index')->with('success', 'Appointment booked successfully!');
        }

        // -------------------------------------------------------------
        // BRANCH 2: Digital Queue Check-In Ticket (from patient/dashboard)
        // -------------------------------------------------------------
        $request->validate([
            'doctor_id' => 'required|exists:users,id',
            'reason'    => 'nullable|string|max:255',
        ]);

        $doctor = User::where('id', $request->doctor_id)
            ->where('role', 'doctor')
            ->firstOrFail();

        if (!$doctor->is_available) {
            return back()->with('error', "Dr. {$doctor->name} is currently on break. Please select an available doctor.");
        }

        $hasActive = Queue::where('patient_id', Auth::id())
            ->whereDate('created_at', Carbon::today())
            ->whereIn('status', ['waiting', 'in_consultation'])
            ->exists();

        if ($hasActive) {
            return back()->with('error', 'You already have an active queue ticket today!');
        }

        $todayCount   = Queue::whereDate('created_at', Carbon::today())->count();
        $ticketNumber = 'A-' . str_pad($todayCount + 1, 3, '0', STR_PAD_LEFT);

        Queue::create([
            'ticket_number' => $ticketNumber,
            'patient_id'    => Auth::id(),
            'doctor_id'     => $request->doctor_id,
            'reason'        => $request->reason,
            'status'        => 'waiting',
        ]);

        return back()->with('status', "Ticket {$ticketNumber} issued successfully!");
    }

    /**
     * Cancel an appointment booking and free up the slot
     */
    public function cancel($id)
    {
        $appointment = Appointment::where('patient_id', Auth::id())->findOrFail($id);

        if (strtolower(trim($appointment->status)) === 'cancelled') {
            return back()->with('error', 'This appointment is already cancelled.');
        }

        // Mark appointment status as cancelled
        $appointment->update(['status' => 'cancelled']);

        // Free up slot so another patient can book it
        $slot = MedicalProviderSlot::find($appointment->slot_id);
        if ($slot) {
            $slot->update(['is_booked' => false]);
        }

        return back()->with('status', 'Appointment cancelled successfully!');
    }
}