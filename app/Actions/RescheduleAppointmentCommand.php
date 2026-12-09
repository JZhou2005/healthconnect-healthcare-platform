<?php

namespace App\Actions;

use App\Contracts\AppointmentCommand;
use App\Models\Appointment;
use App\Models\MedicalProviderSlot;
use Carbon\Carbon;

class RescheduleAppointmentCommand implements AppointmentCommand
{
    public function __construct(
        private readonly int $appointmentId,
        private readonly int $slotId,
        private readonly int $patientId
    ) {
    }

    public function execute(): void
    {
        $appointment = Appointment::where('patient_id', $this->patientId)
            ->where('status', '!=', 'cancelled')
            ->findOrFail($this->appointmentId);

        $newSlot = MedicalProviderSlot::findOrFail($this->slotId);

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

        $appointment->update([
            'appointment_date' => $parsedStart->toDateString(),
            'appointment_time' => $parsedStart->toTimeString(),
            'end_time'         => $newSlot->end_time,
            'status'           => 'scheduled',
        ]);

        $newSlot->update(['is_booked' => true]);
    }
}
