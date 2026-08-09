<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\AppointmentCheckIn;
use App\Models\ClinicQueue;
use App\Models\UserAuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class PatientCheckInController extends Controller
{
    /**
     * Display today's appointments for the logged-in patient.
     */
    public function index()
    {
        $patientId = Auth::id();
        $today = Carbon::today();

        // Retrieve today's appointments with doctor and queue details
        $appointments = Appointment::where('patient_id', $patientId)
            ->whereDate('appointment_date', $today)
            ->with(['doctor', 'queue', 'checkIn'])
            ->orderBy('appointment_time', 'asc')
            ->get();

        return view('patient.checkin', compact('appointments'));
    }

    /**
     * Process virtual check-in and queue ticket generation.
     */
    public function checkIn(Request $request, $appointmentId)
    {
        $patient = Auth::user();
        $today = Carbon::today();

        $appointment = Appointment::where('id', $appointmentId)
            ->where('patient_id', $patient->id)
            ->firstOrFail();

        // Validation 1: Must be on appointment day
        if (!Carbon::parse($appointment->appointment_date)->isToday()) {
            return back()->with('error', 'Check-in is only available on the date of your scheduled appointment.');
        }

        // Validation 2: Already checked in check
        if ($appointment->status === 'checked_in' || $appointment->queue) {
            return back()->with('error', 'You have already checked in for this appointment.');
        }

        DB::beginTransaction();
        try {
            // 1. Toggle Appointment State
            $appointment->update([
                'status' => 'checked_in',
            ]);

            // 2. Record AppointmentCheckIn Entry
            AppointmentCheckIn::create([
                'appointment_id' => $appointment->id,
                'patient_id'     => $patient->id,
                'checked_in_at'  => now(),
                'ip_address'     => $request->ip(),
            ]);

            // 3. Generate Sequential Ticket Number for Doctor
            $lastSequence = ClinicQueue::where('doctor_id', $appointment->doctor_id)
                ->whereDate('created_at', $today)
                ->max('sequence_number');

            $nextSequence = ($lastSequence ?? 0) + 1;
            $ticketNumber = 'T-' . str_pad($nextSequence, 3, '0', STR_PAD_LEFT);

            // 4. Create ClinicQueue Entry
            $queue = ClinicQueue::create([
                'appointment_id'  => $appointment->id,
                'patient_id'      => $patient->id,
                'doctor_id'       => $appointment->doctor_id,
                'ticket_number'   => $ticketNumber,
                'sequence_number' => $nextSequence,
                'status'          => 'waiting',
            ]);

            // 5. Create UserAuditLog Entry
            UserAuditLog::create([
                'user_id'     => $patient->id,
                'action'      => 'PATIENT_CHECK_IN',
                'description' => "Patient {$patient->name} checked in for Appointment #{$appointment->id}. Ticket issued: {$ticketNumber}",
            ]);

            DB::commit();

            return back()->with('success', "Check-in successful! Your Queue Ticket number is {$ticketNumber}.");

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Check-in process failed. Please contact clinic counter staff.');
        }
    }
}