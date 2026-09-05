<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ClinicalEncounter extends Model
{
    use HasFactory;

    protected $fillable = [
        'patient_id',
        'doctor_id',
        'booking_id',
        'appointment_id',
        'symptoms',
        'vitals',
        'diagnosis',
        'private_notes',
        'encounter_date'
    ];

    // Relationship: Encounter belongs to a Patient (User)
    public function patient()
    {
        return $this->belongsTo(User::class, 'patient_id');
    }

    // Relationship: Encounter belongs to a Doctor (User)
    public function doctor()
    {
        return $this->belongsTo(User::class, 'doctor_id');
    }

    // Relationship: One Encounter has many Prescription Orders
    public function prescriptions()
    {
        return $this->hasMany(PrescriptionOrder::class, 'clinical_encounter_id');
    }
}