<?php

namespace App\Services;

use App\Models\AppointmentBooking;
use App\Models\MedicalProviderSlot;
use Illuminate\Support\Facades\DB;

class AppointmentBookingFactory
{
    /**
     * Factory method to encapsulate booking creation & slot status update
     */
    public static function createBooking($slotId, $patientId)
    {
        return DB::transaction(function () use ($slotId, $patientId) {
            // Find slot and lock for update to prevent double booking
            $slot = MedicalProviderSlot::findOrFail($slotId);

            if ($slot->is_booked) {
                throw new \Exception('Sorry, this time slot has already been booked!');
            }

            // 1. Create AppointmentBooking entity
            $booking = AppointmentBooking::create([
                'patient_id' => $patientId,
                'slot_id'    => $slot->id,
                'status'     => 'Scheduled',
            ]);

            // 2. Mark the slot as booked
            $slot->update(['is_booked' => true]);

            return $booking;
        });
    }
}