<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;
use App\Models\Appointment;
use App\Models\MedicalProviderSlot;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

class AppointmentBookingController extends Controller
{
    /**
     * Display patient's scheduled appointments
     */
    public function index()
    {
        $appointments = Appointment::with('doctor')
            ->where('patient_id', Auth::id())
            ->orderBy('appointment_date', 'desc')
            ->orderBy('appointment_time', 'desc')
            ->get();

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

        $slot = MedicalProviderSlot::findOrFail($request->slot_id);

        if ($slot->is_booked) {
            return back()->with('error', 'This time slot has already been booked by another patient.');
        }

        $patientId  = Auth::id();
        $targetDate = Carbon::parse($slot->start_time)->toDateString();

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
            $formattedDate = Carbon::parse($slot->start_time)->format('M d, Y');
            return back()->with('error', "You already have an active appointment booked for {$formattedDate}. Patients are limited to 1 appointment per day.");
        }

        // Store appointment
        Appointment::create([
            'patient_id'       => $patientId,
            'doctor_id'        => $slot->doctor_id ?? null,
            'appointment_date' => $targetDate,
            'appointment_time' => Carbon::parse($slot->start_time)->format('H:i:s'),
            'end_time'         => $slot->end_time,
            'status'           => 'scheduled',
        ]);

        // Mark slot as booked
        $slot->update(['is_booked' => true]);

        return redirect()->route('appointments.index')->with('success', 'Appointment booked successfully!');
    }

    /**
     * Cancel appointment and release slot back to booking pool
     */
    public function cancel($id)
    {
        $appointment = Appointment::where('id', $id)
            ->where('patient_id', Auth::id())
            ->firstOrFail();

        // 1. Mark appointment as cancelled
        $appointment->update(['status' => 'cancelled']);

        // 2. Find and unbook corresponding MedicalProviderSlot
        if ($appointment->doctor_id && $appointment->appointment_date && $appointment->appointment_time) {
            $fullDateTime = Carbon::parse($appointment->appointment_date . ' ' . $appointment->appointment_time);

            $slot = MedicalProviderSlot::where('doctor_id', $appointment->doctor_id)
                ->where(function ($q) use ($appointment, $fullDateTime) {
                    $q->where('start_time', $fullDateTime)
                      ->orWhere(function ($sub) use ($appointment) {
                          $sub->whereDate('start_time', $appointment->appointment_date)
                              ->whereTime('start_time', $appointment->appointment_time);
                      });
                })
                ->first();

            if ($slot) {
                $slot->update(['is_booked' => false]);
            }
        }

        return redirect()->back()->with('success', 'Appointment cancelled and time slot released back to available bookings.');
    }
}