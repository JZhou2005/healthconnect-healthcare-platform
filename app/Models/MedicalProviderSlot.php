<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MedicalProviderSlot extends Model
{
    protected $fillable = ['doctor_id', 'department', 'start_time', 'end_time', 'is_booked'];

    public function doctor()
    {
        return $this->belongsTo(User::class, 'doctor_id');
    }

    public function booking()
    {
        return $this->hasOne(AppointmentBooking::class, 'slot_id');
    }
}
