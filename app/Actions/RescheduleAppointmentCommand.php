<?php

namespace App\Actions;

use App\Models\Appointment;
use App\Models\MedicalProviderSlot;
use Carbon\Carbon;

class RescheduleAppointmentCommand
{
    /**
     * Execute the appointment rescheduling command.
     */
    public function execute(int $appointmentId, int $slotId, int $patientId): void
    {
        $appointment = Appointment::where('patient_id', $patientId)
            ->where('status', '!=', 'cancelled')
            ->findOrFail($appointmentId);

        $newSlot = MedicalProviderSlot::findOrFail($slotId);

        // 1. Release previous slot matching old doctor and appointment date/time safely
        if ($appointment->appointment_date && $appointment->appointment_time) {
            $fullStart = Carbon::parse($appointment->appointment_date . ' ' . $appointment->appointment_time)->format('Y-m-d H:i:s');

            MedicalProviderSlot::where('doctor_id', $appointment->doctor_id)
                ->where(function ($q) use ($appointment, $fullStart) {
                    $q->where('start_time', $fullStart)
                      ->orWhere(function ($sub) use ($appointment) {
                          $sub->whereDate('start_time', $appointment->appointment_date)
                              ->whereTime('start_time', $appointment->appointment_time);
                      });
                })
                ->update(['is_booked' => false]);
        }

        $parsedStart = Carbon::parse($newSlot->start_time);

        // 2. Update appointment details with new slot timing
        $appointment->update([
            'appointment_date' => $parsedStart->toDateString(),
            'appointment_time' => $parsedStart->toTimeString(),
            'end_time'         => $newSlot->end_time,
            'status'           => 'scheduled',
        ]);

        // 3. Mark the newly selected slot as booked
        $newSlot->update(['is_booked' => true]);
    }
}