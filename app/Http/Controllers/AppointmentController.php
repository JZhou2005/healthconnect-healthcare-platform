<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Queue;
use App\Models\User;
use App\Models\Appointment;
use App\Models\MedicalProviderSlot;
use App\Actions\RescheduleAppointmentCommand;
use App\Services\PublicHolidayService;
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

        // 1. Fetch active queue ticket for today (Added 'arrived' & 'called')
        $activeTicket = Queue::with('doctor')
            ->where('patient_id', $patientId)
            ->whereDate('created_at', Carbon::today())
            ->whereIn('status', ['waiting', 'arrived', 'called', 'in_consultation'])
            ->first();

        // 2. Fetch available doctors for queue check-in
        $availableDoctors = User::where('role', 'doctor')
            ->where('is_available', true)
            ->get();

        // 3. Fetch patient's scheduled appointment slot bookings
        $appointments = Appointment::with('doctor')
            ->where('patient_id', $patientId)
            ->orderBy('id', 'desc')
            ->get();

        // 4. Safely fetch next public holiday for dashboard display
        $nextPublicHoliday = null;
        try {
            if (class_exists(PublicHolidayService::class)) {
                $nextPublicHoliday = (new PublicHolidayService())->getNextPublicHoliday();
            }
        } catch (\Exception $e) {
            // Silently fall back if web service fails
        }

        if (request()->routeIs('appointments.index')) {
            return view('appointments.index', compact('appointments'));
        }

        return view('patient.dashboard', [
            'activeTicket'      => $activeTicket,
            'availableDoctors'  => $availableDoctors,
            'appointments'      => $appointments,
            'nextPublicHoliday' => $nextPublicHoliday,
        ]);
    }

    /**
     * Store a new digital queue check-in ticket
     */
    public function store(Request $request)
    {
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

        // Added 'arrived' & 'called' so patients with active status cannot issue duplicate tickets
        $hasActive = Queue::where('patient_id', Auth::id())
            ->whereDate('created_at', Carbon::today())
            ->whereIn('status', ['waiting', 'arrived', 'called', 'in_consultation'])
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
     * Display form to reschedule an existing appointment booking
     */
    public function reschedule($id)
    {
        $appointment = Appointment::with('doctor')
            ->where('patient_id', Auth::id())
            ->where('status', '!=', 'cancelled')
            ->findOrFail($id);

        // Fetch unbooked slots for the assigned doctor
        $availableSlots = MedicalProviderSlot::where('doctor_id', $appointment->doctor_id)
            ->where('is_booked', false)
            ->orderBy('start_time', 'asc')
            ->get();

        return view('appointments.reschedule', compact('appointment', 'availableSlots'));
    }

    /**
     * Process appointment slot rescheduling using the Command Pattern
     */
    public function updateReschedule(Request $request, $id, RescheduleAppointmentCommand $command)
    {
        $request->validate([
            'slot_id' => 'required|exists:medical_provider_slots,id',
        ]);

        // Delegate execution to the command object
        $command->execute((int)$id, (int)$request->slot_id, Auth::id());

        return redirect()->route('appointments.index')->with('status', 'Appointment rescheduled successfully!');
    }

    /**
     * Cancel an appointment booking and release the associated slot
     */
    public function cancel($id)
    {
        $appointment = Appointment::where('patient_id', Auth::id())->findOrFail($id);

        if (strtolower(trim($appointment->status)) === 'cancelled') {
            return back()->with('error', 'This appointment is already cancelled.');
        }

        $appointment->update(['status' => 'cancelled']);

        if ($appointment->appointment_date && $appointment->appointment_time) {
            $oldStart = $appointment->appointment_date . ' ' . $appointment->appointment_time;
            MedicalProviderSlot::where('doctor_id', $appointment->doctor_id)
                ->where(function ($q) use ($appointment, $oldStart) {
                    $q->where('start_time', $oldStart)
                      ->orWhere('start_time', $appointment->appointment_time);
                })
                ->update(['is_booked' => false]);
        }

        return back()->with('status', 'Appointment cancelled successfully!');
    }
}