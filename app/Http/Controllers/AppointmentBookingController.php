<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;
use App\Models\Appointment;
use App\Models\MedicalProviderSlot;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use App\Actions\CancelAppointmentCommand;
use Carbon\Carbon;

class AppointmentBookingController extends Controller
{
    /**
     * Display patient's scheduled appointments
     */
    public function index()
    {
        $appointments = Appointment::with(['doctor', 'queue'])
            ->where('patient_id', Auth::id())
            ->latest()
            ->get();

        foreach ($appointments as $appointment) {
            $appointment->live_queue_status = null;

            // Skip appointments that are cancelled or pending
            if (in_array(strtolower($appointment->status), ['cancelled', 'pending'])) {
                continue;
            }

            // Safe multi-stage ticket lookup (by appointment_id first, then patient_id fallback)
            $queueRecord = $appointment->queue;

            if (!$queueRecord) {
                $queueRecord = DB::table('appointment_check_ins')
                    ->where('appointment_id', $appointment->id)
                    ->first();
            }

            if (!$queueRecord) {
                $queueRecord = DB::table('appointment_check_ins')
                    ->where('patient_id', Auth::id())
                    ->first();
            }

            if (!$queueRecord) {
                $queueRecord = DB::table('clinic_queues')
                    ->where('patient_id', Auth::id())
                    ->first();
            }

            if ($queueRecord) {
                $ticketNumber = $queueRecord->ticket_number ?? $queueRecord->queue_number ?? '1001';
                $queueStatus  = $queueRecord->status ?? $queueRecord->queue_status ?? 'waiting';

               // Calculate live position for THIS specific doctor's queue today
$position = DB::table('appointment_check_ins')
    ->join('appointments', 'appointment_check_ins.appointment_id', '=', 'appointments.id')
    ->whereDate('appointment_check_ins.created_at', Carbon::today())
    ->where('appointments.doctor_id', $appointment->doctor_id)
    ->whereNotIn(DB::raw('LOWER(appointments.status)'), ['completed', 'cancelled', 'done', 'no_show'])
    ->where('appointment_check_ins.id', '<=', $queueRecord->id)
    ->count();

// Fallback if check-in record isn't linked to an appointment row
if ($position === 0) {
    $position = 1;
}

$position = max(1, $position);
$estimatedWait = ($position - 1) * 10;

                $appointment->live_queue_status = [
                    'ticket_number'          => $ticketNumber,
                    'queue_status'           => $queueStatus,
                    'position_in_queue'      => $position,
                    'estimated_wait_minutes' => $estimatedWait,
                ];
            }
        }

        return view('appointments.index', compact('appointments'));
    }

    /**
     * Display available real-time slots with dynamic filters
     */
    public function create(Request $request)
    {
        // 1. Gather all departments
        $defaultDepartments = ['General Practice', 'Cardiology', 'Pediatrics', 'Dermatology'];
        $userDepts = User::whereNotNull('department')->where('department', '!=', '')->pluck('department')->toArray();
        $slotDepts = MedicalProviderSlot::whereNotNull('department')->where('department', '!=', '')->pluck('department')->toArray();

        $departments = array_values(array_unique(array_merge($defaultDepartments, $userDepts, $slotDepts)));

        // 2. Fetch doctors for selected department
        $doctorsQuery = User::where('role', 'LIKE', 'doctor');

        if ($request->filled('department')) {
            $slotDoctorIds = MedicalProviderSlot::where('department', $request->department)
                ->pluck('doctor_id')
                ->filter()
                ->toArray();

            $doctorsQuery->where(function ($q) use ($request, $slotDoctorIds) {
                $q->where('department', $request->department)
                  ->orWhereIn('id', $slotDoctorIds);
            });
        }

        $doctors = $doctorsQuery->orderBy('name', 'asc')->get();

        // 3. Ensure selected doctor exists in filtered doctor list
        $selectedDoctorId = $request->doctor_id;
        if ($selectedDoctorId && !$doctors->contains('id', $selectedDoctorId)) {
            $selectedDoctorId = null;
        }

        // 4. Query available slots - Only fetch FUTURE slots based on local current time
        $currentTime = Carbon::now(config('app.timezone', 'Asia/Kuala_Lumpur'));

        $query = MedicalProviderSlot::with('doctor')
            ->where('is_booked', false)
            ->where('start_time', '>=', Carbon::now(config('app.timezone', 'Asia/Kuala_Lumpur'))->addMinutes(10));

        if ($request->filled('department')) {
            $query->where('department', $request->department);
        }

        if ($selectedDoctorId) {
            $query->where('doctor_id', $selectedDoctorId);
        }

        $slots = $query->orderBy('start_time', 'asc')->get();

        return view('appointments.create', compact('slots', 'departments', 'doctors', 'selectedDoctorId'));
    }

    /**
     * Store a new appointment booking
     */
    public function store(Request $request)
    {
        $request->validate([
            'slot_id' => 'required|exists:medical_provider_slots,id',
        ]);

        $patientId = Auth::id();

        // Peek at the slot (unlocked) purely to compute the target date for
        // the same-day-limit business rule below.
        $slotPreview = MedicalProviderSlot::findOrFail($request->slot_id);
        $targetDate  = Carbon::parse($slotPreview->start_time)->toDateString();

        // Prevent booking multiple slots on the same day
        $patientAppointments = Appointment::where('patient_id', $patientId)->get();
        $alreadyBookedSameDay = false;

        foreach ($patientAppointments as $app) {
            if (strtolower(trim($app->status ?? '')) === 'cancelled') {
                continue;
            }

            $existingStartTime = null;
            if (!empty($app->appointment_date)) {
                $existingStartTime = $app->appointment_date;
            }

            if ($existingStartTime) {
                $existingDate = Carbon::parse($existingStartTime)->toDateString();
                if ($existingDate === $targetDate) {
                    $alreadyBookedSameDay = true;
                    break;
                }
            }
        }

        if ($alreadyBookedSameDay) {
            $formattedDate = Carbon::parse($slotPreview->start_time)->format('M d, Y');
            return back()->with('error', "You already have an active appointment booked for {$formattedDate}. Patients are limited to 1 appointment per day.");
        }

        // Secure Coding: lock the target slot row for the duration of this transaction
        $slot = DB::transaction(function () use ($request, $patientId, $targetDate) {
            $lockedSlot = MedicalProviderSlot::where('id', $request->slot_id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedSlot->is_booked) {
                return null;
            }

            $lockedSlot->update(['is_booked' => true]);

            Appointment::create([
                'patient_id'       => $patientId,
                'doctor_id'        => $lockedSlot->doctor_id ?? null,
                'appointment_date' => $targetDate,
                'appointment_time' => Carbon::parse($lockedSlot->start_time)->format('H:i:s'),
                'end_time'         => $lockedSlot->end_time,
                'status'           => 'scheduled',
            ]);

            return $lockedSlot;
        });

        if (!$slot) {
            return back()->with('error', 'This time slot has already been booked by another patient.');
        }

        return redirect()->route('appointments.index')->with('success', 'Appointment booked successfully!');
    }

    /**
     * Cancel appointment and release slot back to booking pool
     */
    public function cancel($id)
    {
        $command = new CancelAppointmentCommand((int) $id, Auth::id());
        $command->execute();

        return redirect()->back()->with('success', 'Appointment cancelled and time slot released back to available bookings.');
    }
}