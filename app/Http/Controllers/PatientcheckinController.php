<?php

namespace App\Http\Controllers;

use App\Events\QueueUpdated;
use App\Models\Appointment;
use App\Models\AppointmentCheckIn;
use App\Models\Queue;
use App\Models\User;
use App\Models\UserAuditLog;
use App\Services\PublicHolidayService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class PatientCheckInController extends Controller
{
    /**
     * Safely dispatch real-time broadcast events.
     */
    private function safeBroadcast()
    {
        try {
            QueueUpdated::dispatch();
        } catch (\Exception $e) {
            Log::error('Pusher broadcasting failed during check-in: ' . $e->getMessage());
        }
    }

    /**
     * Display the patient portal dashboard with active ticket state.
     */
    public function dashboard()
    {
        $patientId = Auth::id();
        $today = Carbon::today();

        // Check for an existing uncompleted ticket for today
        $activeTicket = Queue::with(['doctor', 'appointment'])
            ->where('patient_id', $patientId)
            ->whereDate('created_at', $today)
            ->whereIn('status', ['waiting', 'arrived', 'in_consultation'])
            ->first();

        // Get available doctors for direct queue ticket booking
        $availableDoctors = User::where('role', 'doctor')
            ->where('is_available', true)
            ->get();

        // Web Service Consumption: next public holiday, shown as a banner
        $nextPublicHoliday = null;
        try {
            if (class_exists(PublicHolidayService::class)) {
                $nextPublicHoliday = (new PublicHolidayService())->getNextPublicHoliday();
            }
        } catch (\Exception $e) {
            Log::warning('Failed to fetch next public holiday: ' . $e->getMessage());
        }

        return view('patient.dashboard', compact('activeTicket', 'availableDoctors', 'nextPublicHoliday'));
    }

    /**
     * Display the patient check-in page with today's appointments and active walk-in ticket.
     */
    public function index()
    {
        $patientId = Auth::id();
        $today = Carbon::today();

        // Get appointments scheduled for today
        $appointments = Appointment::with(['doctor', 'queue'])
            ->where('patient_id', $patientId)
            ->whereDate('appointment_date', $today)
            ->orderBy('appointment_time', 'asc')
            ->get();

        // Active ticket if already checked in or booked walk-in today
        $activeQueue = Queue::with('doctor')
            ->where('patient_id', $patientId)
            ->whereDate('created_at', $today)
            ->whereIn('status', ['waiting', 'arrived', 'in_consultation'])
            ->first();

        return view('patient.checkin', compact('appointments', 'activeQueue'));
    }

    /**
     * Process direct consultation ticket creation from the dashboard console.
     */
    public function storeDirectTicket(Request $request)
    {
        $patientId = Auth::id();
        $today = Carbon::today();

        // Prevent duplicate active tickets
        $hasActiveTicket = Queue::where('patient_id', $patientId)
            ->whereDate('created_at', $today)
            ->whereIn('status', ['waiting', 'arrived', 'in_consultation'])
            ->exists();

        if ($hasActiveTicket) {
            return back()->with('error', 'You already have an active queue ticket for today.');
        }

        $request->validate([
            'doctor_id' => 'required|exists:users,id',
            'reason'    => 'nullable|string|max:255',
        ]);

        DB::beginTransaction();
        try {
            // Secure Coding: lock matching rows to prevent a race condition
            // where two simultaneous requests read the same max sequence
            // number and generate duplicate ticket numbers.
            $lastSequence = Queue::where('doctor_id', $request->doctor_id)
                ->whereDate('created_at', $today)
                ->lockForUpdate()
                ->max('sequence_number') ?? 0;

            $nextSequence = $lastSequence + 1;
            $ticketNumber = 1000 + $nextSequence;

            $queue = Queue::create([
                'patient_id'      => $patientId,
                'doctor_id'       => $request->doctor_id,
                'appointment_id'  => null,
                'reason'          => $request->reason,
                'ticket_number'   => $ticketNumber,
                'sequence_number' => $nextSequence,
                'status'          => 'waiting',
                'is_delayed'      => false,
            ]);

            UserAuditLog::log('DIRECT_QUEUE_TICKET', "Patient booked ticket #{$ticketNumber} directly for Doctor ID {$request->doctor_id}.");

            DB::commit();

            $this->safeBroadcast();

            return back()->with('success', "Ticket #{$ticketNumber} created successfully!");

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Direct ticket booking failed: ' . $e->getMessage());
            return back()->with('error', 'Failed to issue ticket due to a system error.');
        }
    }

    /**
     * Process digital appointment check-in & generate queue ticket.
     */
    public function checkIn(Request $request, Appointment $appointment)
    {
        $patientId = Auth::id();
        $today = Carbon::today();

        // 1. Authorization & Ownership Validation
        if ($appointment->patient_id !== $patientId) {
            return back()->with('error', 'Unauthorized check-in attempt.');
        }

        // 2. Date Verification (Must be today)
        if (!Carbon::parse($appointment->appointment_date)->isToday()) {
            return back()->with('error', 'Check-in is only available on the day of your scheduled appointment.');
        }

        // 3. Status Validation (Must not be cancelled or completed)
        if ($appointment->status === 'checked_in') {
            return back()->with('error', 'You have already checked in for this appointment.');
        }

        if ($appointment->status === 'cancelled' || $appointment->status === 'completed') {
            return back()->with('error', "Cannot check in for a {$appointment->status} appointment.");
        }

        // 4. Prevent duplicate active tickets
        $existingQueue = Queue::where('patient_id', $patientId)
            ->whereDate('created_at', $today)
            ->whereIn('status', ['waiting', 'arrived', 'in_consultation'])
            ->first();

        if ($existingQueue) {
            return back()->with('error', "You already have an active ticket (#{$existingQueue->ticket_number}) in the queue for today.");
        }

        DB::beginTransaction();
        try {
            // A. Update Appointment status
            $appointment->update([
                'status' => 'checked_in',
            ]);

            // B. Record AppointmentCheckIn entry
            AppointmentCheckIn::create([
                'appointment_id' => $appointment->id,
                'patient_id'     => $patientId,
                'check_in_time'  => now(),
                'ip_address'     => $request->ip(),
            ]);

            // C. Calculate Sequence Number & Issue Queue Ticket
            $lastSequence = Queue::where('doctor_id', $appointment->doctor_id)
                ->whereDate('created_at', $today)
                ->lockForUpdate()
                ->max('sequence_number') ?? 0;

            $nextSequence = $lastSequence + 1;
            $ticketNumber = 1000 + $nextSequence; // Generates ticket numbers starting at #1001

            $queue = Queue::create([
                'patient_id'      => $patientId,
                'doctor_id'       => $appointment->doctor_id,
                'appointment_id'  => $appointment->id,
                'reason'          => $request->reason,
                'ticket_number'   => $ticketNumber,
                'sequence_number' => $nextSequence,
                'status'          => 'waiting',
                'is_delayed'      => false,
            ]);

            // D. Log User Audit Action
            UserAuditLog::log('PATIENT_CHECK_IN', "Patient checked in for appointment #{$appointment->id}. Generated Ticket #{$ticketNumber}.");

            DB::commit();

            // E. Broadcast Real-time event to Doctor Console and Display Boards
            $this->safeBroadcast();

            return redirect()->back()->with('success', "Check-in successful! Your Queue Ticket is #{$ticketNumber}.");

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Check-in failed: ' . $e->getMessage());
            return back()->with('error', 'Check-in failed due to a system error. Please try again or visit reception.');
        }
    }

    /**
     * Mark physical arrival at the clinic for walk-in tickets or appointments.
     */
    public function markArrived(Request $request, Queue $queue)
    {
        $user = Auth::user();

        // Ownership authorization check
        if ($user->role === 'patient' && $queue->patient_id !== $user->id) {
            return back()->with('error', 'Unauthorized action on this queue ticket.');
        }

        if ($queue->status === 'arrived') {
            return back()->with('error', 'This ticket has already been marked as arrived.');
        }

        if (in_array($queue->status, ['completed', 'cancelled'])) {
            return back()->with('error', 'Cannot mark arrival for a completed or cancelled ticket.');
        }

        DB::beginTransaction();
        try {
            $queue->update([
                'status'     => 'arrived',
                'arrived_at' => now(),
            ]);

            UserAuditLog::log('MARK_ARRIVED', "Queue ticket #{$queue->ticket_number} marked as arrived by {$user->name} ({$user->role}).");

            DB::commit();

            $this->safeBroadcast();

            return back()->with('success', "Ticket #{$queue->ticket_number} is marked as Arrived and placed into the doctor's active waiting line!");

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to mark arrival: ' . $e->getMessage());
            return back()->with('error', 'System error while updating arrival status.');
        }
    }
}